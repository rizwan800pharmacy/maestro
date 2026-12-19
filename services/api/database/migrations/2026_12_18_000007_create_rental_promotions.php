<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('rental_promotions',function(Blueprint $t){$t->id();$t->string('public_id',26)->unique();$t->string('name',120);$t->string('scope',20);$t->string('scope_value',180)->nullable();$t->date('start_date');$t->date('end_date');$t->unsignedSmallInteger('minimum_days')->default(1);$t->decimal('percentage',5,2);$t->unsignedSmallInteger('priority')->default(0);$t->boolean('active')->default(false);$t->timestamps();$t->index(['active','start_date','end_date']);});}
 public function down():void {Schema::dropIfExists('rental_promotions');}
};
