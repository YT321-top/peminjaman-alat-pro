<?php

namespace App\Http\Controllers;

use App\Models\Alat;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        if ($user->role === 'admin') {
            $stats = [
                'total_user' => User::count(),
                'total_alat' => Alat::count(),
                'sedang_dipinjam' => Peminjaman::where('status', 'disetujui')->count(),
                'menunggu_persetujuan' => Peminjaman::where('status', 'menunggu')->count(),
            ];

            $ringkasanInventaris = [
                'total_kategori' => Kategori::count(),
                'total_unit' => (int) Alat::sum('jumlah_tersedia'),
                'total_peminjaman' => Peminjaman::count(),
                'total_selesai' => Peminjaman::where('status', 'selesai')->count(),
                'total_denda' => (int) Pengembalian::whereNotNull('id_petugas')->sum('denda'),
                'alat_kritis' => Alat::where('jumlah_tersedia', '<=', 3)->count(),
            ];

            $kategorisAdmin = Kategori::withCount('alat')
                ->withSum('alat', 'jumlah_tersedia')
                ->orderByDesc('alat_count')
                ->orderBy('nama_kategori')
                ->get();

            $logTerbaru = LogAktivitas::with('user')
                ->orderByDesc('waktu')
                ->orderByDesc('id_log')
                ->limit(10)
                ->get();

            $alatStokMenipis = Alat::with('kategori')
                ->where('jumlah_tersedia', '<=', 3)
                ->orderBy('jumlah_tersedia')
                ->orderBy('nama_alat')
                ->limit(6)
                ->get();

            $antreanMenungguAdmin = Peminjaman::with(['peminjam', 'detailPeminjaman.alat'])
                ->where('status', 'menunggu')
                ->orderBy('tanggal_pinjam')
                ->orderBy('id_peminjaman')
                ->limit(5)
                ->get();

            // Two separate aggregate queries prevent stock multiplication across loan rows.
            $stokPerKat = DB::table('alat')
                ->selectRaw('id_kategori, COALESCE(SUM(jumlah_tersedia), 0) as unit_tersedia, COUNT(*) as jenis_alat')
                ->groupBy('id_kategori')
                ->get()
                ->keyBy('id_kategori');

            $pinjamPerKat = DB::table('detail_peminjaman as dp')
                ->join('alat as a', 'a.id_alat', '=', 'dp.id_alat')
                ->selectRaw('a.id_kategori, COALESCE(SUM(dp.jumlah_pinjam), 0) as unit_dipinjam, COUNT(DISTINCT dp.id_peminjaman) as total_transaksi')
                ->groupBy('a.id_kategori')
                ->get()
                ->keyBy('id_kategori');

            $chartLabInventaris = $kategorisAdmin
                ->sortBy('id_kategori')
                ->take(7)
                ->values()
                ->map(function ($kat) use ($stokPerKat, $pinjamPerKat) {
                    $stokRow = $stokPerKat->get($kat->id_kategori);
                    $pinjamRow = $pinjamPerKat->get($kat->id_kategori);

                    $cleanName = preg_replace('/^(Lab|Peralatan)\s+/i', '', (string) $kat->nama_kategori) ?? (string) $kat->nama_kategori;
                    $firstWord = explode(' ', trim($cleanName))[0] ?? $cleanName;
                    $shortLabel = Str::limit($firstWord, 11, '');

                    $jenisAlat = (int) ($stokRow->jenis_alat ?? 0);
                    $totalTransaksi = (int) ($pinjamRow->total_transaksi ?? 0);

                    return [
                        'id_kategori' => $kat->id_kategori,
                        'label' => $shortLabel !== '' ? $shortLabel : Str::limit((string) $kat->nama_kategori, 11, ''),
                        'full_label' => (string) $kat->nama_kategori,
                        'primary' => (int) ($stokRow->unit_tersedia ?? 0),
                        'secondary' => (int) ($pinjamRow->unit_dipinjam ?? 0),
                        'meta' => "{$jenisAlat} jenis alat, {$totalTransaksi} transaksi",
                        'url' => route('admin.alat.index', ['kategori' => $kat->id_kategori]),
                    ];
                })
                ->all();

            $chartAdminMeta = $this->buildBarChartMeta($chartLabInventaris);

            return view('dashboard.admin', compact(
                'stats',
                'ringkasanInventaris',
                'kategorisAdmin',
                'logTerbaru',
                'alatStokMenipis',
                'antreanMenungguAdmin',
                'chartLabInventaris',
                'chartAdminMeta'
            ));
        }

        if ($user->role === 'petugas') {
            $stats = [
                'antrean_menunggu' => Peminjaman::where('status', 'menunggu')->count(),
                'sedang_dipinjam' => Peminjaman::where('status', 'disetujui')->count(),
                'menunggu_verifikasi' => Peminjaman::where('status', 'disetujui')
                    ->whereHas('pengembalian', fn ($q) => $q->whereNull('id_petugas'))
                    ->count(),
                'total_denda_bulan_ini' => (int) Pengembalian::whereNotNull('id_petugas')
                    ->whereDate('tanggal_kembali', '>=', now()->startOfMonth()->toDateString())
                    ->whereDate('tanggal_kembali', '<=', now()->endOfMonth()->toDateString())
                    ->sum('denda'),
            ];

            $ringkasanPetugas = [
                'selesai_bulan_ini' => Pengembalian::whereNotNull('id_petugas')
                    ->whereDate('tanggal_kembali', '>=', now()->startOfMonth()->toDateString())
                    ->whereDate('tanggal_kembali', '<=', now()->endOfMonth()->toDateString())
                    ->count(),
                'total_alat' => Alat::count(),
                'total_unit_tersedia' => (int) Alat::sum('jumlah_tersedia'),
                'total_selesai' => Peminjaman::where('status', 'selesai')->count(),
            ];

            $antreanMenunggu = Peminjaman::with(['peminjam', 'detailPeminjaman.alat'])
                ->where('status', 'menunggu')
                ->orderBy('tanggal_pinjam')
                ->orderBy('id_peminjaman')
                ->limit(8)
                ->get();

            $menungguVerifikasiKembali = Peminjaman::with(['peminjam', 'detailPeminjaman.alat', 'pengembalian'])
                ->where('status', 'disetujui')
                ->whereHas('pengembalian', fn ($q) => $q->whereNull('id_petugas'))
                ->orderBy('tanggal_pinjam')
                ->orderBy('id_peminjaman')
                ->limit(5)
                ->get();

            $sedangDipinjamTerbaru = Peminjaman::with(['peminjam', 'detailPeminjaman.alat'])
                ->where('status', 'disetujui')
                ->orderBy('tanggal_pinjam')
                ->orderBy('id_peminjaman')
                ->limit(5)
                ->get();

            $oldestStart = today()->copy()->subDays(41);
            $todayStr = today()->toDateString();

            $pinjamDateStrings = Peminjaman::whereDate('tanggal_pinjam', '>=', $oldestStart->toDateString())
                ->whereDate('tanggal_pinjam', '<=', $todayStr)
                ->pluck('tanggal_pinjam')
                ->map(fn ($date) => $date->toDateString());

            $kembaliDateStrings = Pengembalian::whereNotNull('id_petugas')
                ->whereDate('tanggal_kembali', '>=', $oldestStart->toDateString())
                ->whereDate('tanggal_kembali', '<=', $todayStr)
                ->pluck('tanggal_kembali')
                ->map(fn ($date) => $date->toDateString());

            $chartMingguanPetugas = [];
            for ($w = 5; $w >= 0; $w--) {
                $end = today()->copy()->subDays($w * 7);
                $start = $end->copy()->subDays(6);
                $startStr = $start->toDateString();
                $endStr = $end->toDateString();

                $masukCount = $pinjamDateStrings->filter(fn ($d) => $d >= $startStr && $d <= $endStr)->count();
                $kembaliCount = $kembaliDateStrings->filter(fn ($d) => $d >= $startStr && $d <= $endStr)->count();

                $chartMingguanPetugas[] = [
                    'label' => $w === 0 ? 'Minggu Ini' : $start->format('d/m'),
                    'full_label' => $start->format('d M') . ' - ' . $end->format('d M Y'),
                    'primary' => $masukCount,
                    'secondary' => $kembaliCount,
                ];
            }

            $chartPetugasMeta = $this->buildBarChartMeta($chartMingguanPetugas);

            return view('dashboard.petugas', compact(
                'stats',
                'ringkasanPetugas',
                'antreanMenunggu',
                'menungguVerifikasiKembali',
                'sedangDipinjamTerbaru',
                'chartMingguanPetugas',
                'chartPetugasMeta'
            ));
        }

        return $this->peminjam();
    }

    /**
     * Compute Y-axis bounds and peak highlight index for paired bento bar charts.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{max_raw: int, y_max: int, y_ticks: array<int, int>, has_data: bool, peak_index: int}
     */
    private function buildBarChartMeta(array $items): array
    {
        $maxRaw = 0;
        $peakIndex = 0;
        $peakScore = -1;

        foreach ($items as $idx => $item) {
            $primary = (int) ($item['primary'] ?? 0);
            $secondary = (int) ($item['secondary'] ?? 0);
            $maxRaw = max($maxRaw, $primary, $secondary);
            $score = $primary + $secondary;

            if ($score >= $peakScore) {
                $peakScore = $score;
                $peakIndex = $idx;
            }
        }

        $yMax = max(4, (int) (ceil($maxRaw / 4) * 4));

        return [
            'max_raw' => $maxRaw,
            'y_max' => $yMax,
            'y_ticks' => [
                $yMax,
                (int) round($yMax * 0.75),
                (int) round($yMax * 0.5),
                (int) round($yMax * 0.25),
                0,
            ],
            'has_data' => $maxRaw > 0,
            'peak_index' => $peakIndex,
        ];
    }

    public function peminjam(): View
    {
        $user = Auth::user();

        $rawCounts = Peminjaman::where('id_user', $user->id_user)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $ringkasan = [
            'sedang_dipinjam' => (int) ($rawCounts['disetujui'] ?? 0),
            'menunggu' => (int) ($rawCounts['menunggu'] ?? 0),
            'selesai' => (int) ($rawCounts['selesai'] ?? 0),
            'ditolak' => (int) ($rawCounts['ditolak'] ?? 0),
            'total_riwayat' => (int) $rawCounts->sum(),
        ];

        $peminjamanAktif = Peminjaman::with('detailPeminjaman.alat')
            ->where('id_user', $user->id_user)
            ->where('status', 'disetujui')
            ->orderBy('tanggal_pinjam')
            ->orderBy('id_peminjaman')
            ->get();

        $namaAlatAktif = $peminjamanAktif
            ->flatMap(fn ($p) => $p->detailPeminjaman->map(fn ($d) => $d->alat?->nama_alat))
            ->filter()
            ->unique()
            ->take(2)
            ->values();

        $ringkasanAktifSubtext = $namaAlatAktif->isNotEmpty()
            ? $namaAlatAktif->implode(', ')
            : 'Belum ada alat yang sedang dipinjam';

        $alatPopuler = Alat::with('kategori')
            ->withCount('detailPeminjaman')
            ->withSum('detailPeminjaman', 'jumlah_pinjam')
            ->orderByDesc('detail_peminjaman_count')
            ->orderByDesc('jumlah_tersedia')
            ->orderBy('nama_alat')
            ->limit(5)
            ->get();

        $totalAlat = Alat::count();
        $totalKategori = Kategori::count();
        $totalUnitTersedia = (int) Alat::sum('jumlah_tersedia');

        $kategoris = Kategori::with(['alat' => fn ($q) => $q->orderByDesc('jumlah_tersedia')->orderBy('nama_alat')])
            ->withCount('alat')
            ->withSum('alat', 'jumlah_tersedia')
            ->orderBy('nama_kategori')
            ->get();

        $preferredNames = [
            'Mikroskop Binokuler',
            'Osiloskop Mini',
            'Kamera DSLR Praktik',
            'Labu Erlenmeyer 250ml',
        ];
        $preferredSpotlights = Alat::with('kategori')
            ->whereIn('nama_alat', $preferredNames)
            ->get()
            ->sortBy(fn ($a) => array_search($a->nama_alat, $preferredNames, true))
            ->values();

        $spotlightAlats = $preferredSpotlights->count() < 4
            ? $preferredSpotlights->concat(
                Alat::with('kategori')
                    ->whereNotIn('id_alat', $preferredSpotlights->pluck('id_alat'))
                    ->orderByDesc('jumlah_tersedia')
                    ->orderBy('nama_alat')
                    ->limit(4 - $preferredSpotlights->count())
                    ->get()
            )->values()
            : $preferredSpotlights->take(4)->values();

        $kategoriUnggulan = Kategori::with(['alat' => fn ($q) => $q->orderByDesc('jumlah_tersedia')->limit(3)])
            ->withCount('alat')
            ->orderByDesc('alat_count')
            ->orderBy('nama_kategori')
            ->first();

        $daftarPinjam = session('daftar_pinjam', []);
        $jumlahDaftarPinjam = is_array($daftarPinjam) ? array_sum(array_map('intval', $daftarPinjam)) : 0;

        return view('dashboard.peminjam', compact(
            'ringkasan',
            'ringkasanAktifSubtext',
            'alatPopuler',
            'totalAlat',
            'totalKategori',
            'totalUnitTersedia',
            'kategoris',
            'spotlightAlats',
            'kategoriUnggulan',
            'daftarPinjam',
            'jumlahDaftarPinjam'
        ));
    }
}
