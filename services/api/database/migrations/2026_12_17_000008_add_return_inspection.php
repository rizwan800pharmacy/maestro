<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void { Schema::table('car_rentals',fn(Blueprint $table)=>$table->json('return_inspection')->nullable()); }
 public function down():void { Schema::table('car_rentals',fn(Blueprint $table)=>$table->dropColumn('return_inspection')); }
};
