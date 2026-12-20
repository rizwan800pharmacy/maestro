<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('maestro_account_notifications',function(Blueprint $t){$t->id();$t->ulid('public_id')->unique();$t->foreignId('maestro_customer_account_id')->constrained('maestro_customer_accounts')->cascadeOnDelete();$t->string('type',40);$t->string('reference',60);$t->string('status',30);$t->timestamp('read_at')->nullable();$t->timestamps();$t->index(['maestro_customer_account_id','read_at']);});}
 public function down():void {Schema::dropIfExists('maestro_account_notifications');}
};
