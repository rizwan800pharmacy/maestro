<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('rental_support_requests',fn(Blueprint $table)=>$table->foreignId('car_rental_id')->nullable()->constrained('car_rentals')->restrictOnDelete());}
 public function down():void {Schema::table('rental_support_requests',fn(Blueprint $table)=>$table->dropConstrainedForeignId('car_rental_id'));}
};
