<?php
namespace Tests\Feature;

use App\Models\PlatformSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicWhatsAppTest extends TestCase
{
    use RefreshDatabase;
    public function test_public_endpoint_returns_only_the_configured_phone(): void
    {
        PlatformSetting::updateOrCreate(['group'=>'integrations','key'=>'channels'],['value'=>['whatsapp_business_phone'=>'+1 (555) 174-0914','other_setting'=>'private']]);
        $this->getJson('/api/v1/public/whatsapp')->assertOk()->assertExactJson(['data'=>['phone'=>'15551740914']]);
    }
}
