<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{Schema::create('rental_duration_discounts',function(Blueprint $t){$t->id();$t->string('public_id',26)->unique();$t->foreignId('rental_vehicle_id')->constrained('rental_vehicles')->restrictOnDelete();$t->unsignedSmallInteger('minimum_days');$t->decimal('percentage',5,2);$t->boolean('active')->default(true);$t->timestamps();$t->unique(['rental_vehicle_id','minimum_days']);});}
 public function down():void{Schema::dropIfExists('rental_duration_discounts');}
};
