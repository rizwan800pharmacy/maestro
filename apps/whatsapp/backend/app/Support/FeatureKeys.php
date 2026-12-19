<?php

namespace App\Support;

class FeatureKeys
{
    public static function all(): array
    {
        return [
            'PANEL_INBOX',
            'PANEL_TEMPLATES',
            'PANEL_ASSIGNMENTS',
            'PANEL_TAGS',
            'CRM_CONTACTS',
            'CRM_NOTES',
            'CRM_OPT_INS',
            'CRM_LEADS',
            'CRM_PIPELINE',
            'CRM_ACTIVITIES',
            'CRM_TIMELINE',
            'CRM_SOURCES',
            'CRM_REPORTS',
            'EXPORTS',
            'INTEGRATION_WEBHOOKS',
            'AI_BOT_CHANNELS',
            'AI_AGENT_ASSIST',
            'AI_SUMMARY',
            'AI_KNOWLEDGE_BASE',
            'AI_ESCALATION_GUARDRAILS',
            'AI_AUTOREPLY',
            'PERSONAL_NUMBER_BRIDGE',
            'OMNI_VOICE_AIRCALL',
        ];
    }

    public static function options(): array
    {
        return array_combine(self::all(), self::all());
    }
}
