<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('rental_customers',function(Blueprint $t){$t->boolean('testing')->default(false)->index();$t->foreignId('testing_account_id')->nullable()->constrained('maestro_customer_accounts')->nullOnDelete();});}
 public function down():void {Schema::table('rental_customers',function(Blueprint $t){$t->dropConstrainedForeignId('testing_account_id');$t->dropIndex(['testing']);$t->dropColumn('testing');});}
};
