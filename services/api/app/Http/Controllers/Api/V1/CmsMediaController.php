<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CmsMediaController extends Controller
{
    public function publicImage(string $id)
    {
        $asset = MediaAsset::where('public_id', $id)->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'video/mp4'])->firstOrFail();
        if ($asset->mime_type === 'video/mp4') abort_unless($asset->disk === 'public', 404);
        abort_unless(Storage::disk($asset->disk)->exists($asset->path), 404);
        if ($asset->mime_type === 'video/mp4' && config('filesystems.disks.'.$asset->disk.'.driver') === 'local') {
            return response()->file(Storage::disk($asset->disk)->path($asset->path), ['Content-Type'=>'video/mp4', 'Cache-Control'=>'public, max-age=86400']);
        }
        return Storage::disk($asset->disk)->response($asset->path, null, ['Content-Type' => $asset->mime_type, 'Cache-Control' => 'public, max-age=86400']);
    }

    public function index(): JsonResponse
    {
        return response()->json(MediaAsset::query()->withCount('usages')->latest()->paginate(30)->through(fn (MediaAsset $asset) => $this->data($asset)));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:20480', 'mimetypes:image/jpeg,image/png,image/webp,image/avif,video/mp4,application/pdf'],
            'alt_text' => ['nullable', 'string', 'max:300', 'required_if:file_type,image'],
            'copyright_holder' => ['nullable', 'string', 'max:180'],
            'source_url' => ['nullable', 'url', 'max:2048'],
        ]);
        $file = $request->file('file');
        if (str_starts_with((string) $file->getMimeType(), 'image/') && blank($validated['alt_text'] ?? null)) {
            throw ValidationException::withMessages(['alt_text' => ['Alternative text is required for images.']]);
        }
        $mimeType = (string) $file->getMimeType();
        $size = $file->getSize();
        $sha256 = hash_file('sha256', $file->getRealPath());
        [$width, $height] = str_starts_with($mimeType, 'image/') ? (@getimagesize($file->getRealPath()) ?: [null, null]) : [null, null];
        // The API's public disk is backed by its persistent storage volume.
        // Image delivery goes through the public media endpoint below.
        $disk = (str_starts_with($mimeType, 'image/') || $mimeType === 'video/mp4') ? 'public' : config('filesystems.default');
        $directory = 'cms/'.now()->format('Y/m');
        $filename = Str::ulid().'.'.$file->guessExtension();
        $path = $directory.'/'.$filename;
        $stored = Storage::disk($disk)->put($path, $file->getContent(), ['visibility' => 'public']);
        abort_unless($stored, 500, 'Media storage failed.');

        $asset = MediaAsset::create([
            'disk' => $disk, 'path' => $path, 'original_name' => $file->getClientOriginalName(),
            'mime_type' => $mimeType, 'size_bytes' => $size, 'sha256' => $sha256,
            'width' => $width, 'height' => $height, 'alt_text' => $validated['alt_text'] ?? null,
            'copyright_holder' => $validated['copyright_holder'] ?? null, 'source_url' => $validated['source_url'] ?? null,
            'uploaded_by' => $request->user()->id,
        ]);
        DB::table('audit_logs')->insert([
            'actor_id' => $request->user()->id, 'organization_id' => $request->attributes->get('organization')->id,
            'action' => 'cms.media.uploaded', 'resource_type' => 'media_asset', 'resource_id' => $asset->public_id,
            'after' => json_encode(['mime_type' => $asset->mime_type, 'size_bytes' => $asset->size_bytes]),
            'request_id' => $request->header('X-Request-ID'), 'ip_address' => $request->ip(), 'created_at' => now(),
        ]);

        return response()->json(['data' => $this->data($asset)], 201);
    }

    private function data(MediaAsset $asset): array
    {
        return ['id' => $asset->public_id, 'url' => (str_starts_with($asset->mime_type, 'image/') || $asset->mime_type === 'video/mp4') ? $asset->imageDeliveryUrl() : $asset->publicUrl(), 'original_name' => $asset->original_name,
            'mime_type' => $asset->mime_type, 'size_bytes' => $asset->size_bytes, 'sha256' => $asset->sha256,
            'width' => $asset->width, 'height' => $asset->height, 'alt_text' => $asset->alt_text,
            'copyright_holder' => $asset->copyright_holder, 'source_url' => $asset->source_url,
            'usage_count' => $asset->usages_count ?? $asset->usages()->count(),
            'created_at' => $asset->created_at?->toIso8601String()];
    }
}
