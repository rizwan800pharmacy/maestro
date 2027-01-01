<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('maestro_guest_push_devices',function(Blueprint $table){$table->id();$table->string('token_hash',64)->unique();$table->text('push_token');$table->string('platform',16);$table->string('locale',2)->default('en');$table->timestamp('last_seen_at');$table->timestamps();});}
 public function down():void {Schema::dropIfExists('maestro_guest_push_devices');}
};
