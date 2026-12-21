<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {foreach(['rental_coupons','rental_promotions'] as $table)Schema::table($table,fn(Blueprint $t)=>$t->unsignedSmallInteger('new_customer_days')->nullable());}
 public function down():void {foreach(['rental_coupons','rental_promotions'] as $table)Schema::table($table,fn(Blueprint $t)=>$t->dropColumn('new_customer_days'));}
};
