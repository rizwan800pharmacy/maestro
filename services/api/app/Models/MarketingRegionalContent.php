<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingRegionalContent extends Model
{
    protected $table = 'marketing_campaign_regional_contents';
    protected $fillable = ['campaign_id','market_id','language','headline','description','caption','hashtags','call_to_action','landing_url','media_asset_id','scheduled_at','timezone','currency','target_cities','target_locales'];
    protected $casts = ['scheduled_at' => 'datetime','target_cities'=>'array','target_locales'=>'array'];
    public function market() { return $this->belongsTo(MarketingMarket::class, 'market_id'); }
    public function media() { return $this->belongsTo(MediaAsset::class, 'media_asset_id'); }
    public function socialPosts() { return $this->hasMany(SocialPost::class, 'regional_content_id'); }
    public function campaign() { return $this->belongsTo(MarketingCampaign::class, 'campaign_id'); }
}
