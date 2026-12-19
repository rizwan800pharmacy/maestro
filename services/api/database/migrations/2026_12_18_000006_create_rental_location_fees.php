<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{Schema::create('rental_location_fees',function(Blueprint $t){$t->id();$t->string('public_id',26)->unique();$t->foreignId('origin_id')->constrained('rental_locations')->restrictOnDelete();$t->foreignId('destination_id')->constrained('rental_locations')->restrictOnDelete();$t->decimal('amount',10,2);$t->unsignedSmallInteger('waive_minimum_days')->nullable();$t->boolean('active')->default(true);$t->timestamps();$t->unique(['origin_id','destination_id']);});}
 public function down():void{Schema::dropIfExists('rental_location_fees');}
};
