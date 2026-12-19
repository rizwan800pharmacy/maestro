<?php

namespace App\Services\Social;

use App\Models\SocialPost;

/** A post reference carried in a customer-submitted WhatsApp message. */
class PostReference
{
    public function token(SocialPost $post): string
    {
        return $post->public_id.'.'.substr(hash_hmac('sha256', (string) $post->public_id, (string) config('app.key')), 0, 16);
    }

    public function resolve(string $token): ?SocialPost
    {
        if (! preg_match('/^([0-9A-HJKMNP-TV-Z]{26})\.([a-f0-9]{16})$/', $token, $matches)) return null;
        $post = SocialPost::where('public_id', $matches[1])->first();
        return $post && hash_equals($this->token($post), $token) ? $post : null;
    }
}
