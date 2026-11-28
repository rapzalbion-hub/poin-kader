<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('activity_category_id')->constrained('activity_categories')->restrictOnDelete();
            $table->text('description')->nullable();
            $table->string('poster_path')->nullable();
            $table->date('activity_date');
            $table->time('start_time');
            $table->time('end_time')->nullable();
            $table->string('location');
            $table->string('organizer')->nullable();
            $table->string('target_organization', 10)->default('GABUNGAN');
            $table->unsignedInteger('quota')->nullable();
            $table->string('status', 15)->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index('activity_date');
            $table->index('status');
            $table->index('target_organization');
        });

        DB::statement("ALTER TABLE activities ADD CONSTRAINT activities_target_check CHECK (target_organization IN ('IPNU', 'IPPNU', 'GABUNGAN'))");
        DB::statement("ALTER TABLE activities ADD CONSTRAINT activities_status_check CHECK (status IN ('draft', 'published', 'ongoing', 'completed', 'cancelled'))");
        DB::statement('ALTER TABLE activities ADD CONSTRAINT activities_time_check CHECK (end_time IS NULL OR end_time > start_time)');

        Schema::create('qr_attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->restrictOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->text('token_encrypted');
            $table->string('manual_code_hash', 64)->unique();
            $table->text('manual_code_encrypted');
            $table->timestamp('opens_at');
            $table->timestamp('expires_at');
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['activity_id', 'expires_at']);
        });
        DB::statement('ALTER TABLE qr_attendance_sessions ADD CONSTRAINT qr_sessions_time_check CHECK (expires_at > opens_at)');

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->restrictOnDelete();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('qr_session_id')->nullable()->constrained('qr_attendance_sessions')->restrictOnDelete();
            $table->string('participation_role', 20)->default('peserta');
            $table->string('status', 10)->default('pending');
            $table->string('method', 15)->default('qr');
            $table->timestamp('scanned_at');
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            // Satu anggota hanya boleh punya satu presensi per kegiatan
            $table->unique(['activity_id', 'member_id']);
            $table->index('status');
            $table->index('member_id');
            $table->index('scanned_at');
        });

        DB::statement("ALTER TABLE attendances ADD CONSTRAINT attendances_status_check CHECK (status IN ('pending', 'approved', 'rejected'))");
        DB::statement("ALTER TABLE attendances ADD CONSTRAINT attendances_role_check CHECK (participation_role IN ('peserta', 'panitia', 'pemateri'))");
        DB::statement("ALTER TABLE attendances ADD CONSTRAINT attendances_method_check CHECK (method IN ('qr', 'manual_code'))");
        DB::statement("ALTER TABLE attendances ADD CONSTRAINT attendances_rejected_check CHECK (status <> 'rejected' OR (rejection_reason IS NOT NULL AND verified_by IS NOT NULL AND verified_at IS NOT NULL))");
        DB::statement("ALTER TABLE attendances ADD CONSTRAINT attendances_approved_check CHECK (status <> 'approved' OR (verified_by IS NOT NULL AND verified_at IS NOT NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('qr_attendance_sessions');
        Schema::dropIfExists('activities');
    }
};