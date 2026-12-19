<?php

namespace App\Models;

class WaTemplate extends TenantModel
{
    protected $table = 'wa_templates';

    protected $fillable = [
        'tenant_id',
        'name',           // e.g. hello_world
        'language',       // e.g. en_US
        'category',       // optional: MARKETING/UTILITY/AUTHENTICATION
        'status',         // e.g. APPROVED
        'components',     // JSON from Meta (optional)
        'placeholders',   // optional int: how many body placeholders
        'template',
        'button_params',
        // New fields for enhanced template structure
        'meta_id',        // Meta template ID
        'parameter_format', // named/positional
        'header_type',    // TEXT/IMAGE/DOCUMENT/VIDEO
        'header_text',    // Header content
        'body_text',      // Body content
        'footer_text',    // Footer content
        'buttons',        // Enhanced buttons array
    	'core_json',
    	'input_map',
    ];

    protected $casts = [
        'components' => 'array',
        'placeholders' => 'integer',
        'button_params' => 'array',
        'buttons' => 'array',
    	'core_json' => 'array',
    	'input_map' => 'array',
    ];
}
