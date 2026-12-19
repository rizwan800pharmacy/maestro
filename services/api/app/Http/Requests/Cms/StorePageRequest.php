<?php

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['sometimes', Rule::in(['page', 'post', 'landing_page'])],
            'locale' => ['required', Rule::in(['en', 'ar'])],
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'blocks' => ['required', 'array', 'max:60'],
            'blocks.*.type' => ['required', Rule::in(['hero', 'rich_text', 'image_text', 'cards', 'statistics', 'faq', 'cta', 'video', 'logo_rail', 'warehouse_search', 'form', 'related_posts'])],
            'blocks.*.data' => ['required', 'array'],
            'seo' => ['sometimes', 'array'],
            'seo.title' => ['nullable', 'string', 'max:70'],
            'seo.description' => ['nullable', 'string', 'max:170'],
            'seo.robots' => ['nullable', Rule::in(['index,follow', 'noindex,nofollow'])],
            'seo.canonical_url' => ['nullable', 'url', 'max:2048'],
            'category_ids' => ['sometimes', 'array', 'max:5'],
            'category_ids.*' => ['string', 'exists:cms_categories,public_id'],
            'tag_ids' => ['sometimes', 'array', 'max:20'],
            'tag_ids.*' => ['string', 'exists:cms_tags,public_id'],
        ];
    }
}
