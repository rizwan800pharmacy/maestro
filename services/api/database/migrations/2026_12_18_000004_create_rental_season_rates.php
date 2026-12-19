<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void{
  Schema::create('rental_season_rates',function(Blueprint $t){$t->id();$t->string('public_id',26)->unique();$t->foreignId('rental_vehicle_id')->constrained('rental_vehicles')->restrictOnDelete();$t->string('name',100);$t->date('start_date');$t->date('end_date');$t->decimal('daily_rate',10,2);$t->boolean('active')->default(true);$t->timestamps();$t->index(['rental_vehicle_id','start_date','end_date']);});
  if(DB::getDriverName()==='pgsql')DB::statement("ALTER TABLE rental_season_rates ADD CONSTRAINT rental_season_valid_dates CHECK (start_date < end_date), ADD CONSTRAINT rental_season_no_overlap EXCLUDE USING gist (rental_vehicle_id WITH =, daterange(start_date,end_date,'[)') WITH &&) WHERE (active)");
  Schema::table('car_rentals',fn(Blueprint $t)=>$t->json('price_snapshot')->nullable());
 }
 public function down():void{Schema::table('car_rentals',fn(Blueprint $t)=>$t->dropColumn('price_snapshot'));Schema::dropIfExists('rental_season_rates');}
};
