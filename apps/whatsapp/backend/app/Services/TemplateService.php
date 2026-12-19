<?php

namespace App\Services;

use App\Models\WaTemplate;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use App\Services\Tenancy\TenantWhatsAppConfig;

class TemplateService
{
    public function __construct(
        private readonly TenantWhatsAppConfig $tenantWhatsAppConfig
    ) {
    }

    private function client(): Client
    {
        return new Client([
            'base_uri' => 'https://graph.facebook.com/v21.0/',
            'http_errors' => false,
            'timeout' => 30,
        ]);
    }

    private function token(): string
    {
        return $this->tenantWhatsAppConfig->forCurrentTenant()['access_token'];
    }

    private function wabaId(): string
    {
        return $this->tenantWhatsAppConfig->forCurrentTenant()['business_account_id'];
    }


    /**
     * Retrieve all templates from Meta.
     */
    public function fetchAllFromMeta(int $limit = 50): array
    {
        $res = $this->client()->get("{$this->wabaId()}/message_templates", [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->token(),
            ],
            'query' => [
                'limit' => $limit,
            ],
        ]);
        $json = json_decode((string)$res->getBody(), true) ?: [];
        if ($res->getStatusCode() !== 200) {
            Log::error('Meta API error: fetchAllFromMeta', [
                'status' => $res->getStatusCode(),
                'response' => $json,
            ]);
        }

