<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use App\Models\Message;
use App\Services\WhatsAppService;
use App\Models\Media as MediaModel;
use App\Models\SaasTenant;
use App\Services\Tenancy\TenantContext;
use Illuminate\Support\Str;
use Throwable;

class SendWaMediaJob implements ShouldQueue
{
    use Dispatchable, Queueable, InteractsWithQueue;

    // REMOVE: public $queue = 'high';  // conflicts with Queueable's $queue
    public $tries   = 3;
    public $backoff = 10;
    public $timeout = 90;

    public function __construct(
        public string $messageId,
        public string $to,
        public string $type,                  // image|document|audio|video|sticker
        public ?string $caption = null,
        public ?string $filename = null,
        public ?string $filePath = null,      // for upload
        public ?string $fileMime = null,      // for upload
        public ?string $link = null           // for direct link
    ) {
        // Optional if you don't call ->onQueue('high') at dispatch:
        // $this->onQueue('high');
    }

    public function tags(): array
    {
        return ['wa:send', "type:{$this->type}"];
    }
public function handle(WhatsAppService $wa, TenantContext $tenantContext): void
{
    $msg = Message::findOrFail($this->messageId);
    if ($msg->tenant_id) {
        $tenant = SaasTenant::query()->find((int) $msg->tenant_id);
        if ($tenant) {
            $tenantContext->setTenant($tenant);
        }
    }

    try {
        $resp = [];

        if ($this->filePath) {
            if (!is_file($this->filePath) || !is_readable($this->filePath)) {
                throw new \RuntimeException("Upload file missing or unreadable: {$this->filePath}");
            }

            // Upload to WA, then send by media ID
            $mediaId = $wa->uploadMedia($this->filePath, $this->fileMime ?? 'application/octet-stream');
            $resp    = $wa->sendMediaById($this->to, $this->type, $mediaId, $this->caption, $this->filename);

            // Update metadata with the WA media id + keep local path for UI
            $meta = $msg->metadata ?? [];
            $meta['wa']             = array_merge($meta['wa'] ?? [], ['upload_media_id' => $mediaId]);
            $meta['media']          = $meta['media'] ?? [];
            $meta['media']['id']    = $meta['media']['id'] ?? $mediaId;  // add id if not set
            $meta['media']['mime']  = $meta['media']['mime'] ?? $this->fileMime;

            $msg->metadata = $meta;
            
            // Extract wamid and timestamp from response
            $wamid = $resp['messages'][0]['id'] ?? null;
            $whatsappTimestamp = $resp['messages'][0]['timestamp'] ?? null;

        	$timestampValue = null;
        	if ($whatsappTimestamp) {
            	$timestampValue = \Illuminate\Support\Carbon::createFromTimestamp((int) $whatsappTimestamp, 'Asia/Dubai');
       	 	}
        
        	$msg->update([
            	'wamid'       => $wamid,
            	'send_status' => 'sent',
            	'sent_at'     => now(),
            	'whatsapp_timestamp' => $timestampValue,
            ]);
            // Update conversation last_message_at with WhatsApp timestamp
        $msg->conversation->update([
            'last_message_at' => $timestampValue ?? \Carbon\Carbon::now('Asia/Dubai'),
			'last_agent_reply_at' => $timestampValue ?? \Carbon\Carbon::now('Asia/Dubai'),
        ]);
            
            // Create media record for uploaded file
            $disk = 'public';
            $relativePath = Str::after($this->filePath, storage_path('app/public/'));
            $record = MediaModel::create([
                'message_id'   => $msg->id,
                'direction'    => 'out',
                'kind'         => $this->type,
                'storage_disk' => $disk,
                'storage_path' => $relativePath,
                'mime'         => $meta['media']['mime'] ?? null,
                'size_bytes'   => $meta['media']['bytes'] ?? 0,
                'sha256'       => $meta['media']['sha256'] ?? null,
            ]);

            Log::info('SendWaMediaJob: sent (upload)', ['message_id' => $msg->id, 'wamid' => $wamid, 'media_record' => $record->id]);
            
        } elseif ($this->link) {
            // Send by public link
            $resp = $wa->sendMediaByUrl($this->to, $this->type, $this->link, $this->caption, $this->filename);

            // Optionally reflect link in metadata for UI
            $meta = $msg->metadata ?? [];
            $meta['media']          = $meta['media'] ?? [];
            $meta['media']['url']   = $meta['media']['url'] ?? $this->link;
            $msg->metadata = $meta;
            
            // Extract wamid and timestamp from response
            $wamid = $resp['messages'][0]['id'] ?? null;
            $whatsappTimestamp = $resp['messages'][0]['timestamp'] ?? null;// Convert WhatsApp Unix timestamp to Dubai timezone
        
        	$timestampValue = null;
        	if ($whatsappTimestamp) {
            	$timestampValue = \Illuminate\Support\Carbon::createFromTimestamp((int) $whatsappTimestamp, 'Asia/Dubai');
       	 	}
        
        	$msg->update([
            	'wamid'       => $wamid,
            	'send_status' => 'sent',
            	'sent_at'     => now(),
            	'whatsapp_timestamp' => $timestampValue,
            ]);

            Log::info('SendWaMediaJob: sent (link)', ['message_id' => $msg->id, 'wamid' => $wamid, 'link' => $this->link]);
            
        } else {
            throw new \RuntimeException('No filePath or link provided');
        }

        // KEEP the local copy under public/outgoing so UI can serve it
        // If you want to delete it instead, uncomment:
        // if ($this->filePath && is_file($this->filePath)) { @unlink($this->filePath); }
    } catch (\Throwable $e) {
        Log::error('SendWaMediaJob: failed', ['message_id' => $msg->id, 'err' => $e->getMessage()]);
        $msg->update(['send_status' => 'failed']);
        $this->fail($e);
        throw $e;
    }
}

}
