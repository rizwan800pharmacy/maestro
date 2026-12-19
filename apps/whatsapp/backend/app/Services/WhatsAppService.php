<?php

namespace App\Services;

use GuzzleHttp\Client;
use Netflie\WhatsAppCloudApi\WhatsAppCloudApi;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Services\Tenancy\TenantWhatsAppConfig;

class WhatsAppService
{
    public function __construct(
        private readonly TenantWhatsAppConfig $tenantWhatsAppConfig
    ) {
    }

    /** Keep a reusable WA SDK instance, but rebuild it when token changes */
    private ?WhatsAppCloudApi $wa = null;
    private string $waTokenUsed = '';

    /** ===== Core helpers ===== */

    private function accessToken(): string
    {
        return $this->tenantWhatsAppConfig->forCurrentTenant()['access_token'];
    }

    private function phoneNumberId(): string
    {
        return $this->tenantWhatsAppConfig->forCurrentTenant()['phone_number_id'];
    }

    private function client(): Client
    {
        return new Client([
            'http_errors' => false,
            'timeout'     => 60,
            'base_uri'    => 'https://graph.facebook.com/v23.0/',
        ]);
    }

    /** Lazily (re)build Netflie client so it picks up rotated tokens */
    private function wa(): WhatsAppCloudApi
    {
        $current = $this->accessToken();
        if (!$this->wa || $current !== $this->waTokenUsed) {
            $this->wa = new WhatsAppCloudApi([
                'from_phone_number_id' => $this->phoneNumberId(),
                'access_token'         => $current,
            ]);
            $this->waTokenUsed = $current;
        }
        return $this->wa;
    }

    /** ===== Sending ===== */

    public function sendText(string $toE164, string $text): void
    {
        if (config('services.rental_demo')) return;
        // Uses the Netflie client (auto-refreshes token via wa())
        $this->wa()->sendTextMessage($toE164, $text);
    }

