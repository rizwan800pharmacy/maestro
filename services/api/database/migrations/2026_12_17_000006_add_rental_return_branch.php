<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up():void {
  Schema::table('car_rentals',function(Blueprint $table){
   // Older requests retain their original free-text return location.
   $table->foreignId('return_branch_id')->nullable()->constrained('rental_locations')->restrictOnDelete();
  });
 }
 public function down():void {
  Schema::table('car_rentals',function(Blueprint $table){$table->dropConstrainedForeignId('return_branch_id');});
 }
};
