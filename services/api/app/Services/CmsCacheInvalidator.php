<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CmsCacheInvalidator
{
    public function publication(string $type, string $locale, string $slug): void
    {
        $url = config('services.cms_revalidation.url');
        $secret = config('services.cms_revalidation.secret');
        if (! $url || ! $secret) {
            return;
        }
        try {
            Http::withToken($secret)->timeout(5)->retry(2, 150)->post($url, compact('type', 'locale', 'slug'))->throw();
        } catch (\Throwable $exception) {
            Log::warning('CMS cache invalidation failed; timed revalidation remains active.', ['type' => $type, 'locale' => $locale, 'slug' => $slug, 'error' => $exception->getMessage()]);
        }
    }
}
