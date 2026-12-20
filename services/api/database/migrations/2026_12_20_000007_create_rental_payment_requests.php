<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('rental_payment_requests',function(Blueprint $t){$t->id();$t->ulid('public_id')->unique();$t->foreignId('car_rental_id')->constrained('car_rentals')->restrictOnDelete();$t->string('purpose',20);$t->string('method',24);$t->decimal('amount',10,2);$t->string('currency',3)->default('AED');$t->string('status',20)->default('pending');$t->text('instructions')->nullable();$t->text('note')->nullable();$t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();$t->timestamp('recorded_at')->nullable();$t->timestamps();$t->index(['car_rental_id','created_at']);});}
 public function down():void {Schema::dropIfExists('rental_payment_requests');}
};
