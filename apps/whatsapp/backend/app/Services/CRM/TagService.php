<?php

namespace App\Services\CRM;

use App\Models\Conversation;
use App\Models\ConversationTag;
use App\Models\CrmTag;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TagService
{
    public function listEnabledTags(): array
    {
        return CrmTag::query()
            ->where('enabled', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'color', 'sort_order', 'enabled'])
            ->toArray();
    }

    public function syncConversationTags(Conversation $conversation, array $tags): array
    {
        $names = $this->normalizeTagNames($tags);
        $tenantId = (int) $conversation->tenant_id;
        $now = now();

        return DB::transaction(function () use ($conversation, $names, $tenantId, $now) {
            $crmTagIds = [];

            foreach ($names as $name) {
                // Legacy catalog compatibility
                ConversationTag::query()->updateOrCreate(
                    ['name' => $name],
                    ['enabled' => true, 'sort_order' => 0]
                );

                // Unified CRM catalog
                $crmTag = CrmTag::query()->updateOrCreate(
                    ['name' => $name],
                    ['slug' => Str::slug($name) ?: Str::lower($name), 'enabled' => true, 'sort_order' => 0]
                );

                $crmTagIds[] = (int) $crmTag->id;
            }

            DB::table('crm_conversation_tags')
                ->where('tenant_id', $tenantId)
                ->where('conversation_id', $conversation->id)
                ->when(!empty($crmTagIds), fn ($q) => $q->whereNotIn('crm_tag_id', $crmTagIds))
                ->delete();

            foreach ($crmTagIds as $crmTagId) {
                DB::table('crm_conversation_tags')->updateOrInsert(
                    ['tenant_id' => $tenantId, 'conversation_id' => $conversation->id, 'crm_tag_id' => $crmTagId],
                    ['updated_at' => $now, 'created_at' => $now]
                );
            }

            $conversation->tags = $names;
            $conversation->save();

            return $names;
        });
    }

    private function normalizeTagNames(array $tags): array
    {
        $clean = [];
        foreach ($tags as $tag) {
            $name = trim((string) $tag);
            if ($name === '') {
                continue;
            }

            $key = mb_strtolower($name);
            if (!array_key_exists($key, $clean)) {
                $clean[$key] = $name;
            }
        }

        return array_values($clean);
    }
}
