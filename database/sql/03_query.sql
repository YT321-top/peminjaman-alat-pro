-- ============================================================================
-- 03_query.sql — Query Analitik PostgreSQL (LabPinjam Pro / Peminjaman Alat)
-- Mencakup JOIN, GROUP BY, HAVING, Subquery, CTE, Window Function,
-- WHERE, ORDER BY, LIMIT, Perhitungan Persentase & Durasi
-- ============================================================================

-- 1. Rekap stok & persentase ketersediaan per kategori (JOIN + GROUP BY + Persentase)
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

-- 2. Daftar alat dengan total unit dipinjam >= 2 unit (JOIN + WHERE + GROUP BY + HAVING)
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

-- 3. Top 5 peminjam yang paling sering meminjam alat (JOIN + WHERE + GROUP BY + LIMIT)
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

-- 4. Subquery: Peminjam dengan jumlah transaksi >= rata-rata seluruh peminjam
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

-- 5. Window Function: Peringkat alat paling sering dipinjam per kategori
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

-- 6. Durasi peminjaman & kalkulasi denda keterlambatan memakai Function PostgreSQL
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

-- 7. CTE + Window Function: Rekap & persentase distribusi status peminjaman
WITH rekap_status AS (
    SELECT
        p.status,
        COUNT(*) AS jumlah_transaksi
    FROM peminjaman p
    GROUP BY p.status
)
SELECT
    rs.status,
    rs.jumlah_transaksi,
    ROUND(rs.jumlah_transaksi * 100.0 / NULLIF(SUM(rs.jumlah_transaksi) OVER (), 0), 2) AS persentase_porsi
FROM rekap_status rs
ORDER BY rs.jumlah_transaksi DESC;
