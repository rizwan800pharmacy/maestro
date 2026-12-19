<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void { Schema::create('rental_maintenance_blocks',function(Blueprint $t){$t->id();$t->string('public_id',26)->unique();$t->foreignId('rental_vehicle_id')->constrained()->cascadeOnDelete();$t->date('start_date');$t->date('end_date');$t->string('reason',255);$t->timestamps();$t->index(['rental_vehicle_id','start_date','end_date']);}); }
 public function down():void { Schema::dropIfExists('rental_maintenance_blocks'); }
};
