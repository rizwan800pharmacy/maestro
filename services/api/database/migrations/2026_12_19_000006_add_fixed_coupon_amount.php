<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{Schema::table('rental_coupons',function(Blueprint $t){$t->string('discount_type',16)->default('percentage');$t->decimal('fixed_amount',10,2)->nullable();});}
 public function down():void{Schema::table('rental_coupons',function(Blueprint $t){$t->dropColumn(['discount_type','fixed_amount']);});}
};
