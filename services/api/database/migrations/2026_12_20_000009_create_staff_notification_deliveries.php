<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('maestro_staff_notification_deliveries',function(Blueprint $t){$t->id();$t->ulid('public_id')->unique();$t->string('event',32);$t->string('reference',60);$t->string('channel',16);$t->string('recipient',180);$t->string('status',20)->default('queued');$t->timestamp('sent_at')->nullable();$t->timestamps();$t->unique(['event','reference','channel','recipient'],'staff_delivery_unique');});}
 public function down():void {Schema::dropIfExists('maestro_staff_notification_deliveries');}
};