   /* public function sendTemplate(string $toE164, string $name, string $languageCode = 'en_US', array $components = []): void
    {
        $this->client()->post($this->phoneNumberId().'/messages', [
            'headers' => [
                'Authorization' => 'Bearer '.$this->accessToken(),
                'Content-Type'  => 'application/json',
            ],
            'json' => [
                'messaging_product' => 'whatsapp',
                'to'       => $toE164,
                'type'     => 'template',
                'template' => [
                    'name'       => $name,
                    'language'   => ['code' => $languageCode],
                    'components' => $components,
                ],
            ],
        ]);
    }*/


// App\Services\WhatsAppService.php
// public function sendTemplate(string $toE164, string $name, string $languageCode = 'en_US', array $components = []): array
// {
//     $client = new \GuzzleHttp\Client(['base_uri' => 'https://graph.facebook.com/v21.0/', 'http_errors' => false, 'timeout' => 30]);

//     $res = $client->post(config('services.whatsapp.phone_number_id').'/messages', [
//         'headers' => [
//             'Authorization' => 'Bearer '.$this->accessToken(),
//             'Content-Type'  => 'application/json',
//         ],
//         'json' => [
//             'messaging_product' => 'whatsapp',
//             'to'       => $toE164,             // E.164 digits only (no +)
//             'type'     => 'template',
//             'template' => [
//                 'name'     => $name,
//                 'language' => ['code' => $languageCode]
//             ],
//         ]
//     ]);



// App\Services\WhatsAppService.php

/*
public function sendTemplate(string $toE164, string $name, string $languageCode = 'en', array $components = []): array
{
    $client = new \GuzzleHttp\Client([
        'base_uri'   => 'https://graph.facebook.com/v21.0/',
        'http_errors'=> false,
        'timeout'    => 30,
    ]);

    // Build template (omit components if empty)
    $template = [
        'name'     => $name,
        'language' => ['code' => $languageCode],
    ];
    if (!empty($components)) {
        $template['components'] = $components;
    }

    $payload = [
        'messaging_product' => 'whatsapp',
        'to'       => $toE164,   // digits only, no '+'
        'type'     => 'template',
        'template' => $template,
    ];

    $res = $client->post($this->phoneNumberId().'/messages', [
        'headers' => [
            'Authorization' => 'Bearer '.$this->accessToken(),
            'Content-Type'  => 'application/json',
        ],
        'json' => $payload,
    ]);

    $status = $res->getStatusCode();
    $body   = (string) $res->getBody();

    \Log::debug('WA sendTemplate response', [
        'status'  => $status,
        'body'    => $body,
        'payload' => $payload,
    ]);

    if ($status !== 200) {
        throw new \RuntimeException('WA send failed: '.$body, $status);
    }

    return json_decode($body, true) ?: [];
}
*/

// app/Services/WhatsAppService.php


//Working copy
/*
public function sendTemplate(string $toE164, string $name, string $languageCode = 'en', array $components = []): array
{
    // Normalize phone (digits only)
    $to = preg_replace('/\D+/', '', $toE164);

    // Normalize language: support short codes like "en" -> "en_US"
    if (\strlen($languageCode) === 2) {
        $languageCode = $languageCode === 'en' ? 'en' : \strtolower($languageCode) . '_' . \strtoupper($languageCode);
    }

    $payload = [
        'messaging_product' => 'whatsapp',
        'to'       => $to,
        'type'     => 'template',
        'template' => [
            'name'     => $name,
            'language' => ['code' => $languageCode],
            // IMPORTANT: omit the key entirely when there are no params/components
            // Some templates have zero placeholders; sending [] causes param-count errors.
        ],
    ];

    if (!empty($components)) {
        $payload['template']['components'] = $components;
    }

    $client = new \GuzzleHttp\Client([
        'base_uri'    => 'https://graph.facebook.com/v21.0/',
        'http_errors' => false,
        'timeout'     => 30,
    ]);

//exit( json_encode($payload));
    $res = $client->post($this->phoneNumberId() . '/messages', [
        'headers' => [
            'Authorization' => 'Bearer ' . $this->accessToken(),
            'Content-Type'  => 'application/json',
        ],
        'json' => $payload,
    ]);

    $status = $res->getStatusCode();
    $body   = (string) $res->getBody();

    \Log::debug('WA sendTemplate response', [
        'status'  => $status,
        'body'    => $body,
        'payload' => $payload,
    ]);

    if ($status !== 200) {
        throw new \RuntimeException("WA send failed: " . $body, $status);
    }

    return json_decode($body, true) ?: [];
}
*/

public function sendTemplate(
    string $toE164,
    string $name,
    string $languageCode = 'en',
    array $components = [],                 // (existing) raw WA "components" pass-through
    array $positional = []                  // (new) helper for POSITIONAL placeholders
): array {
    // Normalize phone (digits only)
    $to = preg_replace('/\D+/', '', $toE164);

    // Normalize language: allow "en" or "en_US"
    if (strlen($languageCode) === 2) {
        $languageCode = $languageCode === 'en' ? 'en' : strtolower($languageCode) . '_' . strtoupper($languageCode);
    }

    // If caller provided $positional, build WhatsApp "components" out of it
    if (empty($components) && !empty($positional)) {
        $components = $this->buildTemplateComponentsFromPositional($positional);
    }

    $template = [
        'name'     => $name,
        'language' => ['code' => $languageCode],
    ];

    // IMPORTANT: only include components when present
    if (!empty($components)) {
        $template['components'] = $components;
    }

    $payload = [
        'messaging_product' => 'whatsapp',
        'to'       => $to,
        'type'     => 'template',
        'template' => $template,
    ];

    // Use the shared client so it picks v23 base + timeout etc.
    $res = $this->client()->post($this->phoneNumberId().'/messages', [
        'headers' => [
            'Authorization' => 'Bearer '.$this->accessToken(),
            'Content-Type'  => 'application/json',
        ],
        'json' => $payload,
    ]);

    $status = $res->getStatusCode();
    $body   = (string) $res->getBody();

    \Log::debug('WA sendTemplate response', [
        'status'  => $status,
        'body'    => $body,
        'payload' => $payload,
    ]);

    if ($status !== 200) {
        throw new \RuntimeException("WA send failed: ".$body, $status);
    }

    return json_decode($body, true) ?: [];
}



    public function sendReaction(string $to, string $targetWamid, string $emoji = '👍'): array
    {
        $res = $this->client()->post($this->phoneNumberId().'/messages', [
            'headers' => [
                'Authorization' => 'Bearer '.$this->accessToken(),
                'Content-Type'  => 'application/json',
            ],
            'json' => [
                'messaging_product' => 'whatsapp',
                'to'   => $to,
                'type' => 'reaction',
                // empty emoji "" removes your reaction
                'reaction' => ['message_id' => $targetWamid, 'emoji' => $emoji],
            ],
        ]);

        return json_decode((string) $res->getBody(), true) ?: [];
    }

