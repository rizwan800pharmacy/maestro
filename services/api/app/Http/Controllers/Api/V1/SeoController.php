<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PagePublication;
use App\Models\Redirect;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SeoController extends Controller
{
    public function redirects(): JsonResponse
    {
        return response()->json(['data' => Redirect::query()->latest()->get()]);
    }

    public function storeRedirect(Request $request): JsonResponse
    {
        $data = $this->validateRedirect($request);
        $this->guardLoop($data['source_path'], $data['destination_url']);
        $redirect = Redirect::create($data);
        $this->audit($request, 'cms.redirect.created', $redirect);

        return response()->json(['data' => $redirect], 201);
    }

    public function updateRedirect(Request $request, Redirect $redirect): JsonResponse
    {
        $data = $this->validateRedirect($request, $redirect);
        $this->guardLoop($data['source_path'], $data['destination_url'], $redirect->id);
        $redirect->update($data);
        $this->audit($request, 'cms.redirect.updated', $redirect);

        return response()->json(['data' => $redirect->fresh()]);
    }

    public function resolve(Request $request): JsonResponse
    {
        $path = '/'.ltrim((string) $request->query('path'), '/');
        $redirect = Redirect::query()->where('source_path', $path)->where('enabled', true)->firstOrFail();

        return response()->json(['data' => ['destination_url' => $redirect->destination_url, 'status_code' => $redirect->status_code]]);
    }

    public function sitemap(): JsonResponse
    {
        $publications = PagePublication::query()->with('version.page')->latest('published_at')->get()->map(fn ($p) => ['path' => $p->version->page->type === 'post' ? "/blog/{$p->locale}/{$p->slug}" : "/pages/{$p->locale}/{$p->slug}", 'last_modified' => $p->published_at?->toIso8601String(), 'change_frequency' => $p->version->page->type === 'post' ? 'weekly' : 'monthly', 'priority' => $p->version->page->type === 'post' ? 0.7 : 0.8]);
        $warehouses = Warehouse::query()->where('status', 'published')->get()->map(fn ($w) => ['path' => '/warehouses/'.$w->reference, 'last_modified' => ($w->published_at ?? $w->updated_at)?->toIso8601String(), 'change_frequency' => 'daily', 'priority' => 0.8]);

        return response()->json(['data' => $publications->concat($warehouses)->values()]);
    }

    private function validateRedirect(Request $request, ?Redirect $redirect = null): array
    {
        return $request->validate(['source_path' => ['required', 'string', 'max:1000', 'starts_with:/', Rule::unique('redirects', 'source_path')->ignore($redirect)], 'destination_url' => ['required', 'string', 'max:2048', function ($a, $v, $fail) {
            if (! str_starts_with($v, '/') && ! filter_var($v, FILTER_VALIDATE_URL)) {
                $fail('Destination must be an internal path or full URL.');
            }
        }], 'status_code' => ['required', Rule::in([301, 302])], 'enabled' => ['required', 'boolean']]);
    }

    private function guardLoop(string $source, string $destination, ?int $ignore = null): void
    {
        $path = parse_url($destination, PHP_URL_PATH);
        if ($path === $source) {
            throw ValidationException::withMessages(['destination_url' => ['A redirect cannot point to itself.']]);
        }$seen = [$source => true];
        for ($i = 0; $i < 10 && is_string($path) && str_starts_with($path, '/'); $i++) {
            if (isset($seen[$path])) {
                throw ValidationException::withMessages(['destination_url' => ['This redirect would create a loop.']]);
            }$seen[$path] = true;
            $next = Redirect::query()->when($ignore, fn ($q) => $q->whereKeyNot($ignore))->where('source_path', $path)->where('enabled', true)->value('destination_url');
            if (! $next) {
                return;
            }$path = parse_url($next, PHP_URL_PATH);
        }
    }

    private function audit(Request $request, string $action, Redirect $redirect): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'organization_id' => $request->attributes->get('organization')->id, 'action' => $action, 'resource_type' => 'redirect', 'resource_id' => (string) $redirect->id, 'after' => json_encode($redirect->only(['source_path', 'destination_url', 'status_code', 'enabled'])), 'request_id' => $request->header('X-Request-ID'), 'ip_address' => $request->ip(), 'created_at' => now()]);
    }
}
