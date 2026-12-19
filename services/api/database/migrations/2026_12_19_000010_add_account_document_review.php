<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{Schema::table('maestro_account_documents',function(Blueprint $t){$t->string('review_status',16)->default('pending');$t->text('review_note')->nullable();$t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();$t->timestamp('reviewed_at')->nullable();});}
 public function down():void{Schema::table('maestro_account_documents',function(Blueprint $t){$t->dropConstrainedForeignId('reviewed_by');$t->dropColumn(['review_status','review_note','reviewed_at']);});}
};
