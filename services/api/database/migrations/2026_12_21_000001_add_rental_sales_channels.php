<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('rental_promotions',fn(Blueprint $t)=>$t->json('sales_channels')->nullable());
  Schema::table('rental_coupons',fn(Blueprint $t)=>$t->json('sales_channels')->nullable());
  Schema::table('car_rentals',fn(Blueprint $t)=>$t->string('sales_channel',24)->nullable()->index());
  Schema::create('maestro_customer_auth_events',function(Blueprint $t){$t->id();$t->foreignId('maestro_customer_account_id')->constrained('maestro_customer_accounts')->cascadeOnDelete();$t->string('event',16);$t->string('sales_channel',24);$t->string('verification_method',16);$t->timestamp('created_at');$t->index(['sales_channel','created_at']);});
 }
 public function down():void {Schema::dropIfExists('maestro_customer_auth_events');Schema::table('car_rentals',function(Blueprint $t){$t->dropIndex(['sales_channel']);$t->dropColumn('sales_channel');});Schema::table('rental_coupons',fn(Blueprint $t)=>$t->dropColumn('sales_channels'));Schema::table('rental_promotions',fn(Blueprint $t)=>$t->dropColumn('sales_channels'));}
};
