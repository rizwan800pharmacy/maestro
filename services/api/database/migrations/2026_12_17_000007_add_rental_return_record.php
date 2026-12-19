<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void { Schema::table('car_rentals',function(Blueprint $table){
  $table->foreignId('actual_return_branch_id')->nullable()->constrained('rental_locations')->restrictOnDelete();
  $table->timestampTz('returned_at')->nullable();
  $table->unsignedInteger('return_odometer')->nullable();
  $table->text('return_notes')->nullable();
  $table->boolean('location_review_required')->default(false);
 }); }
 public function down():void { Schema::table('car_rentals',function(Blueprint $table){
  $table->dropConstrainedForeignId('actual_return_branch_id');$table->dropColumn(['returned_at','return_odometer','return_notes','location_review_required']);
 }); }
};
