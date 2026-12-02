<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_hitung_denda(
    p_tanggal_pinjam DATE,
    p_tanggal_kembali DATE,
    p_batas_hari INT DEFAULT 3,
    p_tarif_per_hari NUMERIC DEFAULT 2000
)
RETURNS NUMERIC
LANGUAGE plpgsql
AS $$
DECLARE
    v_hari_pinjam INT;
    v_terlambat INT;
BEGIN
    IF p_tanggal_pinjam IS NULL OR p_tanggal_kembali IS NULL THEN
        RETURN 0;
    END IF;
    v_hari_pinjam := GREATEST(0, (p_tanggal_kembali - p_tanggal_pinjam));
    v_terlambat := GREATEST(0, v_hari_pinjam - p_batas_hari);
    RETURN v_terlambat * p_tarif_per_hari;
END;
$$;

CREATE OR REPLACE FUNCTION fn_utilization_rate_alat(
    p_id_alat INT,
    p_periode_hari INT DEFAULT 30
)
RETURNS NUMERIC(5,2)
LANGUAGE plpgsql
AS $$
DECLARE
    v_stok_total INT;
    v_kapasitas_hari NUMERIC;
    v_unit_hari_terpakai NUMERIC;
BEGIN
    SELECT GREATEST(stok_total, jumlah_tersedia, 1) INTO v_stok_total
    FROM alat
    WHERE id_alat = p_id_alat;

    IF v_stok_total IS NULL THEN
        RETURN 0.00;
    END IF;

    v_kapasitas_hari := v_stok_total * GREATEST(p_periode_hari, 1);

    SELECT COALESCE(SUM(
        dp.jumlah_pinjam * GREATEST(1, (
            LEAST(COALESCE(pg.tanggal_kembali, CURRENT_DATE), CURRENT_DATE)
            - GREATEST(p.tanggal_pinjam, CURRENT_DATE - p_periode_hari)
        ))
    ), 0)
    INTO v_unit_hari_terpakai
    FROM detail_peminjaman dp
    JOIN peminjaman p ON p.id_peminjaman = dp.id_peminjaman
    LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
    WHERE dp.id_alat = p_id_alat
      AND p.status IN ('disetujui', 'selesai')
      AND COALESCE(pg.tanggal_kembali, CURRENT_DATE) >= (CURRENT_DATE - p_periode_hari);

    RETURN LEAST(100.00, ROUND((v_unit_hari_terpakai / v_kapasitas_hari) * 100.0, 2));
END;
$$;

CREATE OR REPLACE FUNCTION fn_trg_alat_jaga_stok()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF NEW.jumlah_tersedia < 0 THEN
        RAISE EXCEPTION 'Stok alat % tidak boleh negatif (%).', NEW.nama_alat, NEW.jumlah_tersedia;
    END IF;
    NEW.stok_total := GREATEST(COALESCE(NEW.stok_total, 0), NEW.jumlah_tersedia);
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_alat_jaga_stok
BEFORE INSERT OR UPDATE ON alat
FOR EACH ROW
EXECUTE FUNCTION fn_trg_alat_jaga_stok();

CREATE OR REPLACE FUNCTION fn_trg_pengembalian_validasi_denda()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    v_tgl_pinjam DATE;
BEGIN
    SELECT tanggal_pinjam INTO v_tgl_pinjam
    FROM peminjaman
    WHERE id_peminjaman = NEW.id_peminjaman;

    IF v_tgl_pinjam IS NULL THEN
        RAISE EXCEPTION 'Peminjaman #% tidak ditemukan.', NEW.id_peminjaman;
    END IF;

    IF NEW.tanggal_kembali < v_tgl_pinjam THEN
        RAISE EXCEPTION 'Tanggal kembali (%) tidak boleh lebih awal dari tanggal pinjam (%).', NEW.tanggal_kembali, v_tgl_pinjam;
    END IF;

    IF NEW.denda IS NULL THEN
        NEW.denda := fn_hitung_denda(v_tgl_pinjam, NEW.tanggal_kembali, 3, 2000);
    ELSIF NEW.denda < 0 THEN
        RAISE EXCEPTION 'Nominal denda tidak boleh negatif (%).', NEW.denda;
    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_pengembalian_validasi_denda
BEFORE INSERT OR UPDATE ON pengembalian
FOR EACH ROW
EXECUTE FUNCTION fn_trg_pengembalian_validasi_denda();

CREATE OR REPLACE FUNCTION fn_trg_peminjaman_guard_status()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF OLD.status = 'ditolak' AND NEW.status = 'selesai' THEN
        RAISE EXCEPTION 'Transaksi peminjaman #% yang ditolak tidak dapat langsung diubah ke selesai.', OLD.id_peminjaman;
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_peminjaman_guard_status
BEFORE UPDATE OF status ON peminjaman
FOR EACH ROW
EXECUTE FUNCTION fn_trg_peminjaman_guard_status();

