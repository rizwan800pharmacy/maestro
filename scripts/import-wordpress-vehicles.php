<?php
// Run inside the local Maestro API container only. Existing references are never overwritten.
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!app()->environment('local'))throw new RuntimeException('This catalogue import is restricted to the local environment.');
$path=$argv[1]??'';$data=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);$counts=['created'=>0,'skipped'=>0];
Illuminate\Support\Facades\DB::transaction(function()use($data,&$counts){foreach($data['vehicles'] as $v){
 $reference='WP-CATALOG-'.$v['wordpress_id'];if(App\Models\RentalVehicle::where('reference',$reference)->exists()){$counts['skipped']++;continue;}
 $category='Sedan';$categories=$v['categories']??[];if(in_array('Sports Cars',$categories,true))$category='Sports';elseif(in_array('SUV',$categories,true))$category='SUV';elseif(in_array('Luxury Cars',$categories,true))$category='Luxury';elseif(in_array('Economy Cars',$categories,true))$category='Economy';
 $images=array_column($v['images'],'maestro_url');$rates=$v['provisional_prices_aed'];if(!$images||!$rates)throw new RuntimeException('Missing vehicle image or provisional rates for '.$reference);
 $features=[];if(!empty($v['features_text']))$features=[mb_substr($v['features_text'],0,2500)];
 App\Models\RentalVehicle::create(['reference'=>$reference,'name'=>$v['name'],'brand'=>$v['brand'],'year'=>$v['year_from_title'],'category'=>$category,'branch'=>null,'plate'=>null,'color'=>$v['exterior_color']?:'Not specified','seats'=>$v['seats'],'bags'=>null,'transmission'=>$v['transmission']?:'Not specified','fuel'=>$v['fuel']?:'Not specified','body_style'=>$v['body_style'],'doors'=>$v['doors'],'engine'=>$v['engine'],'interior_color'=>$v['interior_color'],'daily_rate'=>$rates['daily'],'weekly_rate'=>$rates['weekly'],'monthly_rate'=>$rates['monthly'],'deposit'=>null,'daily_km'=>null,'status'=>'catalog','image_url'=>array_shift($images),'image_gallery'=>$images,'description'=>$v['description'],'features'=>$features,'catalogue_metadata'=>['source'=>'wordpress','wordpress_id'=>$v['wordpress_id'],'categories'=>$categories,'seo'=>$v['seo'],'price_status'=>'provisional','review_required'=>$v['maestro_fields_requiring_confirmation']]]);$counts['created']++;
}});echo json_encode($counts,JSON_THROW_ON_ERROR).PHP_EOL;
