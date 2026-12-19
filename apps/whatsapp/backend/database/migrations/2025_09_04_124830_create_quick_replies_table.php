<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration{
  public function up(): void{
    Schema::create('quick_replies', function(Blueprint $t){
      $t->id();
      $t->string('title');              // label shown to agents
      $t->text('content');              // text sent to customer
      $t->unsignedBigInteger('department_id')->nullable();
      $t->unsignedBigInteger('created_by')->nullable();
      $t->timestamps();

      $t->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
      $t->foreign('created_by')->references('id')->on('users')->nullOnDelete();
      $t->index(['department_id']);
    });
  }
  public function down(): void{ Schema::dropIfExists('quick_replies'); }
};
