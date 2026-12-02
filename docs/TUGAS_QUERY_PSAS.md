# Paket Tugas Query & Objek Basis Data PSAS — Aplikasi Peminjaman Alat Sekolah (`LabPinjam Pro`)

Dokumen ini disusun sesuai **Rubrik Penilaian PSAS Basis Data (SMK Jakarta Pusat 1, Tahun Ajaran 2026/2027)** dan menggunakan skema PostgreSQL aktual pada database `db_peminjaman_alat_pro`.

Skrip sumber terkait:
- `database/sql/01_ddl.sql` — DDL tabel, constraint, dan index pencarian stok/transaksi
- `database/sql/02_dml.sql` — Verifikasi DML minimum & transaksi uji SP JSONB
- `database/sql/03_query.sql` — 7 Query Analitik
- `database/sql/04_objects.sql` — Function, Trigger, Stored Procedure, dan View
- `database/sql/05_laporan.sql` — Laporan Wajib PSAS

---

## Bagian A — Verifikasi DML & Proses Khusus (15%)

Ketentuan rubrik minimum: **5 kategori, 25 alat, 10 user, 20 transaksi**.

```sql
-- Cek kelengkapan data minimum rubrik
SELECT
    (SELECT COUNT(*) FROM kategori) AS jml_kategori,
    (SELECT COUNT(*) FROM alat) AS jml_alat,
    (SELECT COUNT(*) FROM users) AS jml_user,
    (SELECT COUNT(*) FROM peminjaman) AS jml_transaksi,
    (SELECT COUNT(*) FROM pengembalian) AS jml_pengembalian;

-- Proses khusus: input peminjaman multi-item JSONB via Stored Procedure
BEGIN;
    CALL sp_buat_peminjaman_jsonb(
        4,
        CURRENT_DATE,
        '[{"id_alat":1,"jumlah_pinjam":2},{"id_alat":6,"jumlah_pinjam":1}]'::jsonb
    );
    SELECT id_peminjaman, id_user, tanggal_pinjam, status
    FROM peminjaman
    ORDER BY id_peminjaman DESC
    LIMIT 3;
ROLLBACK;
```

---

## Bagian B — 7 Query Analitik (20%)

### 1. Rekap stok dan persentase ketersediaan per kategori (`JOIN` + `GROUP BY` + Persentase)
```sql
SELECT
    k.id_kategori,
    k.nama_kategori,
    COUNT(a.id_alat) AS jumlah_jenis_alat,
    SUM(a.stok_total) AS total_stok,
    SUM(a.jumlah_tersedia) AS total_tersedia,
    ROUND(SUM(a.jumlah_tersedia)::NUMERIC * 100.0 / NULLIF(SUM(a.stok_total), 0), 2) AS persen_tersedia
FROM kategori k
JOIN alat a ON a.id_kategori = k.id_kategori
GROUP BY k.id_kategori, k.nama_kategori
ORDER BY total_stok DESC;
```

### 2. Alat dengan total unit dipinjam >= 2 unit (`JOIN` + `WHERE` + `GROUP BY` + `HAVING`)
```sql
SELECT
    a.id_alat,
    a.nama_alat,
    k.nama_kategori,
    COUNT(DISTINCT dp.id_peminjaman) AS frekuensi_pinjam,
    SUM(dp.jumlah_pinjam) AS total_unit_dipinjam
FROM alat a
JOIN kategori k ON k.id_kategori = a.id_kategori
JOIN detail_peminjaman dp ON dp.id_alat = a.id_alat
JOIN peminjaman p ON p.id_peminjaman = dp.id_peminjaman
WHERE p.status IN ('disetujui', 'selesai')
GROUP BY a.id_alat, a.nama_alat, k.nama_kategori
HAVING SUM(dp.jumlah_pinjam) >= 2
ORDER BY total_unit_dipinjam DESC, a.nama_alat ASC;
```

### 3. Top 5 peminjam yang paling sering meminjam alat (`JOIN` + `GROUP BY` + `LIMIT`)
```sql
SELECT
    u.id_user,
    u.username,
    COUNT(DISTINCT p.id_peminjaman) AS total_peminjaman,
    COALESCE(SUM(dp.jumlah_pinjam), 0) AS total_unit_dipinjam
FROM users u
JOIN peminjaman p ON p.id_user = u.id_user
JOIN detail_peminjaman dp ON dp.id_peminjaman = p.id_peminjaman
WHERE p.status IN ('disetujui', 'selesai')
GROUP BY u.id_user, u.username
ORDER BY total_peminjaman DESC, total_unit_dipinjam DESC
LIMIT 5;
```

