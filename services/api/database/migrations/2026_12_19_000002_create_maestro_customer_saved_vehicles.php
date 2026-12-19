<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('maestro_customer_saved_vehicles',function(Blueprint $t){$t->id();$t->foreignId('maestro_customer_account_id')->constrained('maestro_customer_accounts')->cascadeOnDelete();$t->foreignId('rental_vehicle_id')->constrained('rental_vehicles')->cascadeOnDelete();$t->timestamps();$t->unique(['maestro_customer_account_id','rental_vehicle_id'],'maestro_saved_vehicle_unique');});}
 public function down():void{Schema::dropIfExists('maestro_customer_saved_vehicles');}
};
