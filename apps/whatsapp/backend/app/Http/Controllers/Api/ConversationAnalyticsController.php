<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Media;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ConversationAnalyticsController extends Controller
{
    protected $analytics;

    public function __construct(AnalyticsService $analytics)
    {
        $this->analytics = $analytics;
    }

    /**
     * Timeline: returns messages and annotated assignment windows.
     */
    public function timeline(Conversation $conversation, Request $request)
    {
        $perPage = (int) $request->query('per_page', 50000);

        $messages = Message::where('conversation_id', $conversation->id)
            ->orderBy('created_at')
            ->paginate($perPage);

        $ids = $messages->getCollection()->pluck('id');
        $media = Media::whereIn('message_id', $ids)->get()->keyBy('message_id');

        $windows = $this->analytics->conversationAssignmentWindows($conversation);

        // Build quick lookup maps from message ids to window events
        $byAssignmentId = [];
        $byFirstResponseId = [];
        $byResolveId = [];
        foreach ($windows as $w) {
            if (!empty($w['assignment_message_id'])) {
                $byAssignmentId[$w['assignment_message_id']] = $w;
            }
            if (!empty($w['first_agent_response_message_id'])) {
                $byFirstResponseId[$w['first_agent_response_message_id']] = $w;
            }
            if (!empty($w['resolved_message_id'])) {
                $byResolveId[$w['resolved_message_id']] = $w;
            }
        }

        $messages->setCollection(
            $messages->getCollection()->map(function ($m) use ($media, $byAssignmentId, $byFirstResponseId, $byResolveId) {
                $row = [
                    'id' => $m->id,
                    'wamid' => $m->wamid,
                    'direction' => $m->direction,
                    'type' => $m->type,
                    'body' => $m->body,
                    'metadata' => $m->metadata,
                    'send_status' => $m->send_status,
                    'sent_at' => optional($m->sent_at)->toIso8601String(),
                    'delivered_at' => optional($m->delivered_at)->toIso8601String(),
                    'read_at' => optional($m->read_at)->toIso8601String(),
                    'created_at' => optional($m->created_at)->toIso8601String(),
                    'events' => new \ArrayObject(),
                ];

                if ($med = $media->get($m->id)) {
                    $url = null;
                    try {
                        $url = Storage::disk($med->storage_disk)->url($med->storage_path);
                    } catch (\Throwable $e) {
                        // ignore
                    }
                    $row['media'] = [
                        'kind' => $med->kind,
                        'mime' => $med->mime,
                        'size_bytes' => $med->size_bytes,
                        'url' => $url,
                    ];
                }

                // Attach events if this message is an assignment, first response or resolve
                if (isset($byAssignmentId[$m->id])) {
                    $row['events']['assignment'] = $byAssignmentId[$m->id];
                }
                if (isset($byFirstResponseId[$m->id])) {
                    $row['events']['first_agent_response'] = $byFirstResponseId[$m->id];
                }
                if (isset($byResolveId[$m->id])) {
                    $row['events']['resolve'] = $byResolveId[$m->id];
                }

                return $row;
            })
        );

        return [
            'messages' => $messages,
            'windows' => $windows,
        ];
    }

    /**
     * Return per-assignment metrics and aggregates for a conversation.
     */
    public function metrics(Conversation $conversation, Request $request)
    {
        $metrics = $this->analytics->conversationMetrics($conversation);
        return response()->json($metrics);
    }
}
