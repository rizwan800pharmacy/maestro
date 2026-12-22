<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void { Schema::table('rental_vehicles',fn(Blueprint $table)=>$table->string('listing_image_url',1000)->nullable()); }
 public function down():void { Schema::table('rental_vehicles',fn(Blueprint $table)=>$table->dropColumn('listing_image_url')); }
};
