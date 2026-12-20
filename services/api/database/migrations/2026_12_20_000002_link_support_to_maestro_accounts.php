<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('rental_support_requests',function(Blueprint $table){$table->foreignId('maestro_customer_account_id')->nullable()->constrained('maestro_customer_accounts')->nullOnDelete();});}
 public function down():void {Schema::table('rental_support_requests',function(Blueprint $table){$table->dropConstrainedForeignId('maestro_customer_account_id');});}
};
