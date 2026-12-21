<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('rental_vehicles',fn(Blueprint $t)=>$t->boolean('automatic_alternative_requests')->nullable());}
 public function down():void {Schema::table('rental_vehicles',fn(Blueprint $t)=>$t->dropColumn('automatic_alternative_requests'));}
};
