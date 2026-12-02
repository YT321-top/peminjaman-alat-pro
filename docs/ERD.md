# ERD Konseptual & Logical Schema — LabPinjam Pro (PostgreSQL)

## 1. ERD Konseptual (Mermaid)

```mermaid
erDiagram
    USERS ||--o{ PEMINJAMAN : "mengajukan (id_user)"
    USERS ||--o{ PEMINJAMAN : "menyetujui (id_petugas)"
    USERS ||--o{ PENGEMBALIAN : "memverifikasi (id_petugas)"
    USERS ||--o{ LOG_AKTIVITAS : "mencatat"
    KATEGORI ||--o{ ALAT : "mengelompokkan"
    PEMINJAMAN ||--|{ DETAIL_PEMINJAMAN : "memiliki"
    ALAT ||--o{ DETAIL_PEMINJAMAN : "dipinjam_dalam"
    PEMINJAMAN ||--o| PENGEMBALIAN : "memiliki"

    USERS {
        serial id_user PK
        varchar(50) username UK
        varchar(255) password
        varchar role "CHECK (admin, petugas, peminjam)"
    }

    KATEGORI {
        serial id_kategori PK
        varchar(100) nama_kategori UK
    }

    ALAT {
        serial id_alat PK
        integer id_kategori FK
        varchar(150) nama_alat
        integer jumlah_tersedia "CHECK (>= 0)"
        integer stok_total "CHECK (>= 0)"
        varchar(20) kondisi "CHECK (Baik, Perlu Perawatan, Rusak Ringan)"
    }

    PEMINJAMAN {
        serial id_peminjaman PK
        integer id_user FK
        integer id_petugas FK
        date tanggal_pinjam
        varchar status "CHECK (menunggu, disetujui, ditolak, selesai)"
    }

    DETAIL_PEMINJAMAN {
        serial id_detail PK
        integer id_peminjaman FK
        integer id_alat FK
        integer jumlah_pinjam "CHECK (> 0)"
    }

    PENGEMBALIAN {
        serial id_pengembalian PK
        integer id_peminjaman UK,FK
        integer id_petugas FK
        date tanggal_kembali
        numeric(10_0) denda "CHECK (>= 0)"
    }

    LOG_AKTIVITAS {
        serial id_log PK
        integer id_user FK
        varchar(255) aksi
        timestamp waktu
    }
```

## 2. Indeks Pencarian Stok & Transaksi

- `idx_alat_nama` pada `alat(nama_alat)`
- `idx_alat_kategori_stok` pada `alat(id_kategori, jumlah_tersedia)`
- `idx_peminjaman_status_tgl` pada `peminjaman(status, tanggal_pinjam)`
- `idx_peminjaman_user` pada `peminjaman(id_user)`
- `idx_detail_peminjaman_alat` dan `idx_detail_peminjaman_peminjaman`
- `idx_pengembalian_tgl_denda` pada `pengembalian(tanggal_kembali, denda)`
- `idx_log_aktivitas_waktu` pada `log_aktivitas(waktu)`

## 3. Objek Basis Data PostgreSQL

- **Functions:** `fn_hitung_denda`, `fn_utilization_rate_alat`
- **Triggers:** `trg_alat_jaga_stok`, `trg_pengembalian_validasi_denda`, `trg_peminjaman_guard_status`
- **Stored Procedures:** `sp_buat_peminjaman_jsonb`, `sp_konfirmasi_pengembalian`
- **Views:** `v_peminjaman_detail_lengkap`, `v_laporan_denda_per_alat`, `v_utilization_rate_alat`