CREATE OR REPLACE PROCEDURE sp_buat_peminjaman_jsonb(
    p_id_user INT,
    p_tanggal_pinjam DATE,
    p_items JSONB
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_id_peminjaman INT;
    v_item JSONB;
    v_id_alat INT;
    v_qty INT;
    v_username VARCHAR(50);
BEGIN
    IF p_items IS NULL OR jsonb_typeof(p_items) <> 'array' OR jsonb_array_length(p_items) = 0 THEN
        RAISE EXCEPTION 'Daftar item peminjaman JSONB tidak boleh kosong.';
    END IF;

    SELECT username INTO v_username FROM users WHERE id_user = p_id_user;
    IF v_username IS NULL THEN
        RAISE EXCEPTION 'User ID % tidak ditemukan.', p_id_user;
    END IF;

    INSERT INTO peminjaman (id_user, id_petugas, tanggal_pinjam, status)
    VALUES (p_id_user, NULL, p_tanggal_pinjam, 'menunggu')
    RETURNING id_peminjaman INTO v_id_peminjaman;

    FOR v_item IN SELECT * FROM jsonb_array_elements(p_items)
    LOOP
        v_id_alat := (v_item->>'id_alat')::INT;
        v_qty := (v_item->>'jumlah_pinjam')::INT;
        IF v_qty IS NULL OR v_qty <= 0 THEN
            RAISE EXCEPTION 'Jumlah pinjam harus > 0 untuk alat ID %.', v_id_alat;
        END IF;

        INSERT INTO detail_peminjaman (id_peminjaman, id_alat, jumlah_pinjam)
        VALUES (v_id_peminjaman, v_id_alat, v_qty);
    END LOOP;

    INSERT INTO log_aktivitas (id_user, aksi, waktu)
    VALUES (p_id_user, LEFT(FORMAT('SP Ajukan peminjaman #PMJ-%s oleh %s', v_id_peminjaman, v_username), 255), NOW());
END;
$$;

CREATE OR REPLACE PROCEDURE sp_konfirmasi_pengembalian(
    p_id_peminjaman INT,
    p_id_petugas INT,
    p_tanggal_kembali DATE
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_status VARCHAR(255);
    v_tgl_pinjam DATE;
    v_denda NUMERIC;
BEGIN
    SELECT status, tanggal_pinjam INTO v_status, v_tgl_pinjam
    FROM peminjaman
    WHERE id_peminjaman = p_id_peminjaman
    FOR UPDATE;

    IF v_status IS NULL THEN
        RAISE EXCEPTION 'Peminjaman #% tidak ditemukan.', p_id_peminjaman;
    END IF;

    IF v_status <> 'disetujui' THEN
        RAISE EXCEPTION 'Peminjaman #% tidak dalam status disetujui (status: %).', p_id_peminjaman, v_status;
    END IF;

    v_denda := fn_hitung_denda(v_tgl_pinjam, p_tanggal_kembali, 3, 2000);

    INSERT INTO pengembalian (id_peminjaman, id_petugas, tanggal_kembali, denda)
    VALUES (p_id_peminjaman, p_id_petugas, p_tanggal_kembali, v_denda)
    ON CONFLICT (id_peminjaman) DO UPDATE
    SET id_petugas = EXCLUDED.id_petugas,
        tanggal_kembali = EXCLUDED.tanggal_kembali,
        denda = EXCLUDED.denda;

    UPDATE alat a
    SET jumlah_tersedia = a.jumlah_tersedia + d.total_qty
    FROM (
        SELECT id_alat, SUM(jumlah_pinjam) AS total_qty
        FROM detail_peminjaman
        WHERE id_peminjaman = p_id_peminjaman
        GROUP BY id_alat
    ) d
    WHERE a.id_alat = d.id_alat;

    UPDATE peminjaman
    SET status = 'selesai'
    WHERE id_peminjaman = p_id_peminjaman;

    INSERT INTO log_aktivitas (id_user, aksi, waktu)
    VALUES (p_id_petugas, LEFT(FORMAT('SP Konfirmasi kembali #PMJ-%s (Denda Rp %s)', p_id_peminjaman, v_denda), 255), NOW());
END;
$$;

CREATE OR REPLACE VIEW v_peminjaman_detail_lengkap AS
SELECT
    p.id_peminjaman,
    p.tanggal_pinjam,
    p.status,
    u_pem.id_user AS id_peminjam,
    u_pem.username AS username_peminjam,
    u_pet.username AS username_petugas,
    a.id_alat,
    a.nama_alat,
    k.nama_kategori,
    dp.jumlah_pinjam,
    pg.tanggal_kembali,
    COALESCE(pg.denda, 0) AS denda
FROM peminjaman p
JOIN users u_pem ON u_pem.id_user = p.id_user
LEFT JOIN users u_pet ON u_pet.id_user = p.id_petugas
JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
JOIN alat a ON a.id_alat = dp.id_alat
JOIN kategori k ON k.id_kategori = a.id_kategori
LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman;

CREATE OR REPLACE VIEW v_laporan_denda_per_alat AS
WITH trx_total_unit AS (
    SELECT id_peminjaman, SUM(jumlah_pinjam) AS total_unit_trx
    FROM detail_peminjaman
    GROUP BY id_peminjaman
)
SELECT
    a.id_alat,
    a.nama_alat,
    k.nama_kategori,
    COUNT(DISTINCT CASE WHEN pg.denda > 0 THEN p.id_peminjaman END) AS jumlah_transaksi_terlambat,
    COALESCE(SUM(CASE WHEN pg.denda > 0 THEN dp.jumlah_pinjam ELSE 0 END), 0) AS total_unit_terlambat,
    COALESCE(SUM(CASE WHEN pg.denda > 0 THEN pg.denda ELSE 0 END), 0) AS total_denda_transaksi,
    ROUND(COALESCE(SUM(
        CASE WHEN pg.denda > 0 THEN pg.denda * (dp.jumlah_pinjam::NUMERIC / NULLIF(tu.total_unit_trx, 0)) ELSE 0 END
    ), 0), 0) AS denda_proporsional,
    DENSE_RANK() OVER (
        ORDER BY COALESCE(SUM(CASE WHEN pg.denda > 0 THEN pg.denda ELSE 0 END), 0) DESC,
                 COUNT(DISTINCT CASE WHEN pg.denda > 0 THEN p.id_peminjaman END) DESC
    ) AS peringkat
FROM alat a
JOIN kategori k ON k.id_kategori = a.id_kategori
LEFT JOIN detail_peminjaman dp ON dp.id_alat = a.id_alat
LEFT JOIN peminjaman p ON p.id_peminjaman = dp.id_peminjaman AND p.status = 'selesai'
LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
LEFT JOIN trx_total_unit tu ON tu.id_peminjaman = p.id_peminjaman
GROUP BY a.id_alat, a.nama_alat, k.nama_kategori;

CREATE OR REPLACE VIEW v_utilization_rate_alat AS
SELECT
    a.id_alat,
    a.nama_alat,
    k.nama_kategori,
    a.kondisi,
    GREATEST(a.stok_total, a.jumlah_tersedia) AS stok_total,
    a.jumlah_tersedia,
    GREATEST(0, GREATEST(a.stok_total, a.jumlah_tersedia) - a.jumlah_tersedia) AS sedang_dipinjam,
    COUNT(DISTINCT CASE WHEN p.status IN ('disetujui', 'selesai') THEN p.id_peminjaman END) AS frekuensi_pinjam,
    COALESCE(SUM(CASE WHEN p.status IN ('disetujui', 'selesai') THEN dp.jumlah_pinjam ELSE 0 END), 0) AS total_unit_dipinjam,
    ROUND(
        GREATEST(0, GREATEST(a.stok_total, a.jumlah_tersedia) - a.jumlah_tersedia)::NUMERIC * 100.0
        / NULLIF(GREATEST(a.stok_total, a.jumlah_tersedia, 1), 0),
        2
    ) AS util_aktif_persen,
    fn_utilization_rate_alat(a.id_alat, 30) AS utilization_rate_30h_persen
FROM alat a
JOIN kategori k ON k.id_kategori = a.id_kategori
LEFT JOIN detail_peminjaman dp ON dp.id_alat = a.id_alat
LEFT JOIN peminjaman p ON p.id_peminjaman = dp.id_peminjaman
GROUP BY a.id_alat, a.nama_alat, k.nama_kategori, a.kondisi, a.stok_total, a.jumlah_tersedia;
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP VIEW IF EXISTS v_utilization_rate_alat;
DROP VIEW IF EXISTS v_laporan_denda_per_alat;
DROP VIEW IF EXISTS v_peminjaman_detail_lengkap;
DROP PROCEDURE IF EXISTS sp_konfirmasi_pengembalian(INT, INT, DATE);
DROP PROCEDURE IF EXISTS sp_buat_peminjaman_jsonb(INT, DATE, JSONB);
DROP TRIGGER IF EXISTS trg_peminjaman_guard_status ON peminjaman;
DROP FUNCTION IF EXISTS fn_trg_peminjaman_guard_status();
DROP TRIGGER IF EXISTS trg_pengembalian_validasi_denda ON pengembalian;
DROP FUNCTION IF EXISTS fn_trg_pengembalian_validasi_denda();
DROP TRIGGER IF EXISTS trg_alat_jaga_stok ON alat;
DROP FUNCTION IF EXISTS fn_trg_alat_jaga_stok();
DROP FUNCTION IF EXISTS fn_utilization_rate_alat(INT, INT);
DROP FUNCTION IF EXISTS fn_hitung_denda(DATE, DATE, INT, NUMERIC);
SQL);
    }
};
