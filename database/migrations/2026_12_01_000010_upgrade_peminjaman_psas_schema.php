<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alat', function (Blueprint $table) {
            $table->integer('stok_total')->default(0)->after('jumlah_tersedia');
            $table->string('kondisi', 20)->default('Baik')->after('stok_total');

            $table->index('nama_alat', 'idx_alat_nama');
            $table->index(['id_kategori', 'jumlah_tersedia'], 'idx_alat_kategori_stok');
        });

        DB::statement('UPDATE alat SET stok_total = jumlah_tersedia');

        Schema::table('peminjaman', function (Blueprint $table) {
            $table->index(['status', 'tanggal_pinjam'], 'idx_peminjaman_status_tgl');
            $table->index('id_user', 'idx_peminjaman_user');
        });

        Schema::table('detail_peminjaman', function (Blueprint $table) {
            $table->index('id_alat', 'idx_detail_peminjaman_alat');
            $table->index('id_peminjaman', 'idx_detail_peminjaman_peminjaman');
        });

        Schema::table('pengembalian', function (Blueprint $table) {
            $table->index(['tanggal_kembali', 'denda'], 'idx_pengembalian_tgl_denda');
        });

        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->index('waktu', 'idx_log_aktivitas_waktu');
        });

        DB::statement('ALTER TABLE alat ADD CONSTRAINT alat_jumlah_tersedia_check CHECK (jumlah_tersedia >= 0)');
        DB::statement('ALTER TABLE alat ADD CONSTRAINT alat_stok_total_check CHECK (stok_total >= 0)');
        DB::statement("ALTER TABLE alat ADD CONSTRAINT alat_kondisi_check CHECK (kondisi IN ('Baik', 'Perlu Perawatan', 'Rusak Ringan'))");
        DB::statement('ALTER TABLE detail_peminjaman ADD CONSTRAINT detail_peminjaman_jumlah_pinjam_check CHECK (jumlah_pinjam > 0)');
        DB::statement('ALTER TABLE pengembalian ADD CONSTRAINT pengembalian_denda_check CHECK (denda >= 0)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE pengembalian DROP CONSTRAINT IF EXISTS pengembalian_denda_check');
        DB::statement('ALTER TABLE detail_peminjaman DROP CONSTRAINT IF EXISTS detail_peminjaman_jumlah_pinjam_check');
        DB::statement('ALTER TABLE alat DROP CONSTRAINT IF EXISTS alat_kondisi_check');
        DB::statement('ALTER TABLE alat DROP CONSTRAINT IF EXISTS alat_stok_total_check');
        DB::statement('ALTER TABLE alat DROP CONSTRAINT IF EXISTS alat_jumlah_tersedia_check');

        Schema::table('log_aktivitas', function (Blueprint $table) {
            $table->dropIndex('idx_log_aktivitas_waktu');
        });

        Schema::table('pengembalian', function (Blueprint $table) {
            $table->dropIndex('idx_pengembalian_tgl_denda');
        });

        Schema::table('detail_peminjaman', function (Blueprint $table) {
            $table->dropIndex('idx_detail_peminjaman_alat');
            $table->dropIndex('idx_detail_peminjaman_peminjaman');
        });

        Schema::table('peminjaman', function (Blueprint $table) {
            $table->dropIndex('idx_peminjaman_status_tgl');
            $table->dropIndex('idx_peminjaman_user');
        });

        Schema::table('alat', function (Blueprint $table) {
            $table->dropIndex('idx_alat_nama');
            $table->dropIndex('idx_alat_kategori_stok');
            $table->dropColumn(['stok_total', 'kondisi']);
        });
    }
};
