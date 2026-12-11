<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Penyimpanan foto (bukti laporan & foto profil).
 *
 * Berkas disimpan di disk "public" tetapi tidak dibuka lewat symlink.
 * Akses selalu melalui route yang memeriksa izin pengguna.
 */
class Foto
{
    /**
     * Nama disk penyimpanan foto (lihat config/lapor.php).
     */
    public static function disk(): string
    {
        return (string) config('lapor.foto_disk', 'public');
    }

    public static function simpan(UploadedFile $file, string $folder): string
    {
        return $file->store($folder, self::disk());
    }

    public static function hapus(?string $path): void
    {
        if (! $path) {
            return;
        }

        if (Storage::disk(self::disk())->exists($path)) {
            Storage::disk(self::disk())->delete($path);
        }
    }

    public static function ada(?string $path): bool
    {
        return (bool) $path && Storage::disk(self::disk())->exists($path);
    }
}
