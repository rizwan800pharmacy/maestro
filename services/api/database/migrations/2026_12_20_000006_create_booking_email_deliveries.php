<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('car_rentals',function(Blueprint $t){$t->string('notification_email',180)->nullable();$t->string('notification_name',120)->nullable();$t->string('notification_locale',2)->default('en');});
  Schema::create('maestro_booking_email_deliveries',function(Blueprint $t){$t->id();$t->ulid('public_id')->unique();$t->foreignId('car_rental_id')->constrained('car_rentals')->cascadeOnDelete();$t->string('event',40);$t->string('recipient',180);$t->string('status',24)->default('queued');$t->timestamp('sent_at')->nullable();$t->timestamps();$t->unique(['car_rental_id','event']);});
 }
 public function down():void {Schema::dropIfExists('maestro_booking_email_deliveries');Schema::table('car_rentals',function(Blueprint $t){$t->dropColumn(['notification_email','notification_name','notification_locale']);});}
};
