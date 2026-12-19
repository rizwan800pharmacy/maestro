<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('maestro_customer_accounts',function(Blueprint $t){$t->string('profile_email',180)->nullable();$t->date('date_of_birth')->nullable();});}
 public function down():void {Schema::table('maestro_customer_accounts',function(Blueprint $t){$t->dropColumn(['profile_email','date_of_birth']);});}
};