        return $json;
    }

    /**
     * Retrieve a single template from Meta.
     */
    public function fetchOneFromMeta(string $templateId): array
    {
        $res = $this->client()->get($templateId, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->token(),
            ],
            'query' => [
                'fields' => 'name,status,language,category,components,rejected_reason,quality_score',
            ],
        ]);

        $json = json_decode((string)$res->getBody(), true) ?: [];
        if ($res->getStatusCode() !== 200) {
            Log::error('Meta API error: fetchOneFromMeta', [
                'id' => $templateId,
                'status' => $res->getStatusCode(),
                'response' => $json,
            ]);
        }

        return $json;
    }

    /**
     * Submit a template for approval.
     */
    public function submitToMeta(WaTemplate $tpl): array
    {
        $components = [];

        // Header component - support both new and legacy format
        $headerType = $tpl->header_type ?? null;
        $headerText = $tpl->header_text ?? null;

        if ($headerType && $headerText) {
            $headerComponent = [
                'type' => 'HEADER',
                'format' => strtoupper($headerType),
            ];

            if (strtoupper($headerType) === 'TEXT') {
                $headerComponent['text'] = $headerText;
            } else {
                // For media headers (IMAGE/DOCUMENT/VIDEO)
                $headerComponent['example'] = [
                    'header_handle' => [$headerText]
                ];
            }

            $components[] = $headerComponent;
        }

        // Body component - support both new and legacy format
        $bodyText = $tpl->body_text ?? $tpl->template ?? '';
        if ($bodyText) {
            $components[] = [
                'type' => 'BODY',
                'text' => $bodyText,
            ];
        }

        // Footer component - only if present
        if (!empty($tpl->footer_text)) {
            $components[] = [
                'type' => 'FOOTER',
                'text' => $tpl->footer_text,
            ];
        }

        // Buttons component - support enhanced button format
        $buttons = $this->getTemplateButtons($tpl);
        if (!empty($buttons)) {
            $formattedButtons = $this->formatButtonsForMeta($buttons);

            if (!empty($formattedButtons)) {
                $components[] = [
                    'type' => 'BUTTONS',
                    'buttons' => $formattedButtons,
                ];
            }
        }

        $requestData = [
            'name' => $tpl->name,
            'language' => $tpl->language,
            'category' => strtoupper($tpl->category),
            'components' => $components,
        ];

        $res = $this->client()->post("{$this->wabaId()}/message_templates", [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->token(),
                'Content-Type' => 'application/json',
            ],
            'json' => $requestData,
        ]);

        $json = json_decode((string)$res->getBody(), true) ?: [];

        if ($res->getStatusCode() === 200 || $res->getStatusCode() === 201) {
            $tpl->update([
                'status' => 'pending',
                'meta_id' => $json['id'] ?? null,
            ]);
        } else {
            Log::error('Meta API error: submitToMeta', [
                'template_name' => $tpl->name,
                'status' => $res->getStatusCode(),
                'response' => $json,
                'request_data' => $requestData,
            ]);
        }

        return $json;
    }

    /**
     * Get buttons from template (supports both old and new format)
     */
    private function getTemplateButtons(WaTemplate $tpl): array
    {
        // Try new button_params field first
        if (!empty($tpl->button_params)) {
            return is_array($tpl->button_params) ? $tpl->button_params : (json_decode($tpl->button_params, true) ?: []);
        }

        // Fallback to legacy buttons field if exists
        if (!empty($tpl->buttons)) {
            return is_array($tpl->buttons) ? $tpl->buttons : (json_decode($tpl->buttons, true) ?: []);
        }

        return [];
    }

    /**
     * Format buttons for Meta API
     */
    private function formatButtonsForMeta(array $buttons): array
    {
        $formatted = [];

        foreach ($buttons as $button) {
            if (!isset($button['type']) || !isset($button['text'])) {
                continue; // Skip invalid buttons
            }

            $metaButton = [
                'type' => strtoupper($button['type']),
                'text' => $button['text'],
            ];

            switch (strtoupper($button['type'])) {
                case 'URL':
                    if (isset($button['url'])) {
                        $metaButton['url'] = $button['url'];
                    }
                    if (isset($button['example']) && is_array($button['example'])) {
                        $metaButton['example'] = $button['example'];
                    }
                    break;

                case 'PHONE_NUMBER':
                    if (isset($button['phone_number'])) {
                        $metaButton['phone_number'] = $button['phone_number'];
                    }
                    break;

                case 'COPY_CODE':
                    if (isset($button['example']) && is_array($button['example'])) {
                        $metaButton['example'] = $button['example'];
                    }
                    break;

                case 'QUICK_REPLY':
                    // Quick replies only need type and text
                    break;

                case 'OTP':
                    // OTP buttons are handled automatically by WhatsApp
                    break;

                // Legacy button types support
                case 'URL_CALL':
                    $metaButton['type'] = 'URL';
                    if (isset($button['payload'])) {
                        $metaButton['url'] = $button['payload'];
                    }
                    break;

                case 'PHONE_CALL':
                    $metaButton['type'] = 'PHONE_NUMBER';
                    if (isset($button['payload'])) {
                        $metaButton['phone_number'] = $button['payload'];
                    }
                    break;
            }

            $formatted[] = $metaButton;
        }

        return $formatted;
    }

    /**
     * Update (resubmit) an existing template.
     * Note: Meta only allows limited edits (e.g., category or buttons).
     */
    public function updateOnMeta(string $templateId, array $updates): array
    {
        $res = $this->client()->post($templateId, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->token(),
                'Content-Type' => 'application/json',
            ],
            'json' => $updates,
        ]);

        $json = json_decode((string)$res->getBody(), true) ?: [];
        if ($res->getStatusCode() !== 200) {
            Log::error('Meta API error: updateOnMeta', [
                'id' => $templateId,
                'status' => $res->getStatusCode(),
                'response' => $json,
            ]);
        }

        return $json;
    }

    /**
     * Delete a template from Meta.
     */
    public function deleteFromMeta(string $templateId): array
    {
        $res = $this->client()->delete($templateId, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->token(),
            ],
        ]);

        $json = json_decode((string)$res->getBody(), true) ?: [];
        if ($res->getStatusCode() !== 200) {
            Log::error('Meta API error: deleteFromMeta', [
                'id' => $templateId,
                'status' => $res->getStatusCode(),
                'response' => $json,
            ]);
        }

        return $json;
    }
}
