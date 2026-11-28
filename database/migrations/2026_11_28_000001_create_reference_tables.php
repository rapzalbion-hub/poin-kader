<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Periode kepengurusan (2 tahun, tanggal sesuai SK)
        Schema::create('periods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('sk_number', 100)->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['start_date', 'end_date']);
        });
        DB::statement('ALTER TABLE periods ADD CONSTRAINT periods_dates_check CHECK (end_date > start_date)');
        // Hanya boleh ada satu periode aktif
        DB::statement('CREATE UNIQUE INDEX periods_single_active ON periods (is_active) WHERE is_active');

        Schema::create('activity_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 100)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Aturan poin: kombinasi kategori kegiatan x peran dalam kegiatan
        Schema::create('point_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_category_id')->constrained('activity_categories')->restrictOnDelete();
            $table->string('participation_role', 20)->default('peserta');
            $table->unsignedInteger('points');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['activity_category_id', 'participation_role']);
        });
        DB::statement("ALTER TABLE point_rules ADD CONSTRAINT point_rules_role_check CHECK (participation_role IN ('peserta', 'panitia', 'pemateri'))");

        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 100)->unique();
            $table->text('description')->nullable();
            $table->string('icon', 100)->nullable();
            $table->string('color', 20)->nullable();
            $table->jsonb('auto_rule')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 50)->default('umum');
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('badges');
        Schema::dropIfExists('point_rules');
        Schema::dropIfExists('activity_categories');
        Schema::dropIfExists('periods');
    }
};