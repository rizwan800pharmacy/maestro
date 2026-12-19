<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{Schema::create('maestro_notification_providers',function(Blueprint $t){$t->id();$t->string('channel',16)->unique();$t->string('driver',24);$t->json('settings');$t->text('secret')->nullable();$t->timestamps();});}
 public function down():void{Schema::dropIfExists('maestro_notification_providers');}
};
