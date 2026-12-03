<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class Uploads
{
    /**
     * Simpan file baru dan hapus file lama. Tanpa file baru, path lama dikembalikan apa adanya.
     * Disk "public" untuk gambar tampil umum, "local" (privat) untuk bukti pembayaran.
     */
    public static function replace(?UploadedFile $file, ?string $old, string $dir, string $disk = 'public'): ?string
    {
        if (! $file) {
            return $old;
        }

        if ($old) {
            Storage::disk($disk)->delete($old);
        }

        return $file->store($dir, $disk);
    }
}
