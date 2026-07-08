<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alternatif;
use App\Models\HasilPerhitungan;
use App\Models\Kriteria;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        $years = HasilPerhitungan::distinct()->pluck('tahun')->sortDesc()->toArray();
        
        // Default to the latest year available, or current year if no data exists
        $defaultYear = !empty($years) ? $years[0] : date('Y');
        $tahun = $request->query('tahun', $defaultYear);

        // If requested year is not in available years, force default to latest
        if (!empty($years) && !in_array($tahun, $years)) {
            $tahun = $years[0];
        }

        $topProdi = HasilPerhitungan::join('tb_alternatif', 'tb_hasil_perhitungan.id_alternatif', '=', 'tb_alternatif.id_alternatif')
            ->join('tb_mahasiswa', 'tb_alternatif.nim', '=', 'tb_mahasiswa.nim')
            ->select('tb_mahasiswa.prodi', \DB::raw('count(*) as total'))
            ->where('tb_hasil_perhitungan.status', 'Penerima')
            ->where('tb_hasil_perhitungan.tahun', $tahun)
            ->whereNotNull('tb_mahasiswa.prodi')
            ->where('tb_mahasiswa.prodi', '!=', '')
            ->groupBy('tb_mahasiswa.prodi')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $penerimaCount = HasilPerhitungan::where('status', 'Penerima')->where('tahun', $tahun)->count();
        $tidakPenerimaCount = HasilPerhitungan::where('status', 'Bukan Penerima')->where('tahun', $tahun)->count();

        $jurusanStats = \App\Models\Mahasiswa::select('jurusan', \DB::raw('count(*) as total'))
            ->whereNotNull('jurusan')
            ->groupBy('jurusan')
            ->get();

        return view('admin.dashboard.index', [
            'totalPendaftar' => Alternatif::where('tahun', $tahun)->count(),
            'totalPenerima' => $penerimaCount,
            'totalKriteria' => Kriteria::count(),
            'tahun' => $tahun,
            'years' => $years,
            
            'topProdiLabels' => $topProdi->pluck('prodi')->values(),
            'topProdiValues' => $topProdi->pluck('total')->values(),

            'distributionLabels' => ['Penerima', 'Bukan Penerima'],
            'distributionValues' => ($penerimaCount > 0 || $tidakPenerimaCount > 0) ? [$penerimaCount, $tidakPenerimaCount] : null,

            'jurusanLabels' => $jurusanStats->pluck('jurusan')->values(),
            'jurusanValues' => $jurusanStats->pluck('total')->values(),
        ]);
    }
}
