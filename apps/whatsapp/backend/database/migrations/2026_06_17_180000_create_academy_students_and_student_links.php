<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('academy_students')) {
            Schema::create('academy_students', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('contact_id');
                $table->string('first_name', 100)->nullable();
                $table->string('last_name', 100)->nullable();
                $table->string('display_name', 191);
                $table->string('avatar_path', 255)->nullable();
                $table->date('date_of_birth')->nullable();
                $table->unsignedTinyInteger('age')->nullable();
                $table->string('gender', 30)->nullable();
                $table->string('student_phone', 50)->nullable();
                $table->string('guardian_name', 191)->nullable();
                $table->string('guardian_phone', 50)->nullable();
                $table->string('emergency_contact_name', 191)->nullable();
                $table->string('emergency_contact_phone', 50)->nullable();
                $table->text('medical_notes')->nullable();
                $table->string('skill_level', 80)->nullable();
                $table->string('status', 50)->default('active');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'contact_id'], 'academy_students_tenant_contact_idx');
                $table->index(['tenant_id', 'status'], 'academy_students_tenant_status_idx');
                $table->index(['tenant_id', 'display_name'], 'academy_students_tenant_name_idx');
                $table->foreign('tenant_id')->references('id')->on('saas_tenants')->cascadeOnDelete();
                $table->foreign('contact_id')->references('id')->on('contacts')->cascadeOnDelete();
            });
        }

        $this->addStudentReference('academy_bookings');
        $this->addStudentReference('academy_sales');
        $this->addStudentReference('academy_payments');
        $this->addStudentReference('class_session_roster_entries');
    }

    public function down(): void
    {
        $this->dropStudentReference('class_session_roster_entries');
        $this->dropStudentReference('academy_payments');
        $this->dropStudentReference('academy_sales');
        $this->dropStudentReference('academy_bookings');
        Schema::dropIfExists('academy_students');
    }

    private function addStudentReference(string $table): void
    {
        if (!Schema::hasTable($table) || Schema::hasColumn($table, 'student_id')) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table) {
            $after = $table === 'class_session_roster_entries' ? 'class_session_id' : 'contact_id';
            $blueprint->unsignedBigInteger('student_id')->nullable()->after($after);
            $blueprint->index(['tenant_id', 'student_id']);
            $blueprint->foreign('student_id')->references('id')->on('academy_students')->nullOnDelete();
        });
    }

    private function dropStudentReference(string $table): void
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'student_id')) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) {
            $blueprint->dropForeign(['student_id']);
            $blueprint->dropColumn('student_id');
        });
    }
};
