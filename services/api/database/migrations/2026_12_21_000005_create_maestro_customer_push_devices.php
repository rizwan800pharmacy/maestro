<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('maestro_customer_push_devices',function(Blueprint $t){$t->id();$t->foreignId('maestro_customer_account_id')->constrained('maestro_customer_accounts')->cascadeOnDelete();$t->string('installation_id',191);$t->string('platform',16);$t->text('push_token');$t->string('locale',2)->default('en');$t->timestamp('last_seen_at');$t->timestamps();$t->unique(['maestro_customer_account_id','installation_id'],'maestro_customer_device_unique');});}
 public function down():void {Schema::dropIfExists('maestro_customer_push_devices');}
};
