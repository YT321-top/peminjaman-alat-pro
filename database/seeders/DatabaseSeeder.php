<?php

namespace Database\Seeders;

use App\Models\Alat;
use App\Models\DetailPeminjaman;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $passwordHash = Hash::make('password');

        // 1. 10 Akun User (1 Admin, 2 Petugas, 7 Peminjam)
        $admin = User::create(['username' => 'admin', 'password' => $passwordHash, 'role' => 'admin']);
        $petugas = User::create(['username' => 'petugas', 'password' => $passwordHash, 'role' => 'petugas']);
        $petugas2 = User::create(['username' => 'petugas2', 'password' => $passwordHash, 'role' => 'petugas']);

        $peminjam = User::create(['username' => 'peminjam', 'password' => $passwordHash, 'role' => 'peminjam']);
        $siswaBudi = User::create(['username' => 'siswa_budi', 'password' => $passwordHash, 'role' => 'peminjam']);
        $siswaAndi = User::create(['username' => 'siswa_andi', 'password' => $passwordHash, 'role' => 'peminjam']);
        $siswaCitra = User::create(['username' => 'siswa_citra', 'password' => $passwordHash, 'role' => 'peminjam']);
        $siswaDimas = User::create(['username' => 'siswa_dimas', 'password' => $passwordHash, 'role' => 'peminjam']);
        $siswaEka = User::create(['username' => 'siswa_eka', 'password' => $passwordHash, 'role' => 'peminjam']);
        $siswaFarah = User::create(['username' => 'siswa_farah', 'password' => $passwordHash, 'role' => 'peminjam']);

        // 2. 5 Kategori Lab Sekolah
        $katKimia = Kategori::create(['nama_kategori' => 'Lab Kimia']);
        $katFisika = Kategori::create(['nama_kategori' => 'Lab Fisika']);
        $katBiologi = Kategori::create(['nama_kategori' => 'Lab Biologi']);
        $katKomputer = Kategori::create(['nama_kategori' => 'Lab Komputer & Jaringan']);
        $katMultimedia = Kategori::create(['nama_kategori' => 'Peralatan Multimedia']);

        // 3. 25 Alat Lab Sekolah Realistis (dengan stok_total dan kondisi)
        $gelasUkur = Alat::create(['id_kategori' => $katKimia->id_kategori, 'nama_alat' => 'Gelas Ukur 500ml', 'jumlah_tersedia' => 15, 'stok_total' => 15, 'kondisi' => 'Baik']);
        $tabungReaksi = Alat::create(['id_kategori' => $katKimia->id_kategori, 'nama_alat' => 'Tabung Reaksi Set', 'jumlah_tersedia' => 20, 'stok_total' => 20, 'kondisi' => 'Baik']);
        $labuErlenmeyer = Alat::create(['id_kategori' => $katKimia->id_kategori, 'nama_alat' => 'Labu Erlenmeyer 250ml', 'jumlah_tersedia' => 12, 'stok_total' => 12, 'kondisi' => 'Baik']);
        $pipetTetes = Alat::create(['id_kategori' => $katKimia->id_kategori, 'nama_alat' => 'Pipet Tetes Kaca Set', 'jumlah_tersedia' => 25, 'stok_total' => 25, 'kondisi' => 'Baik']);
        $buretTitrasi = Alat::create(['id_kategori' => $katKimia->id_kategori, 'nama_alat' => 'Buret Titrasi 50ml', 'jumlah_tersedia' => 7, 'stok_total' => 8, 'kondisi' => 'Perlu Perawatan']);

        $multimeter = Alat::create(['id_kategori' => $katFisika->id_kategori, 'nama_alat' => 'Multimeter Digital', 'jumlah_tersedia' => 9, 'stok_total' => 10, 'kondisi' => 'Baik']);
        $osiloskop = Alat::create(['id_kategori' => $katFisika->id_kategori, 'nama_alat' => 'Osiloskop Mini', 'jumlah_tersedia' => 3, 'stok_total' => 4, 'kondisi' => 'Baik']);
        $jangkaSorong = Alat::create(['id_kategori' => $katFisika->id_kategori, 'nama_alat' => 'Jangka Sorong Digital', 'jumlah_tersedia' => 13, 'stok_total' => 14, 'kondisi' => 'Baik']);
        $mikrometerSekrup = Alat::create(['id_kategori' => $katFisika->id_kategori, 'nama_alat' => 'Mikrometer Sekrup 0.01mm', 'jumlah_tersedia' => 10, 'stok_total' => 10, 'kondisi' => 'Baik']);
        $powerSupply = Alat::create(['id_kategori' => $katFisika->id_kategori, 'nama_alat' => 'Power Supply DC Variabel', 'jumlah_tersedia' => 6, 'stok_total' => 6, 'kondisi' => 'Perlu Perawatan']);

        $mikroskop = Alat::create(['id_kategori' => $katBiologi->id_kategori, 'nama_alat' => 'Mikroskop Binokuler', 'jumlah_tersedia' => 8, 'stok_total' => 8, 'kondisi' => 'Baik']);
        $lupKaca = Alat::create(['id_kategori' => $katBiologi->id_kategori, 'nama_alat' => 'Lup / Kaca Pembesar', 'jumlah_tersedia' => 18, 'stok_total' => 18, 'kondisi' => 'Baik']);
        $kitPreparat = Alat::create(['id_kategori' => $katBiologi->id_kategori, 'nama_alat' => 'Kit Preparat Biologi', 'jumlah_tersedia' => 10, 'stok_total' => 10, 'kondisi' => 'Baik']);
        $sentrifusMini = Alat::create(['id_kategori' => $katBiologi->id_kategori, 'nama_alat' => 'Sentrifus Mini Lab', 'jumlah_tersedia' => 3, 'stok_total' => 4, 'kondisi' => 'Baik']);
        $timbanganAnalitik = Alat::create(['id_kategori' => $katBiologi->id_kategori, 'nama_alat' => 'Timbangan Analitik 0.01g', 'jumlah_tersedia' => 5, 'stok_total' => 5, 'kondisi' => 'Rusak Ringan']);

        $tangCrimping = Alat::create(['id_kategori' => $katKomputer->id_kategori, 'nama_alat' => 'Tang Crimping RJ45', 'jumlah_tersedia' => 12, 'stok_total' => 12, 'kondisi' => 'Baik']);
        $lanTester = Alat::create(['id_kategori' => $katKomputer->id_kategori, 'nama_alat' => 'LAN Cable Tester', 'jumlah_tersedia' => 10, 'stok_total' => 10, 'kondisi' => 'Baik']);
        $mikrotik = Alat::create(['id_kategori' => $katKomputer->id_kategori, 'nama_alat' => 'Mikrotik RouterBoard RB941', 'jumlah_tersedia' => 5, 'stok_total' => 6, 'kondisi' => 'Baik']);
        $switchManageable = Alat::create(['id_kategori' => $katKomputer->id_kategori, 'nama_alat' => 'Switch Manageable 8-Port', 'jumlah_tersedia' => 4, 'stok_total' => 4, 'kondisi' => 'Baik']);
        $solderStation = Alat::create(['id_kategori' => $katKomputer->id_kategori, 'nama_alat' => 'Solder Station Digital', 'jumlah_tersedia' => 7, 'stok_total' => 7, 'kondisi' => 'Perlu Perawatan']);

        $proyektor = Alat::create(['id_kategori' => $katMultimedia->id_kategori, 'nama_alat' => 'Proyektor Epson XGA', 'jumlah_tersedia' => 4, 'stok_total' => 5, 'kondisi' => 'Baik']);
        $kameraDslr = Alat::create(['id_kategori' => $katMultimedia->id_kategori, 'nama_alat' => 'Kamera DSLR Praktik', 'jumlah_tersedia' => 3, 'stok_total' => 3, 'kondisi' => 'Baik']);
        $tripod = Alat::create(['id_kategori' => $katMultimedia->id_kategori, 'nama_alat' => 'Tripod Aluminium', 'jumlah_tersedia' => 6, 'stok_total' => 6, 'kondisi' => 'Baik']);
        $micWireless = Alat::create(['id_kategori' => $katMultimedia->id_kategori, 'nama_alat' => 'Clip-On Mic Wireless Set', 'jumlah_tersedia' => 8, 'stok_total' => 8, 'kondisi' => 'Baik']);
        $lightingLed = Alat::create(['id_kategori' => $katMultimedia->id_kategori, 'nama_alat' => 'Studio LED Ring Light', 'jumlah_tersedia' => 5, 'stok_total' => 5, 'kondisi' => 'Baik']);

        // 4. 20 Transaksi Peminjaman (menunggu, disetujui, selesai tepat waktu, selesai denda, ditolak)
        // #1: menunggu
        $pinjam1 = Peminjaman::create(['id_user' => $peminjam->id_user, 'id_petugas' => null, 'tanggal_pinjam' => today(), 'status' => 'menunggu']);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam1->id_peminjaman, 'id_alat' => $gelasUkur->id_alat, 'jumlah_pinjam' => 2]);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam1->id_peminjaman, 'id_alat' => $labuErlenmeyer->id_alat, 'jumlah_pinjam' => 2]);

        // #2: menunggu
        $pinjam2 = Peminjaman::create(['id_user' => $siswaBudi->id_user, 'id_petugas' => null, 'tanggal_pinjam' => today(), 'status' => 'menunggu']);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam2->id_peminjaman, 'id_alat' => $mikroskop->id_alat, 'jumlah_pinjam' => 1]);

        // #3: disetujui, belum diajukan kembali (multimeter 1, jangkaSorong 1)
        $pinjam3 = Peminjaman::create(['id_user' => $peminjam->id_user, 'id_petugas' => $petugas->id_user, 'tanggal_pinjam' => today()->subDays(2), 'status' => 'disetujui']);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam3->id_peminjaman, 'id_alat' => $multimeter->id_alat, 'jumlah_pinjam' => 1]);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam3->id_peminjaman, 'id_alat' => $jangkaSorong->id_alat, 'jumlah_pinjam' => 1]);

        // #4: disetujui, sudah diajukan kembali (osiloskop 1)
        $pinjam4 = Peminjaman::create(['id_user' => $siswaBudi->id_user, 'id_petugas' => $petugas->id_user, 'tanggal_pinjam' => today()->subDays(5), 'status' => 'disetujui']);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam4->id_peminjaman, 'id_alat' => $osiloskop->id_alat, 'jumlah_pinjam' => 1]);
        Pengembalian::create(['id_peminjaman' => $pinjam4->id_peminjaman, 'id_petugas' => null, 'tanggal_kembali' => today(), 'denda' => 0]);

        // #5: selesai (tepat waktu)
        $pinjam5 = Peminjaman::create(['id_user' => $peminjam->id_user, 'id_petugas' => $petugas->id_user, 'tanggal_pinjam' => today()->subDays(10), 'status' => 'selesai']);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam5->id_peminjaman, 'id_alat' => $tangCrimping->id_alat, 'jumlah_pinjam' => 2]);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam5->id_peminjaman, 'id_alat' => $lanTester->id_alat, 'jumlah_pinjam' => 2]);
        Pengembalian::create(['id_peminjaman' => $pinjam5->id_peminjaman, 'id_petugas' => $petugas->id_user, 'tanggal_kembali' => today()->subDays(8), 'denda' => 0]);

        // #6: selesai (terlambat 2 hari -> denda 4000)
        $pinjam6 = Peminjaman::create(['id_user' => $siswaBudi->id_user, 'id_petugas' => $petugas->id_user, 'tanggal_pinjam' => today()->subDays(6), 'status' => 'selesai']);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam6->id_peminjaman, 'id_alat' => $proyektor->id_alat, 'jumlah_pinjam' => 1]);
        Pengembalian::create(['id_peminjaman' => $pinjam6->id_peminjaman, 'id_petugas' => $petugas->id_user, 'tanggal_kembali' => today()->subDay(), 'denda' => 4000]);

        // #7: ditolak
        $pinjam7 = Peminjaman::create(['id_user' => $siswaBudi->id_user, 'id_petugas' => $petugas->id_user, 'tanggal_pinjam' => today()->subDays(3), 'status' => 'ditolak']);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam7->id_peminjaman, 'id_alat' => $kameraDslr->id_alat, 'jumlah_pinjam' => 2]);

        // #8 s.d. #20: 13 transaksi tambahan variatif
        $extraSelesai = [
            [$siswaAndi, $petugas, 35, 30, 4000, [[$proyektor, 1], [$tripod, 1]]],
            [$siswaCitra, $petugas2, 32, 24, 10000, [[$kameraDslr, 1], [$micWireless, 1]]],
            [$siswaDimas, $petugas, 28, 26, 0, [[$tabungReaksi, 4], [$pipetTetes, 4]]],
            [$siswaEka, $petugas2, 25, 18, 8000, [[$proyektor, 1], [$lightingLed, 1]]],
            [$siswaFarah, $petugas, 22, 14, 10000, [[$osiloskop, 1], [$powerSupply, 1]]],
            [$siswaAndi, $petugas2, 20, 18, 0, [[$mikrotik, 2], [$switchManageable, 1]]],
            [$siswaCitra, $petugas, 18, 11, 8000, [[$kameraDslr, 1], [$lightingLed, 2]]],
            [$siswaDimas, $petugas2, 15, 13, 0, [[$mikroskop, 2], [$kitPreparat, 2]]],
            [$siswaEka, $petugas, 14, 7, 8000, [[$solderStation, 2], [$multimeter, 2]]],
            [$siswaFarah, $petugas2, 12, 6, 6000, [[$buretTitrasi, 2], [$labuErlenmeyer, 2]]],
        ];

        foreach ($extraSelesai as [$u, $ptg, $pinjamDaysAgo, $kembaliDaysAgo, $denda, $items]) {
            $p = Peminjaman::create([
                'id_user' => $u->id_user,
                'id_petugas' => $ptg->id_user,
                'tanggal_pinjam' => today()->subDays($pinjamDaysAgo),
                'status' => 'selesai',
            ]);
            foreach ($items as [$alatObj, $qty]) {
                DetailPeminjaman::create([
                    'id_peminjaman' => $p->id_peminjaman,
                    'id_alat' => $alatObj->id_alat,
                    'jumlah_pinjam' => $qty,
                ]);
            }
            Pengembalian::create([
                'id_peminjaman' => $p->id_peminjaman,
                'id_petugas' => $ptg->id_user,
                'tanggal_kembali' => today()->subDays($kembaliDaysAgo),
                'denda' => $denda,
            ]);
        }

        // #18: disetujui (sedang dipinjam: buretTitrasi 1, sentrifusMini 1, mikrotik 1, proyektor 1 -> sesuai selisih stok_total - jumlah_tersedia)
        $pinjam18 = Peminjaman::create(['id_user' => $siswaAndi->id_user, 'id_petugas' => $petugas2->id_user, 'tanggal_pinjam' => today()->subDays(1), 'status' => 'disetujui']);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam18->id_peminjaman, 'id_alat' => $buretTitrasi->id_alat, 'jumlah_pinjam' => 1]);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam18->id_peminjaman, 'id_alat' => $sentrifusMini->id_alat, 'jumlah_pinjam' => 1]);

        // #19: disetujui
        $pinjam19 = Peminjaman::create(['id_user' => $siswaCitra->id_user, 'id_petugas' => $petugas->id_user, 'tanggal_pinjam' => today()->subDays(1), 'status' => 'disetujui']);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam19->id_peminjaman, 'id_alat' => $mikrotik->id_alat, 'jumlah_pinjam' => 1]);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam19->id_peminjaman, 'id_alat' => $proyektor->id_alat, 'jumlah_pinjam' => 1]);

        // #20: menunggu
        $pinjam20 = Peminjaman::create(['id_user' => $siswaFarah->id_user, 'id_petugas' => null, 'tanggal_pinjam' => today(), 'status' => 'menunggu']);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam20->id_peminjaman, 'id_alat' => $lupKaca->id_alat, 'jumlah_pinjam' => 3]);
        DetailPeminjaman::create(['id_peminjaman' => $pinjam20->id_peminjaman, 'id_alat' => $mikrometerSekrup->id_alat, 'jumlah_pinjam' => 2]);

        // 5. Log Aktivitas Awal
        $logs = [
            ['id_user' => $admin->id_user, 'aksi' => 'Menyiapkan data master 5 kategori dan 25 alat laboratorium', 'waktu' => now()->subDays(11)],
            ['id_user' => $petugas->id_user, 'aksi' => "Menolak pengajuan peminjaman #{$pinjam7->id_peminjaman} milik siswa_budi", 'waktu' => now()->subDays(3)],
            ['id_user' => $petugas->id_user, 'aksi' => "Menyetujui pengajuan peminjaman #{$pinjam3->id_peminjaman} milik peminjam", 'waktu' => now()->subDays(2)],
            ['id_user' => $petugas2->id_user, 'aksi' => "Menyetujui pengajuan peminjaman #{$pinjam18->id_peminjaman} milik siswa_andi", 'waktu' => now()->subDay()],
            ['id_user' => $petugas->id_user, 'aksi' => "Mengonfirmasi pengembalian peminjaman #{$pinjam6->id_peminjaman} dengan denda Rp 4.000", 'waktu' => now()->subDay()],
            ['id_user' => $peminjam->id_user, 'aksi' => "Mengajukan peminjaman #{$pinjam1->id_peminjaman} (Gelas Ukur 500ml, Labu Erlenmeyer 250ml)", 'waktu' => now()->subHours(4)],
            ['id_user' => $siswaBudi->id_user, 'aksi' => "Mengajukan pengembalian alat untuk peminjaman #{$pinjam4->id_peminjaman}", 'waktu' => now()->subHours(2)],
        ];

        foreach ($logs as $log) {
            LogAktivitas::create($log);
        }
    }
}
