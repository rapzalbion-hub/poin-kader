<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fungsi pelindung tabel append-only (dipakai juga oleh audit_logs)
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION prevent_table_modification() RETURNS trigger AS $$
BEGIN
    RAISE EXCEPTION '% bersifat append-only: operasi % tidak diizinkan', TG_TABLE_NAME, TG_OP;
END;
$$ LANGUAGE plpgsql;
SQL);

        Schema::create('point_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->string('type', 12);
            $table->integer('points');
            $table->foreignId('attendance_id')->nullable()->constrained('attendances')->restrictOnDelete();
            $table->foreignId('activity_id')->nullable()->constrained('activities')->restrictOnDelete();
            $table->foreignId('period_id')->nullable()->constrained('periods')->restrictOnDelete();
            $table->foreignId('reverses_transaction_id')->nullable()->constrained('point_transactions')->restrictOnDelete();
            $table->string('description')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['member_id', 'occurred_at']);
            $table->index('period_id');
            $table->index('activity_id');
            $table->index('type');
        });

        DB::statement("ALTER TABLE point_transactions ADD CONSTRAINT point_transactions_type_check CHECK (type IN ('EARN', 'ADJUSTMENT', 'REVERSAL'))");
        DB::statement(<<<'SQL'
ALTER TABLE point_transactions ADD CONSTRAINT point_transactions_rules_check CHECK (
    (type = 'EARN' AND points > 0 AND attendance_id IS NOT NULL)
    OR (type = 'REVERSAL' AND points <> 0 AND reverses_transaction_id IS NOT NULL AND reason IS NOT NULL)
    OR (type = 'ADJUSTMENT' AND points <> 0 AND reason IS NOT NULL)
)
SQL);

        // Satu presensi hanya boleh menghasilkan satu transaksi EARN
        DB::statement("CREATE UNIQUE INDEX point_transactions_one_earn_per_attendance ON point_transactions (attendance_id) WHERE type = 'EARN'");
        // Satu transaksi hanya boleh dikoreksi (REVERSAL) satu kali
        DB::statement("CREATE UNIQUE INDEX point_transactions_one_reversal_per_tx ON point_transactions (reverses_transaction_id) WHERE type = 'REVERSAL'");

        // Ledger tidak boleh diubah, dihapus, atau dikosongkan
        DB::statement('CREATE TRIGGER point_transactions_no_update_delete BEFORE UPDATE OR DELETE ON point_transactions FOR EACH ROW EXECUTE FUNCTION prevent_table_modification()');
        DB::statement('CREATE TRIGGER point_transactions_no_truncate BEFORE TRUNCATE ON point_transactions FOR EACH STATEMENT EXECUTE FUNCTION prevent_table_modification()');

        Schema::create('member_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('badge_id')->constrained('badges')->restrictOnDelete();
            $table->foreignId('awarded_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('awarded_at')->useCurrent();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['member_id', 'badge_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_badges');
        Schema::dropIfExists('point_transactions');
        DB::statement('DROP FUNCTION IF EXISTS prevent_table_modification() CASCADE');
    }
};