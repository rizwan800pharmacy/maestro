<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('maestro_customer_accounts',function(Blueprint $t){$t->id();$t->string('public_id',26)->unique();$t->string('name',120);$t->string('channel',16);$t->string('identifier',255);$t->boolean('testing')->default(false);$t->timestamps();$t->unique(['channel','identifier','testing']);});}
 public function down():void{Schema::dropIfExists('maestro_customer_accounts');}
};
