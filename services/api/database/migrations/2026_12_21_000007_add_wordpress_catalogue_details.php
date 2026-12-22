<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('rental_vehicles',function(Blueprint $t){
   $t->unsignedSmallInteger('year')->nullable()->change(); $t->string('branch')->nullable()->change(); $t->string('plate')->nullable()->change(); $t->unsignedTinyInteger('seats')->nullable()->change(); $t->unsignedTinyInteger('bags')->nullable()->change(); $t->decimal('deposit',10,2)->nullable()->change(); $t->unsignedInteger('daily_km')->nullable()->change();
   $t->string('body_style')->nullable(); $t->unsignedTinyInteger('doors')->nullable(); $t->string('engine')->nullable(); $t->string('interior_color')->nullable(); $t->json('catalogue_metadata')->nullable();
  });
 }
 public function down():void { Schema::table('rental_vehicles',function(Blueprint $t){$t->dropColumn(['body_style','doors','engine','interior_color','catalogue_metadata']);}); }
};
