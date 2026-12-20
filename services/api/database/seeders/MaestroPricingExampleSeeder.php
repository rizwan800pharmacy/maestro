<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\{RentalVehicle,RentalSeasonRate,RentalDurationDiscount,RentalLocation,RentalLocationFee,RentalPromotion};

class MaestroPricingExampleSeeder extends Seeder
{
    public function run(): void
    {
        // Local example prices, for review with Maestro before real bookings.
        foreach (RentalVehicle::whereIn('reference', ['MRC-001','MRC-002','MRC-005','MRC-006'])->get() as $vehicle) {
            foreach ([7 => 5, 30 => 12] as $days => $percentage) {
                RentalDurationDiscount::firstOrCreate(['rental_vehicle_id'=>$vehicle->id,'minimum_days'=>$days], ['percentage'=>$percentage,'active'=>true]);
            }
            $start = now()->addMonth()->startOfMonth()->toDateString();
            $end = now()->addMonth()->endOfMonth()->addDay()->toDateString();
            if (!RentalSeasonRate::where('rental_vehicle_id',$vehicle->id)->where('start_date','<',$end)->where('end_date','>',$start)->exists()) {
                RentalSeasonRate::create(['rental_vehicle_id'=>$vehicle->id,'name'=>'Example seasonal rate','start_date'=>$start,'end_date'=>$end,'daily_rate'=>round((float)$vehicle->daily_rate * 1.15, 2),'active'=>true]);
            }
        }
        $dubai=RentalLocation::where('name','Dubai')->first();
        $abuDhabi=RentalLocation::where('name','Abu Dhabi')->first();
        if ($dubai && $abuDhabi) {
            foreach ([[$dubai,$abuDhabi,250],[$abuDhabi,$dubai,200]] as [$origin,$destination,$amount]) {
                RentalLocationFee::firstOrCreate(['origin_id'=>$origin->id,'destination_id'=>$destination->id], ['amount'=>$amount,'waive_minimum_days'=>30,'active'=>true]);
            }
        }
        \App\Models\PlatformSetting::firstOrCreate(['group'=>'rental','key'=>'delivery_fees'], ['value'=>['Dubai'=>['hotel'=>['amount'=>100,'waive_minimum_days'=>30],'airport'=>['amount'=>150,'waive_minimum_days'=>30]],'Abu Dhabi'=>['hotel'=>['amount'=>120,'waive_minimum_days'=>30],'airport'=>['amount'=>160,'waive_minimum_days'=>30]]]]);
        RentalPromotion::firstOrCreate(['name'=>'Example economy offer'], ['scope'=>'category','scope_value'=>'Economy','start_date'=>now()->toDateString(),'end_date'=>now()->addMonths(3)->toDateString(),'minimum_days'=>3,'percentage'=>8,'priority'=>10,'active'=>true]);
    }
}
