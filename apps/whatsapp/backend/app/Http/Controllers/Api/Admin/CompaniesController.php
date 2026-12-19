<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\SaasTenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompaniesController extends Controller
{
    public function index()
    {
        $companies = SaasTenant::query()
            ->select([
                'id',
                'slug',
                'name',
                'status',
                'timezone',
                'locale',
                'wa_phone_number_id',
                'wa_business_account_id',
                'inbound_keywords_text',
                'inbound_route_priority',
                'is_default',
                'is_inbound_default',
            ])
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return response()->json(['success' => true, 'data' => $companies]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);

        $company = SaasTenant::create(array_merge($validated, [
            'slug' => str($validated['slug'])->slug()->toString(),
            'status' => $validated['status'] ?? 'active',
            'timezone' => $validated['timezone'] ?? 'Asia/Dubai',
            'locale' => $validated['locale'] ?? 'en',
            'is_default' => (bool) ($validated['is_default'] ?? false),
            'is_inbound_default' => (bool) ($validated['is_inbound_default'] ?? false),
            'inbound_route_priority' => (int) ($validated['inbound_route_priority'] ?? 0),
        ]));

        return response()->json(['success' => true, 'data' => $company], 201);
    }

    public function update(Request $request, SaasTenant $company)
    {
        $validated = $this->validatePayload($request, $company);

        if (isset($validated['slug'])) {
            $validated['slug'] = str($validated['slug'])->slug()->toString();
        }
        if (array_key_exists('is_default', $validated)) {
            $validated['is_default'] = (bool) $validated['is_default'];
        }
        if (array_key_exists('is_inbound_default', $validated)) {
            $validated['is_inbound_default'] = (bool) $validated['is_inbound_default'];
        }
        if (array_key_exists('inbound_route_priority', $validated)) {
            $validated['inbound_route_priority'] = (int) $validated['inbound_route_priority'];
        }

        $company->update($validated);

        return response()->json(['success' => true, 'data' => $company]);
    }

    public function destroy(SaasTenant $company)
    {
        if ($company->is_default) {
            abort(422, 'Default company cannot be deleted.');
        }

        $company->delete();

        return response()->json(['success' => true, 'data' => ['ok' => true]]);
    }

    private function validatePayload(Request $request, ?SaasTenant $company = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'slug' => [
                'required',
                'string',
                'max:191',
                Rule::unique('saas_tenants', 'slug')->ignore($company?->id),
            ],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'suspended'])],
            'timezone' => ['nullable', 'string', 'max:64'],
            'locale' => ['nullable', 'string', 'max:16'],
            'wa_phone_number_id' => ['nullable', 'string', 'max:191'],
            'wa_business_account_id' => ['nullable', 'string', 'max:191'],
            'inbound_keywords_text' => ['nullable', 'string'],
            'inbound_route_priority' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_default' => ['nullable', 'boolean'],
            'is_inbound_default' => ['nullable', 'boolean'],
        ]);
    }
}
