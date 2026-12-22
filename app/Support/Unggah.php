<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class Unggah
{
    public static function disk(): string
    {
        return strtolower((string) env('UPLOAD_DISK', 'public')) === 's3'
            ? 's3'
            : 'uploads_lokal';
    }

    public static function simpan(UploadedFile $file, string $folder): string
    {
        $folder = trim(str_replace(['\\', '..'], ['/', ''], $folder), '/');
        $nama = $file->hashName();
        $path = $folder.'/'.$nama;

        Storage::disk(self::disk())->putFileAs($folder, $file, $nama);

        if (self::disk() === 'uploads_lokal') {
            return '/uploads/'.$path;
        }

        $base = rtrim((string) env('AWS_URL'), '/');
        return $base !== '' ? $base.'/'.$path : Storage::disk('s3')->url($path);
    }

    public static function hapus(?string $url): void
    {
        if (! is_string($url) || trim($url) === '') {
            return;
        }

        $disk = self::disk();
        $path = null;

        if ($disk === 'uploads_lokal' && str_starts_with($url, '/uploads/')) {
            $path = substr($url, strlen('/uploads/'));
        } elseif ($disk === 's3') {
            $base = rtrim((string) env('AWS_URL'), '/');
            if ($base !== '' && str_starts_with($url, $base.'/')) {
                $path = substr($url, strlen($base.'/'));
            } elseif (filter_var($url, FILTER_VALIDATE_URL)) {
                $parsed = parse_url($url);
                $path = isset($parsed['path']) ? ltrim((string) $parsed['path'], '/') : null;
            }
        }

        if ($path !== null && $path !== '') {
            Storage::disk($disk)->delete($path);
        }
    }
}
