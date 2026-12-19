<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('rental_customer_documents',function(Blueprint $t){ $t->id();$t->string('public_id',26)->unique();$t->foreignId('rental_customer_id')->constrained()->cascadeOnDelete();$t->string('name');$t->string('path');$t->string('mime',100);$t->unsignedInteger('size');$t->timestamps(); }); }
 public function down(): void { Schema::dropIfExists('rental_customer_documents'); }
};
