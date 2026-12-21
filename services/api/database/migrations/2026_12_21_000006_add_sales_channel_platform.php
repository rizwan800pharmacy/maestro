<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {foreach(['car_rentals','maestro_customer_auth_events'] as $table)if(!Schema::hasColumn($table,'app_platform'))Schema::table($table,fn(Blueprint $t)=>$t->string('app_platform',16)->nullable());}
 public function down():void {foreach(['car_rentals','maestro_customer_auth_events'] as $table)Schema::table($table,fn(Blueprint $t)=>$t->dropColumn('app_platform'));}
};
