<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\{Organization,User,RentalVehicle,RentalCustomer,CarRental};
class MaestroDemoSeeder extends Seeder {
 public function run():void {
  $org=Organization::firstOrCreate(['name'=>'Maestro Rent a Car','type'=>'platform'],['status'=>'active']);
  $user=User::firstOrCreate(['email'=>'demo@maestro.local'],['name'=>'Maestro Demo Manager','password'=>Hash::make(env('DEMO_ADMIN_PASSWORD', \Illuminate\Support\Str::random(40))),'email_verified_at'=>now()]);
  $org->memberships()->firstOrCreate(['user_id'=>$user->id],['role_key'=>'platform_admin','status'=>'active']);
  $fleet=[
   ['MRC-001','Suzuki Swift','Suzuki',2025,'Economy','Dubai','White',5,2,89,560,1799,1000,'suzuki.jpg'],
   ['MRC-002','MG 3','MG',2024,'Economy','Dubai','Yellow',5,2,99,620,1999,1000,'mg.jpg'],
   ['MRC-003','JAC J7 Sportback','JAC',2023,'Sedan','Abu Dhabi','Grey',5,3,129,810,2499,1000,'jac.jpg'],
   ['MRC-004','Lamborghini Huracan Spyder','Lamborghini',2024,'Sports','Dubai','Green',2,1,2499,15999,59999,5000,'lamborghini.jpg'],
   ['MRC-005','Nissan Patrol Platinum V6','Nissan',2025,'SUV','Dubai','White',7,4,449,2899,8999,2000,'patrol.jpg'],
   ['MRC-006','BMW 320i','BMW',2025,'Luxury','Dubai','Black',5,3,349,2199,6999,2000,'bmw.jpg'],
   ['MRC-007','Suzuki Swift • Abu Dhabi','Suzuki',2025,'Economy','Abu Dhabi','White',5,2,89,560,1799,1000,'suzuki.jpg'],
   ['MRC-008','Nissan Patrol • Abu Dhabi','Nissan',2025,'SUV','Abu Dhabi','White',7,4,449,2899,8999,2000,'patrol.jpg'],
   ['MRC-009','BMW 320i • Executive','BMW',2025,'Luxury','Abu Dhabi','Black',5,3,369,2299,7299,2000,'bmw.jpg'],
   ['MRC-010','MG 3 • City Edition','MG',2024,'Economy','Dubai','Yellow',5,2,99,620,1999,1000,'mg.jpg'],
  ];
  foreach($fleet as $i=>$v) RentalVehicle::firstOrCreate(['reference'=>$v[0]],['name'=>$v[1],'brand'=>$v[2],'year'=>$v[3],'category'=>$v[4],'branch'=>$v[5],'color'=>$v[6],'seats'=>$v[7],'bags'=>$v[8],'daily_rate'=>$v[9],'weekly_rate'=>$v[10],'monthly_rate'=>$v[11],'deposit'=>$v[12],'image_url'=>'/assets/maestro/'.$v[13],'plate'=>'DEMO-'.(10001+$i),'odometer'=>12000+$i*2340,'daily_km'=>250,'status'=>$i===9?'maintenance':'available','description'=>'Explore the UAE in comfort. Available for daily, weekly and monthly rental. Sample demo rates; final terms require confirmation.','features'=>['Automatic transmission','Bluetooth','Air conditioning','Rear parking sensors','Basic insurance included']]);
  $people=[['Sofia Martinez','971500000101','Spain','tourist'],['Ahmed Al Mansouri','971500000102','UAE','resident'],['Emma Wilson','971500000103','UK','tourist'],['Daniel Chen','971500000104','Singapore','corporate'],['Layla Hassan','971500000105','UAE','resident'],['Omar Farouk','971500000106','Egypt','corporate'],['Isabella Rossi','971500000107','Italy','tourist'],['James Taylor','971500000108','UK','resident']];
  foreach($people as $i=>$person) RentalCustomer::firstOrCreate(['phone'=>$person[1]],['name'=>$person[0].' (Demo)','email'=>'customer'.($i+1).'@example.test','nationality'=>$person[2],'type'=>$person[3],'license_number'=>'DEMO-DL-'.($i+100),'license_expires_at'=>now()->addYears(2)->toDateString(),'verification_status'=>'verified']);
  $rows=[['MRC-DEMO-001','MRC-006',0,-2,5,'active','whatsapp'],['MRC-DEMO-002','MRC-005',1,-4,3,'active','website'],['MRC-DEMO-003','MRC-004',2,2,5,'confirmed','whatsapp'],['MRC-DEMO-004','MRC-003',3,4,11,'confirmed','agent'],['MRC-DEMO-005','MRC-001',4,1,4,'requested','website'],['MRC-DEMO-006','MRC-008',5,-10,-3,'completed','whatsapp'],['MRC-DEMO-007','MRC-009',6,8,15,'requested','instagram'],['MRC-DEMO-008','MRC-007',7,-7,-2,'completed','agent'],['MRC-DEMO-009','MRC-002',2,3,6,'cancelled','website']];
  foreach($rows as $row){$v=RentalVehicle::where('reference',$row[1])->first();$days=$row[4]-$row[3];$sub=$days*(float)$v->daily_rate;$tax=round($sub*.05,2);CarRental::firstOrCreate(['reference'=>$row[0]],['rental_vehicle_id'=>$v->id,'rental_customer_id'=>RentalCustomer::where('phone',$people[$row[2]][1])->value('id'),'pickup_date'=>now()->addDays($row[3])->toDateString(),'return_date'=>now()->addDays($row[4])->toDateString(),'pickup_location'=>$v->branch.' branch','return_location'=>$v->branch.' branch','status'=>$row[5],'source'=>$row[6],'rate_period'=>'daily','rate'=>$v->daily_rate,'subtotal'=>$sub,'tax_amount'=>$tax,'total_amount'=>$sub+$tax,'deposit'=>$v->deposit,'payment_status'=>in_array($row[5],['active','completed'])?'demo_paid':'unpaid','notes'=>'Fictional demonstration record. No real payment or customer documents.']);}
 }
}
