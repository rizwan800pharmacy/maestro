<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignment_cursors', function (Blueprint $table) {
            // One row per department
            $table->unsignedBigInteger('department_id')->primary();

            // The last user id who received an assignment in this department
            $table->unsignedBigInteger('last_user_id')->nullable()->index();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_cursors');
    }
};
