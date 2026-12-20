<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('rental_payment_messages',function(Blueprint $t){$t->id();$t->ulid('public_id')->unique();$t->foreignId('rental_payment_request_id')->constrained('rental_payment_requests')->restrictOnDelete();$t->string('channel',20);$t->string('recipient',180);$t->string('locale',2);$t->string('status',20)->default('queued');$t->text('body');$t->foreignId('requested_by')->constrained('users')->restrictOnDelete();$t->timestamp('sent_at')->nullable();$t->timestamps();$t->index(['rental_payment_request_id','id']);});}
 public function down():void {Schema::dropIfExists('rental_payment_messages');}
};
