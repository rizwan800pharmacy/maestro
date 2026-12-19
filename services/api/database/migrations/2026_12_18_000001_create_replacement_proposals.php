<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('rental_replacement_proposals',function(Blueprint $t){
  $t->id();$t->string('public_id',26)->unique();$t->foreignId('rental_support_request_id')->constrained('rental_support_requests')->restrictOnDelete();
  $t->foreignId('car_rental_id')->constrained('car_rentals')->restrictOnDelete();$t->foreignId('rental_vehicle_id')->constrained('rental_vehicles')->restrictOnDelete();
  $t->date('start_date');$t->date('end_date');$t->string('status',20)->default('proposed');$t->text('notes')->nullable();
  $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();$t->timestamps();$t->index(['rental_support_request_id','status']);
 });}
 public function down():void {Schema::dropIfExists('rental_replacement_proposals');}
};
