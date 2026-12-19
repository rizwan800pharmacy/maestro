<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{Schema::table('rental_vehicles',function(Blueprint $table){$table->json('image_gallery')->nullable();$table->string('video_url',1000)->nullable();});}
 public function down():void{Schema::table('rental_vehicles',fn(Blueprint $table)=>$table->dropColumn(['image_gallery','video_url']));}
};
