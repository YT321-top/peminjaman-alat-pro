-- ============================================================================
-- 05_laporan.sql â€” Laporan Spesifik Rubrik PSAS (LabPinjam Pro / Peminjaman Alat)
-- ============================================================================

-- 1. Laporan Alat Paling Banyak Menimbulkan Denda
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

-- 2. Laporan Utilization Rate Tiap Alat (30 Hari Terakhir)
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
