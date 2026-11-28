<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('nia', 50)->nullable()->unique();
            $table->string('gender', 1);
            $table->string('organization', 10);
            $table->string('position', 100)->nullable();
            $table->text('address')->nullable();
            $table->date('join_date');
            $table->string('photo_path')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index('organization');
            $table->index('gender');
        });

        DB::statement("ALTER TABLE members ADD CONSTRAINT members_gender_check CHECK (gender IN ('L', 'P'))");
        DB::statement("ALTER TABLE members ADD CONSTRAINT members_organization_check CHECK (organization IN ('IPNU', 'IPPNU'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};