### 4. Subquery: Peminjam dengan transaksi >= rata-rata seluruh peminjam
```sql
SELECT
    u.id_user,
    u.username,
    COUNT(p.id_peminjaman) AS total_peminjaman
FROM users u
JOIN peminjaman p ON p.id_user = u.id_user
WHERE u.role = 'peminjam'
GROUP BY u.id_user, u.username
HAVING COUNT(p.id_peminjaman) >= (
    SELECT AVG(sub.cnt)
    FROM (
        SELECT COUNT(*) AS cnt
        FROM peminjaman
        GROUP BY id_user
    ) sub
)
ORDER BY total_peminjaman DESC, u.username ASC;
```

### 5. Window Function: Peringkat alat paling sering dipinjam per kategori (`RANK() OVER`)
```sql
SELECT
    k.nama_kategori,
    a.nama_alat,
    COALESCE(SUM(dp.jumlah_pinjam), 0) AS total_unit_dipinjam,
    RANK() OVER (
        PARTITION BY k.id_kategori
        ORDER BY COALESCE(SUM(dp.jumlah_pinjam), 0) DESC
    ) AS rank_kategori
FROM alat a
JOIN kategori k ON k.id_kategori = a.id_kategori
LEFT JOIN detail_peminjaman dp ON dp.id_alat = a.id_alat
GROUP BY k.id_kategori, k.nama_kategori, a.id_alat, a.nama_alat
ORDER BY k.nama_kategori ASC, rank_kategori ASC, a.nama_alat ASC;
```

### 6. Perhitungan durasi pinjam (hari) dan estimasi denda keterlambatan (`Function`)
```sql
SELECT
    p.id_peminjaman,
    u.username AS peminjam,
    p.tanggal_pinjam,
    pg.tanggal_kembali,
    (pg.tanggal_kembali - p.tanggal_pinjam) AS lama_pinjam_hari,
    fn_hitung_denda(p.tanggal_pinjam, pg.tanggal_kembali, 3, 2000) AS estimasi_denda_fn,
    pg.denda AS denda_tercatat
FROM peminjaman p
JOIN users u ON u.id_user = p.id_user
JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
WHERE p.status = 'selesai'
ORDER BY pg.denda DESC, p.id_peminjaman ASC;
```

### 7. CTE + Window Function: Persentase distribusi status peminjaman
```sql
WITH rekap_status AS (
    SELECT p.status, COUNT(*) AS jumlah_transaksi
    FROM peminjaman p
    GROUP BY p.status
)
SELECT
    rs.status,
    rs.jumlah_transaksi,
    ROUND(rs.jumlah_transaksi * 100.0 / NULLIF(SUM(rs.jumlah_transaksi) OVER (), 0), 2) AS persentase_porsi
FROM rekap_status rs
ORDER BY rs.jumlah_transaksi DESC;
```

---

## Bagian C — Uji View, Function, Trigger & Stored Procedure (20%)

- **View**: `SELECT * FROM v_peminjaman_detail_lengkap LIMIT 10;`
- **Function**:
  - `SELECT fn_hitung_denda('2026-11-01'::date, '2026-11-06'::date, 3, 2000);` (hasil: `4000`)
  - `SELECT id_alat, nama_alat, fn_utilization_rate_alat(id_alat, 30) AS util_pct FROM alat ORDER BY id_alat LIMIT 10;`
- **Trigger**:
  - `trg_alat_jaga_stok` — mencegah `jumlah_tersedia < 0` dan menjaga `stok_total >= jumlah_tersedia`
  - `trg_pengembalian_validasi_denda` — menolak `tanggal_kembali < tanggal_pinjam` dan otomatis mengisi `denda` jika `NULL`
  - `trg_peminjaman_guard_status` — mencegah transaksi berstatus `ditolak` langsung berubah ke `selesai`
- **Stored Procedure**:
  - `sp_buat_peminjaman_jsonb(p_id_user, p_tanggal_pinjam, p_items JSONB)` — input peminjaman massal multi-item
  - `sp_konfirmasi_pengembalian(p_id_peminjaman, p_id_petugas, p_tanggal_kembali)` — hitung denda, kembalikan stok, ubah status ke `selesai`

---

## Bagian D — Laporan Wajib PSAS (10%)

### 1. Laporan Alat Paling Banyak Menimbulkan Denda
```sql
SELECT
    peringkat,
    nama_alat,
    nama_kategori,
    jumlah_transaksi_terlambat,
    total_unit_terlambat,
    total_denda_transaksi,
    denda_proporsional
FROM v_laporan_denda_per_alat
WHERE total_denda_transaksi > 0
ORDER BY peringkat ASC;
```

### 2. Laporan Utilization Rate Tiap Alat (30 Hari Terakhir)
```sql
SELECT
    id_alat,
    nama_alat,
    nama_kategori,
    kondisi,
    stok_total,
    jumlah_tersedia,
    sedang_dipinjam,
    frekuensi_pinjam,
    total_unit_dipinjam,
    util_aktif_persen,
    utilization_rate_30h_persen
FROM v_utilization_rate_alat
ORDER BY utilization_rate_30h_persen DESC, frekuensi_pinjam DESC;
```
