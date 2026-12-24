<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\User;
use App\Support\PencatatLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class LogController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
            'trx_dari' => ['nullable', 'date'],
            'trx_sampai' => ['nullable', 'date'],
            'kategori' => ['nullable', 'in:audit,keamanan,error,performa,infra'],
            'level' => ['nullable', 'in:info,warning,error,critical'],
        ]);

        $zona = 'Asia/Jakarta';
        $zonaDb = config('app.timezone');

        $query = LogAktivitas::with('user');

        // Tab kategori
        if ($kategori = $request->query('kategori')) {
            $query->where('kategori', $kategori);
        }

        if ($level = $request->query('level')) {
            $query->where('level', $level);
        }

        // Pencarian: referensi, keterangan, event, request ID, IP, nama atau email pengguna
        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('keterangan', 'like', "%{$q}%")
                    ->orWhere('referensi', 'like', "%{$q}%")
                    ->orWhere('event', 'like', "%{$q}%")
                    ->orWhere('request_id', $q)
                    ->orWhere('ip', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($u) use ($q) {
                        $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%");
                    });
            });
        }

        if ($tipe = $request->query('tipe')) {
            $query->where('tipe', $tipe);
        }

        if ($aksi = $request->query('aksi')) {
            $query->where('aksi', $aksi);
        }

        if ($pengguna = $request->query('pengguna')) {
            $query->where('user_id', $pengguna);
        }

        // Filter "Tanggal" memakai jam WIB
        if ($dari = $request->query('dari')) {
            $query->where('created_at', '>=', Carbon::parse($dari, $zona)->startOfDay()->setTimezone($zonaDb));
        }

        if ($sampai = $request->query('sampai')) {
            $query->where('created_at', '<=', Carbon::parse($sampai, $zona)->endOfDay()->setTimezone($zonaDb));
        }

        if ($trxDari = $request->query('trx_dari')) {
            $query->whereDate('tgl_transaksi', '>=', $trxDari);
        }

        if ($trxSampai = $request->query('trx_sampai')) {
            $query->whereDate('tgl_transaksi', '<=', $trxSampai);
        }

        // Kartu ringkasan: mengikuti semua filter di atas, dihitung sebelum pengurutan
        $hitung = (clone $query)->toBase()->selectRaw(
            "count(*) as total,
             coalesce(sum(level = 'warning'), 0) as warning,
             coalesce(sum(level = 'error'), 0) as error,
             coalesce(sum(level = 'critical'), 0) as critical"
        )->first();

        $ringkasan = [
            'total' => (int) $hitung->total,
            'warning' => (int) $hitung->warning,
            'error' => (int) $hitung->error,
            'critical' => (int) $hitung->critical,
        ];

        // Pengurutan: klik judul kolom
        $urut = $request->query('urut');
        $arah = $request->query('arah') === 'asc' ? 'asc' : 'desc';
        $kolomUrut = [
            'referensi' => 'referensi',
            'tgl_transaksi' => 'tgl_transaksi',
            'aksi' => 'aksi',
            'tipe' => 'tipe',
            'level' => 'level',
            'kategori' => 'kategori',
            'tanggal' => 'created_at',
        ];

        if ($urut === 'pengguna') {
            $query->orderBy(
                User::select('name')->whereColumn('users.id', 'log_aktivitas.user_id')->limit(1),
                $arah
            );
        } elseif (isset($kolomUrut[$urut])) {
            $query->orderBy($kolomUrut[$urut], $arah);
        }

        $query->orderByDesc('id');

        $logs = $query->paginate(10)->withQueryString();

        // Pilihan untuk dropdown filter
        $daftarTipe = LogAktivitas::select('tipe')->whereNotNull('tipe')->distinct()->pluck('tipe')
            ->mapWithKeys(fn ($t) => [$t => PencatatLog::NAMA_TIPE[$t] ?? $t])
            ->sort()
            ->all();

        $daftarPengguna = User::whereIn('id', LogAktivitas::select('user_id')->whereNotNull('user_id'))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        return view('owner.log.index', compact('logs', 'daftarTipe', 'daftarPengguna', 'ringkasan'));
    }
}