    /** Upload a local file to WhatsApp -> returns media ID */
    public function uploadMedia(string $filePath, string $mime): string
    {
        $res = $this->client()->post($this->phoneNumberId().'/media', [
            'headers' => [
                'Authorization' => 'Bearer '.$this->accessToken(),
            ],
            'multipart' => [
                ['name' => 'messaging_product', 'contents' => 'whatsapp'],
                ['name' => 'file', 'contents' => fopen($filePath, 'r'), 'filename' => basename($filePath)],
                ['name' => 'type', 'contents' => $mime],
            ],
        ]);

        $data = json_decode((string) $res->getBody(), true) ?: [];
        if (empty($data['id'])) {
            throw new \RuntimeException('Media upload failed: '.substr((string) $res->getBody(), 0, 500));
        }
        return $data['id'];
    }

    /** Send media after upload (by media ID) */
    public function sendMediaById(string $to, string $type, string $mediaId, ?string $caption = null, ?string $filename = null): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'to'   => $to,
            'type' => $type,
        ];

        switch ($type) {
            case 'image':
                $payload['image'] = ['id' => $mediaId] + array_filter(['caption' => $caption]);
                break;
            case 'video':
                $payload['video'] = ['id' => $mediaId] + array_filter(['caption' => $caption]);
                break;
            case 'audio':
                $payload['audio'] = ['id' => $mediaId];
                break;
            case 'document':
                $payload['document'] = ['id' => $mediaId] + array_filter([
                    'caption'  => $caption,
                    'filename' => $filename,
                ]);
                break;
            case 'sticker':
                $payload['sticker'] = ['id' => $mediaId];
                break;
        }

        return $this->postMessage($payload);
    }

    /** Send media by public URL (no upload) */
    public function sendMediaByUrl(string $to, string $type, string $link, ?string $caption = null, ?string $filename = null): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'to'   => $to,
            'type' => $type,
        ];

        switch ($type) {
            case 'image':
                $payload['image'] = ['link' => $link] + array_filter(['caption' => $caption]);
                break;
            case 'video':
                $payload['video'] = ['link' => $link] + array_filter(['caption' => $caption]);
                break;
            case 'audio':
                $payload['audio'] = ['link' => $link];
                break;
            case 'document':
                $payload['document'] = ['link' => $link] + array_filter([
                    'caption'  => $caption,
                    'filename' => $filename,
                ]);
                break;
            case 'sticker':
                $payload['sticker'] = ['link' => $link];
                break;
        }

        return $this->postMessage($payload);
    }

    private function postMessage(array $json): array
    {
        $res = $this->client()->post($this->phoneNumberId().'/messages', [
            'headers' => [
                'Authorization' => 'Bearer '.$this->accessToken(),
                'Content-Type'  => 'application/json',
            ],
            'json' => $json,
        ]);

        $data = json_decode((string) $res->getBody(), true) ?: [];
        if (!empty($data['error'])) {
            throw new \RuntimeException('Send failed: '.json_encode($data['error']));
        }
        return $data;
    }

    /**
     * Extract WhatsApp timestamp from API response.
     * WhatsApp API returns timestamp as a Unix timestamp integer in the response.
     */
    private function extractWhatsappTimestamp(array $data): ?int
    {
        return isset($data['messages'][0]['timestamp']) 
            ? (int) $data['messages'][0]['timestamp'] 
            : null;
    }

    /**
     * Convert WhatsApp Unix timestamp to MySQL datetime string.
     */
    public function convertToDateTime(?int $timestamp): ?string
    {
        if ($timestamp === null) {
            return null;
        }
        return date('Y-m-d H:i:s', $timestamp);
    }

    /** ===== Media retrieval (inbound) ===== */

    public function getMediaUrl(string $mediaId): ?string
    {
        $res = $this->client()->get($mediaId, [
            'headers' => ['Authorization' => 'Bearer '.$this->accessToken()],
        ]);
        $json = json_decode((string) $res->getBody(), true);
        return $json['url'] ?? null; // temporary URL
    }

    public function downloadToStorage(string $url, string $disk, string $path): array
    {
        try {
            $client = new Client([
                'http_errors'     => false,
                'timeout'         => 30,
                'allow_redirects' => ['track_redirects' => true],
            ]);

            $res = $client->get($url, [
                'headers' => [
                    // use the CURRENT token, not a cached config value
                    'Authorization' => 'Bearer '.$this->accessToken(),
                ],
            ]);

            $status = $res->getStatusCode();
            $ctype  = $res->getHeaderLine('Content-Type');
            $bytes  = (string) $res->getBody();

            Log::debug('WA download response', [
                'status' => $status,
                'ctype'  => $ctype,
                'len'    => strlen($bytes),
                'redir'  => $res->getHeader('X-Guzzle-Redirect-History'),
            ]);

            if ($status !== 200 || $bytes === '') {
                throw new \RuntimeException("Download failed: HTTP {$status}, bytes=".strlen($bytes));
            }

            $ok = Storage::disk($disk)->put($path, $bytes);
            if (!$ok) {
                throw new \RuntimeException("Storage put() failed: disk={$disk}, path={$path}");
            }

            return [
                'mime'   => $ctype,
                'bytes'  => strlen($bytes),
                'sha256' => hash('sha256', $bytes),
            ];
        } catch (\Throwable $e) {
            Log::error('WA downloadToStorage error', ['url' => $url, 'error' => $e->getMessage()]);
            throw $e;
        }
    }


	public function sendTextAdvanced(string $toE164, string $text, ?string $replyToWamid = null): array
{
    $client = new \GuzzleHttp\Client([
        'base_uri'    => 'https://graph.facebook.com/v21.0/',
        'http_errors' => false,
        'timeout'     => 30,
    ]);

    $payload = [
        'messaging_product' => 'whatsapp',
        'to'   => $toE164,
        'type' => 'text',
        'text' => ['body' => $text],
    ];

    if ($replyToWamid) {
        // This makes it a “reply” inside WhatsApp
        $payload['context'] = ['message_id' => $replyToWamid];
    }

    $res = $client->post($this->phoneNumberId().'/messages', [
        'headers' => [
            'Authorization' => 'Bearer '.$this->accessToken(),
            'Content-Type'  => 'application/json',
        ],
        'json' => $payload,
    ]);

    $status = $res->getStatusCode();
    $body   = (string) $res->getBody();
    \Log::debug('WA sendTextAdvanced response', ['status' => $status, 'body' => $body]);

    if ($status !== 200) {
        throw new \RuntimeException("WA text send failed: ".$body, $status);
    }

    return json_decode($body, true) ?: [];
}








