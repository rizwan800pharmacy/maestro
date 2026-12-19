<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{Schema::table('maestro_customer_accounts',fn(Blueprint $t)=>$t->string('preferred_locale',2)->default('en'));}
 public function down():void{Schema::table('maestro_customer_accounts',fn(Blueprint $t)=>$t->dropColumn('preferred_locale'));}
};
