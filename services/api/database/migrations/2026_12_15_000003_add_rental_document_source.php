<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('rental_customer_documents',function(Blueprint $t){$t->string('source_reference',120)->nullable()->unique();}); }
 public function down(): void { Schema::table('rental_customer_documents',function(Blueprint $t){$t->dropColumn('source_reference');}); }
};
