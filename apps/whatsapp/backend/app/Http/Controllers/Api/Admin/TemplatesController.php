<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\WaTemplate;
use App\Services\TemplateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class TemplatesController extends Controller
{
    public function index()
    {
        return WaTemplate::orderByDesc('id')->get();
    }

    public function store(Request $r, TemplateService $svc)
    {
        $data = $r->validate([
            'name' => 'required|string|max:255|regex:/^[a-z0-9_]+$/',
            'language' => 'required|string|max:10',
            'category' => ['required', Rule::in(['MARKETING', 'UTILITY', 'AUTHENTICATION', 'marketing', 'utility', 'authentication'])],
            'status' => ['nullable', Rule::in(['approved', 'rejected', 'pending', 'draft'])],
            'components' => "nullable|string",
            'placeholders' => 'nullable|string',
            'template' => 'nullable|string', // Made optional since body_text can be used instead

            // API fields for template creation
            'parameter_format' => 'nullable|string|in:named,positional',
            // New individual field format
            'header_type' => 'nullable|string|in:TEXT,IMAGE,DOCUMENT,VIDEO',
            'header_text' => 'nullable|string|max:1024',
            'body_text' => 'nullable|string|max:1024',
            'footer_text' => 'nullable|string|max:60',

            // Enhanced buttons support
            'buttons' => 'nullable|array|max:3',
            'buttons.*.type' => 'required_with:buttons|in:QUICK_REPLY,URL,PHONE_NUMBER,COPY_CODE,OTP',
            'buttons.*.text' => 'required_with:buttons|string|max:25',
            'buttons.*.payload' => 'nullable|string|max:256', // Keep for backward compatibility

            // Button type specific fields
            'buttons.*.url' => 'required_if:buttons.*.type,URL|nullable|url|max:2000',
            'buttons.*.phone_number' => 'required_if:buttons.*.type,PHONE_NUMBER|nullable|string|max:20',
            'buttons.*.example' => 'nullable|array',
            'buttons.*.example.*' => 'string|max:100',
        ]);

        // Ensure either template or body_text is provided
        if (empty($data['template']) && empty($data['body_text'])) {
            return response()->json([
                'error' => 'Either template or body_text field is required'
            ], 422);
        }

        // Normalize data - support both old and new formats
        $normalizedData = $this->normalizeTemplateData($data);

        // Create template with all existing and new fields
        $tpl = WaTemplate::create($normalizedData);

        // Auto-submit to Meta API if it's a complete template
        if ($this->isCompleteTemplate($normalizedData)) {
            try {
                $metaResponse = $svc->submitToMeta($tpl);

                if (isset($metaResponse['id'])) {
                    $tpl->update([
                        'meta_id' => $metaResponse['id'],
                        'status' => 'pending',
                    ]);
                }

                return response()->json([
                    'success' => true,
                    'template' => $tpl->fresh(),
                    'meta_response' => $metaResponse,
                    'message' => 'Template created and submitted to Meta'
                ]);

            } catch (\Exception $e) {
                Log::error('Meta API submission failed', [
                    'template_id' => $tpl->id,
                    'error' => $e->getMessage()
                ]);

                return response()->json([
                    'success' => true,
                    'template' => $tpl,
                    'meta_error' => $e->getMessage(),
                    'message' => 'Template created but Meta submission failed'
                ]);
            }
        }

        return $tpl;
    }

    /**
     * Normalize template data to support both old and new formats
     */
    private function normalizeTemplateData(array $data): array
    {
        $normalized = [
            'name' => $data['name'],
            'language' => $data['language'],
            'category' => $data['category'],
            'status' => strtolower($data['status'] ?? 'draft'),
            'components' => $data['components'] ?? "",
            'placeholders' => $data['placeholders'] ?? "",
            'template' => $data['template'] ?? "",
            'parameter_format' => $data['parameter_format'] ?? 'positional',
            'meta_id' => $data['meta_id'] ?? null,
        ];

        // Handle header - support both formats
        if (isset($data['header_type']) && isset($data['header_text'])) {
            $normalized['header_type'] = $data['header_type'];
            $normalized['header_text'] = $data['header_text'];
        } elseif (isset($data['header']['format']) && isset($data['header']['text'])) {
            $normalized['header_type'] = $data['header']['format'];
            $normalized['header_text'] = $data['header']['text'];
        }

        // Handle body - support both formats
        if (isset($data['body_text'])) {
            $normalized['body_text'] = $data['body_text'];
        } elseif (isset($data['body']['text'])) {
            $normalized['body_text'] = $data['body']['text'];
        } elseif (!empty($data['template'])) {
            // Use legacy template field as body_text if body_text is not provided
            $normalized['body_text'] = $data['template'];
        }

        // Handle footer - support both formats
        if (isset($data['footer_text'])) {
            $normalized['footer_text'] = $data['footer_text'];
        } elseif (isset($data['footer']['text'])) {
            $normalized['footer_text'] = $data['footer']['text'];
        }

        // Handle buttons - enhanced format
        if (isset($data['buttons']) && is_array($data['buttons'])) {
            $formattedButtons = $this->formatButtonsForStorage($data['buttons']);
            $normalized['button_params'] = $formattedButtons; // Keep for backward compatibility
            $normalized['buttons'] = $formattedButtons; // New enhanced field
        }

        return $normalized;
    }

    /**
     * Format buttons for storage
     */
    private function formatButtonsForStorage(array $buttons): array
    {
        $formatted = [];

        foreach ($buttons as $button) {
            $formattedButton = [
                'type' => $button['type'],
                'text' => $button['text'],
            ];

            // Keep legacy payload field for backward compatibility
            if (isset($button['payload'])) {
                $formattedButton['payload'] = $button['payload'];
            }

            switch ($button['type']) {
                case 'URL':
                    if (isset($button['url'])) {
                        $formattedButton['url'] = $button['url'];
                    }
                    if (isset($button['example'])) {
                        $formattedButton['example'] = $button['example'];
                    }
                    break;

                case 'PHONE_NUMBER':
                    if (isset($button['phone_number'])) {
                        $formattedButton['phone_number'] = $button['phone_number'];
                    }
                    break;

                case 'COPY_CODE':
                    if (isset($button['example'])) {
                        $formattedButton['example'] = $button['example'];
                    }
                    break;

                case 'QUICK_REPLY':
                case 'OTP':
                    // These types don't need additional fields
                    break;
            }

            $formatted[] = $formattedButton;
        }

        return $formatted;
    }

    /**
     * Check if template has all required fields for Meta submission
     */
    private function isCompleteTemplate(array $data): bool
    {
        $hasBodyText = !empty($data['body_text']) || !empty($data['template']);

        return !empty($data['name']) &&
               !empty($data['language']) &&
               !empty($data['category']) &&
               $hasBodyText;
    }

    public function update(Request $r, WaTemplate $template)
    {
        $data = $r->validate([
            'name' => 'required|string|max:255',
            'language' => 'required|string|max:10',
            'category' => ['required', Rule::in(['marketing', 'utility', 'authentication'])],
            'status' => ['required', Rule::in(['approved', 'rejected', 'pending', 'draft'])],
            'components' => "nullable|string",
            'placeholders' => 'nullable|string',
            'template' => 'required|string',
        	'input_map' => 'nullable|array|min:1'
        ]);
        // if ($template->status !== 'DRAFT') {
        //     abort(422, 'Only DRAFT templates can be edited');
        // }
        $data['components'] = $data['components'] ?? "";
        $data['placeholders'] = $data['placeholders'] ?? null;
    	if(!isset($data['input_map']) || !count($data['input_map'])) {
        	$data['input_map'] = null;
        }
        $data['status'] = strtolower($data['status']);
        $template->update($data);
        return $template;
    }

    public function destroy(WaTemplate $template)
    {
        if (strtolower((string) $template->status) !== 'draft') abort(422, 'Only draft templates can be deleted');
        $template->delete();
        return ['ok' => true];
    }

    public function submit(WaTemplate $template, TemplateService $svc)
    {
        if (strtolower((string) $template->status) !== 'draft') abort(422, 'Only draft templates can be submitted');
        $res = $svc->submitToMeta($template);
        return ['ok' => true, 'meta_response' => $res, 'template' => $template->fresh()];
    }

    public function refresh(WaTemplate $template, TemplateService $svc)
    {
        if (empty($template->meta_id)) {
            abort(422, 'Template is not linked to Meta yet (missing meta_id). Submit it first.');
        }

        $res = $svc->fetchOneFromMeta((string) $template->meta_id);
        // Update local record
        $template->update([
            'name' => $res['name'] ?? $template->name,
            'language' => $res['language'] ?? $template->language,
            'category' => $res['category'] ?? $template->category,
            'status' => isset($res['status']) ? strtolower((string) $res['status']) : $template->status,
            'components' => isset($res['components']) ? json_encode($res['components']) : $template->components,
            'core_json' => $res,
        ]);
        return ['ok' => true, 'meta_response' => $res, 'template' => $template->fresh()];
    }

    public function syncTemplates(TemplateService $svc)
    {
        $user = request()->user();
        $canSync = !empty($user?->is_super_admin) || !empty($user?->is_admin);
        if (!$canSync) {
            return response()->json([
                'ok' => false,
                'message' => 'Forbidden',
                'meta_response' => [],
            ], 403);
        }
        $res = $svc->fetchAllFromMeta(100);
    	//return response()->json($res);
        if($res['data']) {
        	$button_params = [];
        	//WaTemplate::where('id', '>', 0)->delete();
            foreach ($res['data'] as $tplData) {
                $template = WaTemplate::firstOrNew([
                    'name' => $tplData['name'],
                ]);
                $template->name = $tplData['name'] ?? $template->name;
                $template->language = $tplData['language'] ?? $template->language;
                $template->category = $tplData['category'] ?? $template->category;
                $template->status = strtolower($tplData['status'] ?? $template->status);
                $template->components = "";//isset($tplData['components']) ? json_encode($tplData['components']) : $template->components;
                $template->meta_id = $tplData['id'] ?? $template->meta_id;
                $template->parameter_format = strtolower($tplData['parameter_format'] ?? $template->parameter_format);
            	$template->core_json = $tplData;

                $bodyText = "";
                $button_params = [];
                if (!empty($tplData['components']) && is_array($tplData['components'])) {
                    foreach ($tplData['components'] as $comp) {
                        $compType = isset($comp['type']) ? strtoupper($comp['type']) : null;
                        if ($compType === 'BODY') {
                            $bodyText = $comp['text'] ?? $comp['body'] ?? "";
                            // break;
                        }
                        else if ($compType === 'BUTTONS') {
                            foreach ($comp['buttons'] as $button) {
                                //if ($button['type'] === 'TEXT' && !empty($button['text'])) {
                            	if('FLOW' !== $button['type']) {
                                    $button_params[] = [
                                        'label' => $button['type'],
                                        'hints' => $button['example'][0] ?? $button['text'],
                                    ];
                                }
                                //}
                            }
                            // break;
                        }
                    }
                }
                $template->template = $bodyText;
                if(count($button_params)>0) {
                    $template->button_params = $button_params;
                }
                $template->save();
                $activeTemplates[] = $template->id;
            }

            // WaTemplate::whereNotIn('id', $activeTemplates)->update([
            //     'status' => 'rejected'
            // ]);
        	WaTemplate::whereNotIn('id', $activeTemplates)->delete();
        } 
        return ['ok' => true, 'meta_response' => $res];
    }
}
