<?php

namespace App\Jobs;

use App\Models\Message;
use App\Models\Media as MediaModel;
use App\Models\SaasTenant;
use App\Services\WhatsAppService;
use App\Services\Tenancy\TenantContext;
use App\Services\Tenancy\TenantDatabaseManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class DownloadWaMedia implements ShouldQueue
{
    use Dispatchable, Queueable, InteractsWithQueue;


    /** optional tuning */
    public $tries = 3;
    public $backoff = 10;   // seconds
    public $timeout = 60;   // seconds

    public function __construct(
        public string $messageId,
        public string $mediaId,
        public string $kind,
        public ?string $filename = null
    ) {}

    /** Nice tags in Horizon */
    public function tags(): array
    {
        return [
            'wa:media',
            "kind:{$this->kind}",
            "msg:{$this->messageId}",
        ];
    }

    public function handle(
        WhatsAppService $wa,
        TenantContext $tenantContext,
        TenantDatabaseManager $tenantDatabaseManager
    ): void
    {
        Log::info('DownloadWaMedia: start', [
            'message_id' => $this->messageId,
            'media_id'   => $this->mediaId,
            'kind'       => $this->kind,
            'filename'   => $this->filename,
        ]);

        try {
            // Reset sticky tenant context from previous long-running worker jobs.
            $tenantContext->setTenant(null);

            // Resolve message without tenant scope first; tenant context may not be set yet in queue worker.
            $msg = Message::on('mysql')->withoutGlobalScope('tenant')->find($this->messageId);
            if (!$msg) {
                // Fallback for dedicated-DB tenants (or mid-switch workers).
                try {
                    $msg = Message::on('tenant')->withoutGlobalScope('tenant')->find($this->messageId);
                } catch (\Throwable $ignored) {
                    $msg = null;
                }
            }
            if (!$msg) {
                // Rare race: DB row may not be visible yet. Retry before failing permanently.
                if ($this->attempts() < $this->tries) {
                    $this->release($this->backoff);
                    return;
                }
                throw new \RuntimeException("Message not found: {$this->messageId}");
            }

            if ($msg->tenant_id) {
                $tenant = SaasTenant::query()->find((int) $msg->tenant_id);
                if ($tenant) {
                    $tenantContext->setTenant($tenant);
                    $tenantDatabaseManager->configureForTenant($tenant);
                }
            }

            $url = $wa->getMediaUrl($this->mediaId);
            if (!$url) {
                throw new \RuntimeException("WhatsApp media URL not returned for media_id={$this->mediaId}");
            }

            $requestedDocument = config('services.rental_document_collection') && $msg->direction === 'in' && in_array($this->kind,['image','document'],true)
                && DB::table('rental_document_requests')->where('tenant_id',$msg->tenant_id)->where('conversation_id',$msg->conversation_id)->where('created_at','<=',$msg->created_at)->where('expires_at','>=',$msg->created_at)->exists();
            $disk = $requestedDocument ? 'local' : 'public';
            $ext  = $this->extFromKind($this->kind, $this->filename);
            $path = $requestedDocument ? 'rental-documents/'.$msg->id.$ext : 'incoming/'.now()->format('Y/m/').Str::uuid().$ext;

            Log::debug('DownloadWaMedia: resolved path', ['disk' => $disk, 'path' => $path, 'ext' => $ext, 'url' => $url]);

            $meta = $wa->downloadToStorage($url, $disk, $path);

            if (empty($meta) || empty($meta['bytes'])) {
                throw new \RuntimeException("downloadToStorage returned empty meta or bytes=0 for path={$path}");
            }
        
        


            /* Thishan - 2025/11/26
            // Download to temporary location first for image conversion
            if ($this->kind === 'image') {
                $tempPath = tempnam(sys_get_temp_dir(), 'wa_media_');
                $meta = $wa->downloadToStorage($url, 'local', $tempPath); // Download to temp first

                if (empty($meta) || empty($meta['bytes'])) {
                    @unlink($tempPath);
                    throw new \RuntimeException("downloadToStorage returned empty meta or bytes=0");
                }

                // Get final storage path
                $finalPath = storage_path('app/public/' . $path);

                // Convert JFIF to JPG if needed
                $success = $this->convertAndSaveImage($tempPath, $finalPath);

                // Clean up temp file
                @unlink($tempPath);

                if (!$success) {
                    throw new \RuntimeException("Failed to convert and save image to path={$path}");
                }

                // Update path if extension changed from .jfif to .jpg
                $actualPath = str_replace(storage_path('app/public/'), '', $finalPath);
                $path = $actualPath;

            } else {
                // For non-image files, download directly
                $meta = $wa->downloadToStorage($url, $disk, $path);

                if (empty($meta) || empty($meta['bytes'])) {
                    throw new \RuntimeException("downloadToStorage returned empty meta or bytes=0 for path={$path}");
                }
            }

            // Thishan - 2025/11/26
            // Update mime type if JFIF was converted
            $mimeType = $meta['mime'] ?? null;
            if ($mimeType === 'image/jfif') {
                $mimeType = 'image/jpeg';
            }
            */

            $record = MediaModel::updateOrCreate(
                ['message_id' => $msg->id],
                [
                    'kind'            => $this->kind,
                    'storage_disk'    => $disk,
                    'storage_path'    => $path,
                    'mime'            => $meta['mime'] ?? null,
                    'size_bytes'      => $meta['bytes'] ?? null,
                    'sha256'          => $meta['sha256'] ?? null,
                    'wa_media_id'     => $this->mediaId,
                    'wa_url_expiry_at'=> now()->addMinutes(10),
                ]
            );

            if ($requestedDocument) {
                $conversation = $msg->conversation()->with('contact')->firstOrFail();
                $phone = preg_replace('/[^0-9]/','',(string)($conversation->contact?->phone_e164 ?: $conversation->contact?->wa_id));
                $token = (string) config('services.logisti.integration_token');
                if (!$token || !$phone) throw new \RuntimeException('Document customer or integration configuration is missing.');
                $stream = Storage::disk('local')->readStream($path);
                if (!$stream) throw new \RuntimeException('Unable to read private document.');
                try {
                    Http::timeout(30)->withHeaders(['X-Support-Integration-Token'=>$token])->acceptJson()
                        ->attach('document',$stream, 'document'.$ext)
                        ->post(rtrim(config('services.logisti.identity_url'),'/').'/api/v1/rental/support/documents',[
                            'phone'=>$phone,'customer_name'=>(string)($conversation->contact?->name ?: ''),
                            'source_reference'=>'whatsapp:'.$msg->tenant_id.':'.$msg->id,
                        ])->throw();
                } finally { if (is_resource($stream)) fclose($stream); }
            }
            Log::info('DownloadWaMedia: success', ['media_row_id' => $record->id, 'path' => $path]);
        } catch (Throwable $e) {
            Log::error('DownloadWaMedia: failed', [
                'message_id' => $this->messageId,
                'media_id'   => $this->mediaId,
                'error'      => $e->getMessage(),
                'trace'      => substr($e->getTraceAsString(), 0, 2000),
            ]);

            // Let Laravel/Horizon retry based on $tries/$backoff.
            // Calling $this->fail() here would bypass retries.
            throw $e;
        }
    }

    private function extFromKind(string $kind, ?string $filename): string
    {
        if ($filename && str_contains($filename, '.')) {
            return '.'.pathinfo($filename, PATHINFO_EXTENSION);
        }
        return match ($kind) {
            'image'    => '.jpg',
            'video'    => '.mp4',
            'audio'    => '.ogg',
            'document' => '.pdf',
            default    => '',
        };
    }



    protected function convertAndSaveImage(string $tempPath, string $finalPath): bool
    {
        try {
            // Check file exists
            if (!file_exists($tempPath)) {
                Log::warning('Temp file not found', ['path' => $tempPath]);
                return false;
            }

            // Get the extension
            $pathInfo = pathinfo($finalPath);
            $extension = strtolower($pathInfo['extension'] ?? '');

            // If it's JFIF, change to JPG
            if ($extension === 'jfif') {
                $finalPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '.jpg';
            }

            // Ensure directory exists
            $directory = dirname($finalPath);
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            // Simply copy/move the file with new extension
            return copy($tempPath, $finalPath);

        } catch (\Exception $e) {
            Log::error('Image file operation error', [
                'temp_path' => $tempPath,
                'final_path' => $finalPath,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}
