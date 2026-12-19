<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('departments',function(Blueprint $t){$t->string('name_ar',120)->nullable();$t->json('date_overrides')->nullable();});
  Schema::create('maestro_support_settings',function(Blueprint $t){$t->id();$t->foreignId('tenant_id')->unique()->constrained('saas_tenants')->cascadeOnDelete();$t->boolean('enabled')->default(true);$t->text('language_prompt');$t->text('menu_en');$t->text('menu_ar');$t->text('closed_en');$t->text('closed_ar');$t->timestamps();});
 }
 public function down():void {Schema::dropIfExists('maestro_support_settings');Schema::table('departments',fn(Blueprint $t)=>$t->dropColumn(['name_ar','date_overrides']));}
};