// app/Services/WhatsAppService.php

public function sendInteractiveList(
    string $toE164,
    array $sections,                 // each: ['title' => '...', 'rows' => [['id'=>'opt1','title'=>'..','description'=>'..'], ...]]
    string $bodyText,
    ?string $buttonText = 'View options',
    ?array $header = null,           // e.g. ['type'=>'text','text'=>'Support']
    ?array $footer = null            // e.g. ['text'=>'800 Pharmacy']
): array {
    if (config('services.rental_demo')) return ['messages' => [['id' => 'demo-'.(string) \Illuminate\Support\Str::ulid()]]];
    $to = preg_replace('/\D+/', '', $toE164);

    $interactive = [
        'type'   => 'list',
        'body'   => ['text' => $bodyText],
        'action' => [
            'button'   => $buttonText ?: 'View options',
            'sections' => $sections,
        ],
    ];
    if ($header) $interactive['header'] = $header;
    if ($footer) $interactive['footer'] = $footer;

    $payload = [
        'messaging_product' => 'whatsapp',
        'to'   => $to,
        'type' => 'interactive',
        'interactive' => $interactive,
    ];

    $res = $this->client()->post($this->phoneNumberId().'/messages', [
        'headers' => [
            'Authorization' => 'Bearer '.$this->accessToken(),
            'Content-Type'  => 'application/json',
        ],
        'json' => $payload,
    ]);

    $status = $res->getStatusCode();
    $body   = (string) $res->getBody();

    \Log::debug('WA sendInteractiveList response', [
        'status'  => $status,
        'body'    => $body,
        'payload' => $payload,
    ]);

    if ($status !== 200) {
        throw new \RuntimeException('WA interactive list send failed: '.$body, $status);
    }

    return json_decode($body, true) ?: [];
}







