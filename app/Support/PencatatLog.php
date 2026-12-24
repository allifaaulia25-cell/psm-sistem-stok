<?php

namespace App\Support;

use App\Models\BahanBaku;
use App\Models\LogAktivitas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PencatatLog
{
    public const NAMA_TIPE = [
        'suppliers' => 'Supplier',
        'kualitas' => 'Kualitas',
        'bahan_baku' => 'Bahan Baku',
        'barang_masuk' => 'Barang Masuk',
        'stok_awal' => 'Stok Awal',
        'rusak' => 'Barang Rusak',
        'selisih_kurang' => 'Selisih Kurang',
        'selisih_lebih' => 'Selisih Lebih',
        'penyesuaian_stok' => 'Penyesuaian Stok',
        'voucher' => 'Voucher',
        'users' => 'Akun',
    ];

    private const KOLOM_TANGGAL = ['tanggal', 'tanggal_ambil', 'tanggal_datang'];

    public static function catat(string $aksi, Model $model): void
    {
        if ($model instanceof LogAktivitas || app()->runningInConsole()) {
            return;
        }

        $lama = null;
        $baru = null;

        if ($aksi === 'create') {
            $baru = self::bersihkan($model, $model->getAttributes());
        } elseif ($aksi === 'update') {
            $baru = self::bersihkan($model, $model->getChanges());

            if (! $baru) {
                return; 
            }

            $lama = array_intersect_key($model->getOriginal(), $baru);
        } else {
            $lama = self::bersihkan($model, $model->getOriginal());
        }

        $kata = ['create' => 'Menambah', 'update' => 'Mengubah', 'delete' => 'Menghapus'][$aksi];
        $label = self::label($model);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'modul' => $model->getTable(),
            'tipe' => self::tipe($model),
            'aksi' => $aksi,
            'objek_id' => $model->getKey(),
            'referensi' => $label,
            'tgl_transaksi' => self::tanggalTransaksi($model),
            'keterangan' => "{$kata} {$label}",
            'data_lama' => $lama,
            'data_baru' => $baru,
            'ip' => request()->ip(),
        ]);
    }

    private static function tipe(Model $model): string
    {
        if ($model->getTable() === 'penyesuaian_stok' && $model->getAttribute('jenis')) {
            return (string) $model->getAttribute('jenis');
        }

        return $model->getTable();
    }

    private static function label(Model $model): string
    {
        if (method_exists($model, 'labelLog')) {
            return $model->labelLog();
        }

        $nama = self::NAMA_TIPE[self::tipe($model)] ?? Str::headline(class_basename($model));

        if ($model->getAttribute('bahan_baku_id')) {
            $bahan = BahanBaku::find($model->getAttribute('bahan_baku_id'));
            $qty = $model->getAttribute('qty');

            $teks = $nama . ($qty !== null ? " {$qty}" : '');

            if ($bahan) {
                $teks .= " · {$bahan->kode_barang} ({$bahan->panjang} × {$bahan->lebar})";
            }

            return $teks;
        }

        return $nama . ' #' . $model->getKey();
    }

    private static function tanggalTransaksi(Model $model): ?string
    {
        foreach (self::KOLOM_TANGGAL as $kolom) {
            $nilai = $model->getAttributes()[$kolom] ?? null;

            if ($nilai) {
                try {
                    return Carbon::parse($nilai)->toDateString();
                } catch (\Throwable $e) {
                    return null;
                }
            }
        }

        return null;
    }

    private static function bersihkan(Model $model, array $data): array
    {
        $khusus = (fn () => property_exists($this, 'logKecuali') ? $this->logKecuali : [])->call($model);

        $dibuang = array_merge(
            $model->getHidden(),
            ['password', 'remember_token', 'created_at', 'updated_at'],
            $khusus
        );

        return array_diff_key($data, array_flip($dibuang));
    }
}