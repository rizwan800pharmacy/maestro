<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('rental_document_requests',function(Blueprint $t){$t->id();$t->unsignedBigInteger('tenant_id')->index();$t->unsignedBigInteger('conversation_id')->index();$t->text('requested_documents');$t->timestamp('expires_at');$t->timestamps();});}
 public function down():void {Schema::dropIfExists('rental_document_requests');}
};
