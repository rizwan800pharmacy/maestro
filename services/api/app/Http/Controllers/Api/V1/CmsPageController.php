<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\StorePageRequest;
use App\Models\CmsCategory;
use App\Models\CmsTag;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PagePublication;
use App\Models\PageVersion;
use App\Services\CmsCacheInvalidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CmsPageController extends Controller
{
    public function index(): JsonResponse
    {
        $pages = Page::query()->whereIn('type', ['page', 'landing_page'])->with(['versions' => fn ($query) => $query->latest('version'), 'publications'])
            ->latest()->paginate(25);

        return response()->json($pages);
    }

    public function store(StorePageRequest $request): JsonResponse
    {
        return $this->createContent($request, $request->input('type') === 'landing_page' ? 'landing_page' : 'page');
    }

    public function indexPosts(): JsonResponse
    {
        return response()->json(Page::query()->where('type', 'post')->with(['versions', 'publications'])->latest()->paginate(25));
    }

    public function storePost(StorePageRequest $request): JsonResponse
    {
        return $this->createContent($request, 'post');
    }

    private function createContent(StorePageRequest $request, string $type): JsonResponse
    {
        $page = DB::transaction(function () use ($request, $type): Page {
            $page = Page::create(['type' => $type, 'status' => 'draft', 'created_by' => $request->user()->id]);
            $version = $page->versions()->create($this->versionData($request, 1));
            $this->syncTaxonomies($page, $request);
            $this->syncMediaUsages($version);
            $this->audit($request, "cms.{$type}.created", $page, null, ['status' => 'draft']);

            return $page;
        });

        return response()->json(['data' => $this->pageData($page->load('versions', 'publications'))], 201);
    }

    public function addVersion(StorePageRequest $request, string $pageId): JsonResponse
    {
        $version = DB::transaction(function () use ($request, $pageId): PageVersion {
            $page = Page::where('public_id', $pageId)->lockForUpdate()->firstOrFail();
            $next = ((int) $page->versions()->max('version')) + 1;
            $version = $page->versions()->create($this->versionData($request, $next));
            $this->syncTaxonomies($page, $request);
            $this->syncMediaUsages($version);
            $page->update(['status' => 'draft']);
            $this->audit($request, 'cms.page.version_created', $page, null, ['version_id' => $version->id, 'version' => $next]);

            return $version;
        });

        return response()->json(['data' => $this->versionDataForResponse($version)], 201);
    }

    public function previewUrl(Request $request, int $version): JsonResponse
    {
        $pageVersion = PageVersion::findOrFail($version);
        $url = URL::temporarySignedRoute('content.preview', now()->addMinutes(15), ['version' => $pageVersion->id]);

        return response()->json(['data' => ['url' => $url, 'expires_at' => now()->addMinutes(15)->toIso8601String()]]);
    }

    public function publish(Request $request, string $pageId, int $version, CmsCacheInvalidator $cache): JsonResponse
    {
        $publication = DB::transaction(function () use ($request, $pageId, $version): PagePublication {
            $page = Page::where('public_id', $pageId)->lockForUpdate()->firstOrFail();
            $pageVersion = $page->versions()->whereKey($version)->firstOrFail();
            if (blank($pageVersion->seo['title'] ?? null) || blank($pageVersion->seo['description'] ?? null)) {
                throw ValidationException::withMessages(['seo' => ['SEO title and description are required before publishing.']]);
            }
            $before = $page->publications()->where('locale', $pageVersion->locale)->first()?->page_version_id;
            $publication = PagePublication::updateOrCreate(
                ['page_id' => $page->id, 'locale' => $pageVersion->locale],
                ['page_version_id' => $pageVersion->id, 'slug' => $pageVersion->slug, 'published_at' => now(), 'published_by' => $request->user()->id],
            );
            $page->update(['status' => 'published', 'published_version_id' => $pageVersion->id, 'published_at' => now()]);
            $eventName = "cms.{$page->type}.published";
            $this->audit($request, $eventName, $page, ['version_id' => $before], ['version_id' => $pageVersion->id, 'locale' => $pageVersion->locale]);
            DB::table('event_outbox')->insert([
                'id' => (string) Str::ulid(), 'event_name' => $eventName, 'event_version' => 1,
                'aggregate_type' => $page->type, 'aggregate_id' => $page->public_id,
                'payload' => json_encode(['page_id' => $page->public_id, 'version_id' => $pageVersion->id, 'locale' => $pageVersion->locale, 'slug' => $pageVersion->slug], JSON_THROW_ON_ERROR),
                'deduplication_key' => "{$eventName}:{$page->public_id}:{$pageVersion->id}",
                'occurred_at' => now(), 'available_at' => now(), 'attempts' => 0,
            ]);

            return $publication;
        });

        $publishedVersion = $publication->version()->with('page')->firstOrFail();
        $cache->publication($publishedVersion->page->type, $publishedVersion->locale, $publishedVersion->slug);

        return response()->json(['data' => $this->versionDataForResponse($publishedVersion, true)]);
    }

    public function publicPage(string $locale, string $slug): JsonResponse
    {
        abort_unless(in_array($locale, ['en', 'ar'], true), 404);
        $publication = PagePublication::where('locale', $locale)->where('slug', $slug)
            ->whereHas('version.page', fn ($query) => $query->whereIn('type', ['page', 'landing_page']))->with('version.page')->firstOrFail();

        return response()->json(['data' => $this->versionDataForResponse($publication->version, true)]);
    }

    public function publicPosts(string $locale): JsonResponse
    {
        abort_unless(in_array($locale, ['en', 'ar'], true), 404);
        $posts = PagePublication::where('locale', $locale)->whereHas('version.page', fn ($query) => $query->where('type', 'post'))
            ->with('version.page')->latest('published_at')->paginate(12);

        return response()->json($posts->through(fn (PagePublication $publication) => $this->versionDataForResponse($publication->version, true)));
    }

    public function publicPost(string $locale, string $slug): JsonResponse
    {
        abort_unless(in_array($locale, ['en', 'ar'], true), 404);
        $publication = PagePublication::where('locale', $locale)->where('slug', $slug)
            ->whereHas('version.page', fn ($query) => $query->where('type', 'post'))->with('version.page')->firstOrFail();

        return response()->json(['data' => $this->versionDataForResponse($publication->version, true)]);
    }

    public function preview(PageVersion $version): JsonResponse
    {
        return response()->json(['data' => $this->versionDataForResponse($version, false, true)]);
    }

    private function versionData(StorePageRequest $request, int $version): array
    {
        return ['version' => $version, 'locale' => $request->string('locale'), 'title' => $request->string('title'),
            'slug' => $request->string('slug'), 'excerpt' => $request->input('excerpt'), 'blocks' => $request->input('blocks'),
            'seo' => $request->input('seo', []), 'created_by' => $request->user()->id];
    }

    private function pageData(Page $page): array
    {
        $page->loadMissing('categories', 'tags');

        return ['id' => $page->public_id, 'type' => $page->type, 'status' => $page->status,
            'versions' => $page->versions->map(fn (PageVersion $version) => $this->versionDataForResponse($version))->values(),
            'published_locales' => $page->publications->pluck('slug', 'locale'),
            'categories' => $page->categories->map->only(['public_id', 'name', 'slug'])->values(),
            'tags' => $page->tags->map->only(['public_id', 'name', 'slug'])->values()];
    }

    private function versionDataForResponse(PageVersion $version, bool $published = false, bool $preview = false): array
    {
        $seo = $version->seo;
        if ($preview) {
            $seo['robots'] = 'noindex,nofollow';
        }

        $page = $version->page ?? $version->page()->first();
        $page?->loadMissing('categories', 'tags');

        return ['page_id' => $page?->public_id, 'version_id' => $version->id,
            'version' => $version->version, 'locale' => $version->locale, 'title' => $version->title, 'slug' => $version->slug,
            'excerpt' => $version->excerpt, 'blocks' => $version->blocks, 'seo' => $seo,
            'categories' => $page?->categories->map->only(['public_id', 'name', 'slug'])->values() ?? [],
            'tags' => $page?->tags->map->only(['public_id', 'name', 'slug'])->values() ?? [],
            'published' => $published, 'preview' => $preview, 'updated_at' => $version->created_at?->toIso8601String()];
    }

    private function syncTaxonomies(Page $page, StorePageRequest $request): void
    {
        if ($request->has('category_ids')) {
            $page->categories()->sync(CmsCategory::query()->whereIn('public_id', $request->input('category_ids', []))->pluck('id'));
        }
        if ($request->has('tag_ids')) {
            $page->tags()->sync(CmsTag::query()->whereIn('public_id', $request->input('tag_ids', []))->pluck('id'));
        }
    }

    private function syncMediaUsages(PageVersion $version): void
    {
        $references = [];
        $walk = function (mixed $value, string $path = 'blocks') use (&$walk, &$references): void {
            if (! is_array($value)) {
                return;
            }
            foreach ($value as $key => $child) {
                $next = $path.'.'.$key;
                if (in_array($key, ['media_id', 'media_asset_id'], true) && is_string($child)) {
                    $references[$child][] = $next;
                } else {
                    $walk($child, $next);
                }
            }
        };
        $walk($version->blocks);
        DB::table('media_usages')->where('resource_type', 'page_version')->where('resource_id', (string) $version->id)->delete();
        $assets = MediaAsset::query()->whereIn('public_id', array_keys($references))->get()->keyBy('public_id');
        foreach ($references as $publicId => $fields) {
            $asset = $assets->get($publicId);
            foreach ($fields as $field) {
                if ($asset) {
                    DB::table('media_usages')->insertOrIgnore(['media_asset_id' => $asset->id, 'resource_type' => 'page_version', 'resource_id' => (string) $version->id, 'field' => $field, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }
    }

    private function audit(Request $request, string $action, Page $page, ?array $before, array $after): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'organization_id' => $request->attributes->get('organization')->id,
            'action' => $action, 'resource_type' => 'page', 'resource_id' => $page->public_id, 'before' => $before ? json_encode($before) : null,
            'after' => json_encode($after), 'request_id' => $request->header('X-Request-ID'), 'ip_address' => $request->ip(), 'created_at' => now()]);
    }
}
