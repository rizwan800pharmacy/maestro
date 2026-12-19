<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
 public function up(): void {
  Schema::create('rental_locations',function(Blueprint $table){
   $table->id(); $table->string('public_id',26)->unique(); $table->string('name',80)->unique();
   $table->string('name_ar',120)->nullable(); $table->boolean('active')->default(true); $table->timestamps();
  });
  // Preserve current vehicle branch labels, including any branches added outside the demo.
  $names=DB::table('rental_vehicles')->distinct()->pluck('branch')->filter()->merge(['Dubai','Abu Dhabi'])->unique();
  foreach($names as $name) DB::table('rental_locations')->insert(['public_id'=>(string)Str::ulid(),'name'=>$name,'name_ar'=>match($name){'Dubai'=>'دبي','Abu Dhabi'=>'أبوظبي',default=>null},'active'=>true,'created_at'=>now(),'updated_at'=>now()]);
 }
 public function down(): void { Schema::dropIfExists('rental_locations'); }
};
