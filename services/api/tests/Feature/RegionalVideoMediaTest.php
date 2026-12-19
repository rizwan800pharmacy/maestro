<?php
namespace Tests\Feature;

use App\Models\MediaAsset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegionalVideoMediaTest extends TestCase
{
    use RefreshDatabase;
    public function test_public_video_can_be_fetched_and_private_video_cannot(): void
    {
        Storage::fake('public'); Storage::fake('local');
        $u=User::factory()->create();
        $attributes=['original_name'=>'clip.mp4','mime_type'=>'video/mp4','size_bytes'=>4,'sha256'=>str_repeat('e',64),'uploaded_by'=>$u->id];
        Storage::disk('public')->put('cms/clip.mp4','demo');
        $public=MediaAsset::create([...$attributes,'disk'=>'public','path'=>'cms/clip.mp4']);
        $private=MediaAsset::create([...$attributes,'disk'=>'local','path'=>'private/clip.mp4']);
        $this->get("/api/v1/media/{$public->public_id}/file")->assertOk()->assertHeader('Content-Type','video/mp4');
        $this->get("/api/v1/media/{$public->public_id}/file", ['Range'=>'bytes=0-1'])->assertStatus(206)->assertHeader('Content-Range','bytes 0-1/4');
        $this->get("/api/v1/media/{$private->public_id}/file")->assertNotFound();
    }
}
