<?php

namespace App\Services\Social;

use App\Models\SocialPost;
use Illuminate\Support\Facades\DB;
use Throwable;

class ScheduledSocialPublisher
{
    public function __construct(private MetaGraphPublisher $publisher) {}

    public function dispatch(int $limit = 100): array
    {
        $posts = SocialPost::where('status', 'scheduled')->whereNotNull('scheduled_at')->where('scheduled_at', '<=', now())->orderBy('scheduled_at')->limit(max(1, $limit))->get();
        $published = 0;
        $failed = 0;
        foreach ($posts as $post) {
            // Atomic claim prevents two scheduler processes publishing the same post.
            if (! SocialPost::whereKey($post->id)->where('status', 'scheduled')->update(['status' => 'publishing'])) continue;
            $error = null;
            foreach ($post->variants()->with('account')->get() as $variant) {
                if ($variant->status === 'published' && $variant->provider_post_id) continue;
                $attempt = (int) DB::table('social_publish_attempts')->where('social_post_variant_id', $variant->id)->max('attempt') + 1;
                try {
                    $result = $this->publisher->publish($variant);
                    if (empty($result['id'])) throw new \RuntimeException('Provider did not return a post ID.');
                    DB::transaction(function () use ($variant, $attempt, $result): void {
                        DB::table('social_publish_attempts')->insert(['social_post_variant_id' => $variant->id, 'attempt' => $attempt, 'status' => 'published', 'provider_request_id' => $result['id'], 'response' => json_encode($result), 'attempted_at' => now()]);
                        $variant->update(['status' => 'published', 'provider_post_id' => $result['id'], 'metrics' => $result]);
                    });
                } catch (Throwable $exception) {
                    DB::table('social_publish_attempts')->insert(['social_post_variant_id' => $variant->id, 'attempt' => $attempt, 'status' => 'failed', 'error' => $exception->getMessage(), 'attempted_at' => now()]);
                    $variant->update(['status' => 'failed']);
                    $error = $exception;
                    break;
                }
            }
            if ($error) {
                // Avoid automatic retries after an uncertain provider response; an operator can review the attempt.
                $post->update(['status' => 'failed']);
                $failed++;
            } else {
                $post->update(['status' => 'published', 'published_at' => now()]);
                $published++;
            }
        }
        return compact('published', 'failed');
    }
}
