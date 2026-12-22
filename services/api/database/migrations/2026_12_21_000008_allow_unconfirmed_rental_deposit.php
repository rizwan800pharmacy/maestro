<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void { Schema::table('car_rentals',fn(Blueprint $table)=>$table->decimal('deposit',10,2)->nullable()->change()); }
 public function down():void { if (\Illuminate\Support\Facades\DB::table('car_rentals')->whereNull('deposit')->exists()) throw new \RuntimeException('Cannot roll back while bookings have an unconfirmed deposit.'); Schema::table('car_rentals',fn(Blueprint $table)=>$table->decimal('deposit',10,2)->nullable(false)->change()); }
};
