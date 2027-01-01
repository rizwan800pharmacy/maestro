<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('maestro_push_campaigns',function(Blueprint $t){$t->id();$t->ulid('public_id')->unique();$t->unsignedBigInteger('organization_id');$t->unsignedBigInteger('actor_id');$t->string('audience',20);$t->foreignId('maestro_customer_account_id')->nullable()->constrained('maestro_customer_accounts')->nullOnDelete();$t->string('title',150);$t->string('body',1000);$t->string('type',20);$t->string('target_id',100)->nullable();$t->string('status',20)->default('queued');$t->unsignedInteger('accepted')->default(0);$t->unsignedInteger('failed')->default(0);$t->unsignedInteger('devices')->default(0);$t->timestamp('finished_at')->nullable();$t->timestamps();});}
 public function down():void {Schema::dropIfExists('maestro_push_campaigns');}
};
