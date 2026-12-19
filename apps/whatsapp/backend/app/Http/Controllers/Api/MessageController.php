<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Media;
use App\Models\Message;
use App\Models\MessagePin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class MessageController extends Controller
{
    public function index(string $conversation, Request $request)
    {
        $tenantId = (int) (auth()->user()?->tenant_id ?? 0);
        $conversation = Conversation::query()
            ->withoutGlobalScope('tenant')
            ->when($tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
            ->findOrFail($conversation);

        $perPage = (int) $request->query('per_page', 50000);

        // $messages = $conversation->messages()
        // 	->with([
        //     	'messagePins' => function ($q) {
        //             // $q->where(function($qs) {
        //             //     $qs->where('expires_at', '>', now())->orWhereNull('expires_at');
        //             // });
        //         },'messagePins.user:id,name'
        //     ])
        //     ->orderBy('created_at')   // or 'id' if ULID order = chronological
        //     ->paginate($perPage);
    
    
    	$messages = Message::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $conversation->tenant_id)
            ->where('conversation_id', $conversation->id)
                	->with([
            	'messagePins' => function ($q) {
                    $q->where(function($qs) {
                        $qs->where('expires_at', '>', now())->orWhereNull('expires_at');
                    });
                },'messagePins.user:id,name'
            ])
        	->orderBy('whatsapp_timestamp', 'asc')
        	->orderBy('created_at', 'asc')
        	->paginate($perPage);
    
        $ids   = $messages->getCollection()->pluck('id');
        $media = Media::query()
            ->withoutGlobalScope('tenant')
            ->whereIn('message_id', $ids)
            ->get()
            ->keyBy('message_id');

        $messages->setCollection(
            $messages->getCollection()->map(function ($m) use ($media) {
            
                $messagePin = null;
                // if($m->messagePins) {
                    $messagePin = $m->messagePins;
                // }

                $row = [
                    'id'           => $m->id,
                	'wamid'		   => $m->wamid,
                    'direction'    => $m->direction, // 'in' | 'out'
                    'type'         => $m->type,      // text|image|...
                    'body'         => $m->body,
                    'metadata'     => $m->metadata,
                    'send_status'  => $m->send_status,
                    'sent_at'      => optional($m->sent_at)->toIso8601String(),
                    'delivered_at' => optional($m->delivered_at)->toIso8601String(),
                    'read_at'      => optional($m->read_at)->toIso8601String(),
                    'created_at'   => optional($m->created_at)->toIso8601String(),
                    'whatsapp_timestamp' => optional($m->whatsapp_timestamp)->toIso8601String(),
                	'pin'		   => $messagePin ?? null
                ];

                if ($med = $media->get($m->id)) {
                    $url = null;
                    try {
                        $url = $med->storage_disk === 'local'
                            ? rtrim((string)config('app.url'),'/').'/api/media/'.$med->id
                            : Storage::disk($med->storage_disk)->url($med->storage_path);
                    } catch (\Throwable $e) {
                        // ignore, keep null
                    }
                    $row['media'] = [
                        'id'         => $med->id,
                        'wa_media_id'=> $med->wa_media_id,
                        'kind'       => $med->kind,   // image|video|audio|document|sticker
                        'mime'       => $med->mime,
                        'size_bytes' => $med->size_bytes,
                        'url'        => $url,
                    ];
                } else {
                    // Fallback: render media from metadata when media table row is not yet available.
                    $meta = is_array($m->metadata) ? $m->metadata : [];
                    $metaMedia = is_array($meta['media'] ?? null) ? $meta['media'] : [];
                    $metaPath = $metaMedia['path'] ?? null;

                    if (empty($metaPath) && !empty($metaMedia['url']) && preg_match('~^https?://~i', (string) $metaMedia['url'])) {
                        $row['media'] = ['id'=>null, 'kind'=>$m->type, 'mime'=>$metaMedia['mime'] ?? null, 'size_bytes'=>null, 'url'=>$metaMedia['url']];
                    } elseif (!empty($metaPath)) {
                        $url = null;
                        try {
                            $url = Storage::disk('public')->url($metaPath);
                        } catch (\Throwable $e) {
                            $url = null;
                        }

                        $row['media'] = [
                            'id'         => null,
                            'kind'       => $m->type,
                            'mime'       => $metaMedia['mime'] ?? null,
                            'size_bytes' => $metaMedia['bytes'] ?? null,
                            'url'        => $url,
                        ];
                    }
                }

                return $row;
            })
        );

        return $messages;
    }


public function markRead(string $conversation)
{
    $tenantId = (int) (auth()->user()?->tenant_id ?? 0);
    $conversation = Conversation::query()
        ->withoutGlobalScope('tenant')
        ->when($tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
        ->findOrFail($conversation);

    \DB::transaction(function () use ($conversation) {
        \App\Models\Message::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $conversation->tenant_id)
            ->where('conversation_id', $conversation->id)
            ->where('direction', 'in')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        // If you keep a denormalized counter:
        if ($conversation->isFillable('unread_count')) {
            $conversation->update(['unread_count' => 0]);
        }
    });

    return ['ok' => true];
}

    public function pin(Request $request, $messageId)
    {
        $validated = $request->validate([
            'duration' => 'required|numeric|min:1'
        ]);
    
        try {

            $expireAt = Carbon::now()->addMinutes($validated['duration']);
        
        	$message = Message::where('id', $messageId)->first();
        
        	// Remove all exting pings for the message.
        	MessagePin::whereIn('message_id', Message::where('conversation_id',$message->conversation_id)->pluck('id'))->delete();
        
        	// Insert new pin
            $pin = MessagePin::firstOrCreate([
                'message_id' => $message->id,
                'user_id' => auth()->user()->id,
                'expires_at' => $expireAt
            ]);
        
            return response()->json([
                'success' => true,
                'data' => $pin
            ]);
        } catch(\Throwable $throwable) {
            return response()->json([
                'success' => false,
                'message' => $throwable->getMessage()
            ], 500);
        }
    }

    public function unpin($messageId)
    {
        try {
            $status = MessagePin::query()->where('id', $messageId)->delete();//->where('user_id', auth()->user()->id)
            return response()->json([
                'success' => $status,
                'data' => [
                    'message_id' => $messageId,
                ]
            ]);
        } catch(\Throwable $throwable) {
            return response()->json([
                'success' => false,
                'message' => $throwable->getMessage()
            ], 500);
        }
    }

    public function systemMessages(Request $request, string $id)
    {
        $perPage = (int) $request->query('per_page', 50000);
        $messages = Message::where('conversation_id', $id)
            ->where('direction', 'out')
            ->whereIn('type', ['initiate', 'assignment', 'transfer', 'resolve', 'system','onhold'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);


        $messages->getCollection()->transform(function ($m) {
            return [
                'id'           => $m->id,
                'wamid'		   => $m->wamid,
                'direction'    => $m->direction, // 'in' | 'out'
                'type'         => $m->type,      // text|image|...
                'body'         => $m->body,
                'metadata'     => $m->metadata,
                'send_status'  => $m->send_status,
                'sent_at'      => optional($m->sent_at)->toIso8601String(),
                'delivered_at' => optional($m->delivered_at)->toIso8601String(),
                'read_at'      => optional($m->read_at)->toIso8601String(),
                'created_at'   => optional($m->created_at)->toIso8601String(),
                'whatsapp_timestamp' => optional($m->whatsapp_timestamp)->toIso8601String(),
            ];
        });

        return $messages;
    }

    public function replyTimedOutMessages(Request $request)
    {
        // date range filter can be added later if needed
        // $from = $request->query('from', now()->startOfMonth()->toDateString());
        // $to = $request->query('to', now()->toDateString());
        // $from_agent_id = $request->query('from_agent_id');
        // $to_agent_id = $request->query('to_agent_id');
        // $perPage = (int) $request->query('per_page', 30000);
        $messages = Message::query()
            ->where('direction', 'out')
            ->where('body', 'no_reply_timeout')
            // ->when($from, function ($query, $from) {
            //     $query->where('created_at', '>=', Carbon::parse($from));
            // })
            // ->when($to, function ($query, $to) {
            //     $query->where('created_at', '<=', Carbon::parse($to));
            // })
            // ->when($from_agent_id, function ($query, $from_agent_id) {
            //     $query->where('metadata->from_agent_id', $from_agent_id);
            // })
            // ->when($to_agent_id, function ($query, $to_agent_id) {
            //     $query->where('metadata->to_agent_id', $to_agent_id);
            // })
            ->orderBy('created_at', 'desc')
            ->get();
        // $messages->getCollection()->transform(function ($m) {
        //     return [
        //         'id'           => $m->id,
        //         'wamid'		   => $m->wamid,
        //         'direction'    => $m->direction, // 'in' | 'out'
        //         'type'         => $m->type,      // text|image|...
        //         'body'         => $m->body,
        //         'metadata'     => $m->metadata,
        //         'send_status'  => $m->send_status,
        //         'sent_at'      => optional($m->sent_at)->toIso8601String(),
        //         'delivered_at' => optional($m->delivered_at)->toIso8601String(),
        //         'read_at'      => optional($m->read_at)->toIso8601String(),
        //         'created_at'   => optional($m->created_at)->toIso8601String(),
        //     ];
        // });
        return $messages;
    }

    public function assignmentMessages(Request $request)
    {
        $messages = Message::query()
            ->where('direction', 'out')
            ->where('type', 'assignment')
            ->orderBy('created_at', 'desc')
            ->get();
        return $messages;
    }

    public function transferMessages(Request $request)
    {
        $messages = Message::query()
            ->where('direction', 'out')
            ->where('type', 'transfer')
            ->orderBy('created_at', 'desc')
            ->get();
        return $messages;
    }

    public function media(int $mediaId)
    {
        $tenantId = (int) (auth()->user()?->tenant_id ?? 0);

        $media = Media::query()
            ->withoutGlobalScope('tenant')
            ->when($tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
            ->findOrFail($mediaId);

        $disk = $media->storage_disk ?: 'public';
        $path = (string) $media->storage_path;

        abort_unless($path !== '' && Storage::disk($disk)->exists($path), 404, 'Media file not found');

        $absolutePath = Storage::disk($disk)->path($path);
        abort_unless(File::exists($absolutePath), 404, 'Media file not found');

        $mime = $media->mime ?: File::mimeType($absolutePath) ?: 'application/octet-stream';
        return response()->file($absolutePath, [
            'Content-Type' => $mime,
            'Cache-Control' => $disk === 'local' ? 'private, no-store' : 'public, max-age=31536000',
        ]);
    }
}
