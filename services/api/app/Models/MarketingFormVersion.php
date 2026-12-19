<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingFormVersion extends Model
{
    protected $fillable = ['marketing_form_id', 'version', 'fields', 'consent_text', 'success_message', 'created_by'];

    protected $casts = ['fields' => 'array'];

    public function form(): BelongsTo
    {
        return $this->belongsTo(MarketingForm::class, 'marketing_form_id');
    }
}
