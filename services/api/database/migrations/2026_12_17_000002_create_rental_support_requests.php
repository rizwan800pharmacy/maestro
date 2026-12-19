<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('rental_support_requests',function(Blueprint $t){$t->id();$t->string('public_id',26)->unique();$t->string('type',30);$t->string('status',30)->default('new');$t->string('rental_reference',60)->nullable();$t->string('name',120);$t->string('phone',32);$t->string('email')->nullable();$t->string('location',200)->nullable();$t->text('details');$t->string('police_reference',100)->nullable();$t->unsignedInteger('odometer')->nullable();$t->string('replacement_reason',200)->nullable();$t->json('notification_preferences')->nullable();$t->timestamp('consented_at');$t->timestamps();$t->index(['status','created_at']);});}
 public function down():void {Schema::dropIfExists('rental_support_requests');}
};
