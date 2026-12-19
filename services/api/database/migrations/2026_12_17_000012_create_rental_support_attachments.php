<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('rental_support_attachments',function(Blueprint $table){
  $table->id();$table->string('public_id',26)->unique();$table->foreignId('rental_support_request_id')->constrained('rental_support_requests')->restrictOnDelete();
  $table->string('label',120);$table->string('path');$table->string('mime',100);$table->unsignedInteger('size');
  $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();$table->timestamps();
 });}
 public function down():void {Schema::dropIfExists('rental_support_attachments');}
};