/**
 * Build WhatsApp "components" for templates with POSITIONAL placeholders.
 *
 * $positional format (examples):
 * [
 *   'header'  => ['text' => ['ABC123']],              // header TEXT placeholders (if any)
 *   'body'    => ['Rizwan', '150.00'],               // body placeholders {{1}}, {{2}}, ...
 *   'buttons' => [                                    // button params by button index
 *     0 => ['url' => ['123456']],                    // URL button at index 0 needs one {{1}} param
 *   ],
 * ]
 *
 * Notes:
 * - Header only supports TEXT params here. (Extend for image/doc if needed.)
 * - Button index must match the order of buttons configured in the template.
 */
private function buildTemplateComponentsFromPositional(array $positional): array
{
    $components = [];

    // HEADER (TEXT) parameters, e.g. header has {{1}}...
    if (!empty($positional['header']) && !empty($positional['header']['text'])) {
        $params = array_map(fn($v) => ['type' => 'text', 'text' => (string)$v], $positional['header']['text']);
        $components[] = ['type' => 'header', 'parameters' => $params];
    }

    // BODY parameters
    if (!empty($positional['body'])) {
        $params = array_map(fn($v) => ['type' => 'text', 'text' => (string)$v], $positional['body']);
        $components[] = ['type' => 'body', 'parameters' => $params];
    }

    // BUTTON parameters
    // Example: buttons[0]['url'] = ['123456'] -> first URL button gets one parameter
    if (!empty($positional['buttons']) && is_array($positional['buttons'])) {
        foreach ($positional['buttons'] as $index => $btn) {
            // URL buttons
            if (!empty($btn['url'])) {
                foreach ((array)$btn['url'] as $urlParam) {
                    $components[] = [
                        'type'       => 'button',
                        'sub_type'   => 'url',
                        'index'      => (string)$index,
                        'parameters' => [
                            ['type' => 'text', 'text' => (string)$urlParam],
                        ],
                    ];
                }
            }

            // (If you later add other button sub_types like 'quick_reply', map them here)
        }
    }

    return $components;
}


public function sendFlowTemplate(string $toE164, string $name, string $languageCode = 'en', $headerText = "", $bodyText = "", $footerText = "", $flowData = []): array
{
    $to = preg_replace('/\D+/', '', $toE164);

    // Normalize language (ensure proper locale)
    if (strlen($languageCode) === 2) {
        $languageCode = $languageCode === 'en' ? 'en_US' : strtolower($languageCode) . '_' . strtoupper($languageCode);
    }

    // Payload for FLOW type message (new interactive format)
    $payload = [
        'messaging_product' => 'whatsapp',
        'to' => $to,
        'type' => 'interactive',
        'interactive' => [
            'type' => 'flow',
            'header' => [
                'type' => 'text',
                'text' => $headerText ?? "",
            ],
            'body' => [
                'text' => $bodyText ?? ""
            ],
            'footer' => [
                'text' => $footerText ?? ""
            ],
            'action' => [
                'name' => 'flow',
                'parameters' => [
                    'flow_message_version' => '3', // recommended latest version
                    'flow_token' => null, // optional, only needed for dynamic content
                    'flow_id' => $flowData['flow_id'] ?? '', // your actual flow id
                    'flow_action' => 'navigate',
                 	"flow_cta" => $flowData['text'] ?? ""
                    // 'navigate' => [
                    //     'screen' => 'QUESTION_ONE'
                    // ]
                ]
            ],
        ]
    ];

    $client = new \GuzzleHttp\Client([
        'base_uri' => 'https://graph.facebook.com/v21.0/',
        'http_errors' => false,
        'timeout' => 30,
    ]);

    $res = $client->post($this->phoneNumberId() . '/messages', [
        'headers' => [
            'Authorization' => 'Bearer ' . $this->accessToken(),
            'Content-Type'  => 'application/json',
        ],
        'json' => $payload,
    ]);

    $status = $res->getStatusCode();
    $body = (string) $res->getBody();

    \Log::debug('WA sendFlowTemplate response', [
        'status' => $status,
        'body' => $body,
        'payload' => $payload,
    ]);

    if ($status !== 200) {
        throw new \RuntimeException("WA send failed: " . $body, $status);
    }

    return json_decode($body, true) ?: [];
}

}
