<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {foreach(['rental_coupons','rental_promotions'] as $table)Schema::table($table,fn(Blueprint $t)=>$t->json('app_platforms')->nullable());}
 public function down():void {foreach(['rental_coupons','rental_promotions'] as $table)Schema::table($table,fn(Blueprint $t)=>$t->dropColumn('app_platforms'));}
};
