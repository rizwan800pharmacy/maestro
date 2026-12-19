<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('maestro_account_documents',function(Blueprint $t){$t->id();$t->string('public_id',26)->unique();$t->foreignId('maestro_customer_account_id')->constrained('maestro_customer_accounts')->cascadeOnDelete();$t->string('type',24);$t->string('path');$t->string('mime',100);$t->unsignedInteger('size');$t->timestamps();$t->unique(['maestro_customer_account_id','type']);});}
 public function down():void {Schema::dropIfExists('maestro_account_documents');}
};
