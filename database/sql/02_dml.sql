-- ============================================================================
-- 02_dml.sql â€” Verifikasi & Contoh DML (LabPinjam Pro / Peminjaman Alat)
-- Catatan: Data utama (5 kategori, 25 alat, 10 user, 20 transaksi) di-seed
-- melalui DatabaseSeeder.php.
-- ============================================================================

SELECT
    (SELECT COUNT(*) FROM kategori) AS jml_kategori,
    (SELECT COUNT(*) FROM alat) AS jml_alat,
    (SELECT COUNT(*) FROM users) AS jml_user,
    (SELECT COUNT(*) FROM peminjaman) AS jml_transaksi,
    (SELECT COUNT(*) FROM pengembalian) AS jml_pengembalian;

-- Contoh proses massal JSONB dengan Stored Procedure dalam transaksi uji
BEGIN;
    CALL sp_buat_peminjaman_jsonb(
        4,
        CURRENT_DATE,
        '[{"id_alat":1,"jumlah_pinjam":2},{"id_alat":6,"jumlah_pinjam":1}]'::jsonb
    );
    SELECT id_peminjaman, id_user, tanggal_pinjam, status
    FROM peminjaman ORDER BY id_peminjaman DESC LIMIT 3;
ROLLBACK;
