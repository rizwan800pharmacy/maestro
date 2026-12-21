<?php
// Run from the Maestro API root. Safe to run again without changing existing rentals.
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$branch=getenv('GMC_SIERRA_BRANCH');
if(!in_array($branch,['Dubai','Abu Dhabi'],true)) throw new RuntimeException('Set GMC_SIERRA_BRANCH to Dubai or Abu Dhabi.');
$prefix='/assets/maestro/gmc-sierra-2025/';
$images=['01-front-three-quarter.jpg','02-front.jpg','03-side.jpg','04-rear-side.jpg','05-rear.jpg','06-front-city.jpg','07-front-cabin.jpg','08-dashboard.jpg','09-rear-seats.jpg','10-rear-cabin.jpg','11-console.jpg','12-engine-badge.jpg'];
$result=Illuminate\Support\Facades\DB::transaction(function()use($branch,$prefix,$images){
 $v=App\Models\RentalVehicle::where('reference','MRC-GMC-SIERRA-2025-48269')->first();
 if($v && ($v->brand!=='GMC'||(int)$v->year!==2025))throw new RuntimeException('Existing vehicle reference belongs to another car.');
 if(!$v){
  if(App\Models\RentalVehicle::where('plate','Dubai T 48269')->exists())throw new RuntimeException('A vehicle already uses this plate.');
  $v=App\Models\RentalVehicle::create(['reference'=>'MRC-GMC-SIERRA-2025-48269','name'=>'GMC Sierra 2025','brand'=>'GMC','year'=>2025,'category'=>'Pickup','branch'=>$branch,'plate'=>'Dubai T 48269','color'=>'Grey','seats'=>5,'bags'=>2,'transmission'=>'Automatic','fuel'=>'Petrol','daily_rate'=>369,'weekly_rate'=>2299,'monthly_rate'=>7299,'deposit'=>2000,'daily_km'=>250,'status'=>'available','image_url'=>$prefix.$images[0],'image_gallery'=>array_map(fn($x)=>$prefix.$x,array_slice($images,1)),'description'=>'GMC Sierra 2025. Rates and rental terms are subject to confirmation with the Maestro team.','features'=>['Automatic transmission','Air conditioning']]);
 }
 App\Models\PlatformSetting::updateOrCreate(['group'=>'website','key'=>'homepage_featured_vehicle'],['value'=>['enabled'=>true,'vehicle_id'=>$v->public_id]]);
 return $v;
});
echo json_encode(['id'=>$result->public_id,'name'=>$result->name,'branch'=>$result->branch,'gallery_count'=>count($result->image_gallery??[])+1],JSON_THROW_ON_ERROR).PHP_EOL;
