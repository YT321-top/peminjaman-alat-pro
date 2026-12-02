-- ============================================================================
-- 01_ddl.sql â€” DDL Lengkap PostgreSQL (LabPinjam Pro / Peminjaman Alat)
-- ============================================================================

CREATE TABLE IF NOT EXISTS users (
    id_user SERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL CHECK (role IN ('admin', 'petugas', 'peminjam'))
);

CREATE TABLE IF NOT EXISTS kategori (
    id_kategori SERIAL PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS alat (
    id_alat SERIAL PRIMARY KEY,
    id_kategori INTEGER NOT NULL REFERENCES kategori(id_kategori) ON DELETE RESTRICT,
    nama_alat VARCHAR(150) NOT NULL,
    jumlah_tersedia INTEGER NOT NULL DEFAULT 0 CHECK (jumlah_tersedia >= 0),
    stok_total INTEGER NOT NULL DEFAULT 0 CHECK (stok_total >= 0),
    kondisi VARCHAR(20) NOT NULL DEFAULT 'Baik' CHECK (kondisi IN ('Baik', 'Perlu Perawatan', 'Rusak Ringan'))
);

CREATE TABLE IF NOT EXISTS peminjaman (
    id_peminjaman SERIAL PRIMARY KEY,
    id_user INTEGER NOT NULL REFERENCES users(id_user) ON DELETE RESTRICT,
    id_petugas INTEGER NULL REFERENCES users(id_user) ON DELETE SET NULL,
    tanggal_pinjam DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'menunggu' CHECK (status IN ('menunggu', 'disetujui', 'ditolak', 'selesai'))
);

CREATE TABLE IF NOT EXISTS detail_peminjaman (
    id_detail SERIAL PRIMARY KEY,
    id_peminjaman INTEGER NOT NULL REFERENCES peminjaman(id_peminjaman) ON DELETE CASCADE,
    id_alat INTEGER NOT NULL REFERENCES alat(id_alat) ON DELETE RESTRICT,
    jumlah_pinjam INTEGER NOT NULL CHECK (jumlah_pinjam > 0)
);

CREATE TABLE IF NOT EXISTS pengembalian (
    id_pengembalian SERIAL PRIMARY KEY,
    id_peminjaman INTEGER NOT NULL UNIQUE REFERENCES peminjaman(id_peminjaman) ON DELETE CASCADE,
    id_petugas INTEGER NULL REFERENCES users(id_user) ON DELETE SET NULL,
    tanggal_kembali DATE NOT NULL,
    denda NUMERIC(10, 0) NOT NULL DEFAULT 0 CHECK (denda >= 0)
);

CREATE TABLE IF NOT EXISTS log_aktivitas (
    id_log SERIAL PRIMARY KEY,
    id_user INTEGER NOT NULL REFERENCES users(id_user) ON DELETE CASCADE,
    aksi VARCHAR(255) NOT NULL,
    waktu TIMESTAMP NOT NULL
);

-- Index pada kolom pencarian stok dan transaksi
CREATE INDEX IF NOT EXISTS idx_alat_nama ON alat(nama_alat);
CREATE INDEX IF NOT EXISTS idx_alat_kategori_stok ON alat(id_kategori, jumlah_tersedia);
CREATE INDEX IF NOT EXISTS idx_peminjaman_status_tgl ON peminjaman(status, tanggal_pinjam);
CREATE INDEX IF NOT EXISTS idx_peminjaman_user ON peminjaman(id_user);
CREATE INDEX IF NOT EXISTS idx_detail_peminjaman_alat ON detail_peminjaman(id_alat);
CREATE INDEX IF NOT EXISTS idx_detail_peminjaman_peminjaman ON detail_peminjaman(id_peminjaman);
CREATE INDEX IF NOT EXISTS idx_pengembalian_tgl_denda ON pengembalian(tanggal_kembali, denda);
CREATE INDEX IF NOT EXISTS idx_log_aktivitas_waktu ON log_aktivitas(waktu);
