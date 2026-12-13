<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class GambarProdukService
{
    public function simpanDanOptimasi(UploadedFile $file, ?string $gambarLama = null): string
    {
        if (!extension_loaded('gd')) {
            throw new RuntimeException('Ekstensi PHP GD belum aktif di server.');
        }

        $rawBinary = file_get_contents($file->getRealPath());
        if ($rawBinary === false) {
            throw new RuntimeException('Gagal membaca file gambar produk.');
        }

        $source = @imagecreatefromstring($rawBinary);
        if ($source === false) {
            throw new RuntimeException('Isi file bukan gambar yang valid atau rusak.');
        }

        $source = $this->perbaikiRotasiExif($source, $file);

        $origW = imagesx($source);
        $origH = imagesy($source);

        // Pertahankan rasio aspek asli (maksimal sisi terpanjang 600 px)
        $maxDim = 600;
        if ($origW > $maxDim || $origH > $maxDim) {
            $ratio = min($maxDim / $origW, $maxDim / $origH);
            $newW = max(1, (int) round($origW * $ratio));
            $newH = max(1, (int) round($origH * $ratio));
        } else {
            $newW = $origW;
            $newH = $origH;
        }

        $canvas = imagecreatetruecolor($newW, $newH);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $newW, $newH, $transparent);

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        ob_start();
        if (function_exists('imagewebp')) {
            imagewebp($canvas, null, 82);
            $ext = 'webp';
        } else {
            imagejpeg($canvas, null, 84);
            $ext = 'jpg';
        }
        $binary = ob_get_clean();

        unset($source, $canvas);

        if ($binary === false || $binary === '') {
            throw new RuntimeException('Gagal mengonversi gambar produk ke WebP.');
        }

        $relativePath = sprintf('produk/produk_%d_%s.%s', time(), uniqid(), $ext);
        Storage::disk('public')->put($relativePath, $binary);

        $this->hapusGambar($gambarLama);

        return $relativePath;
    }

    public function hapusGambar(?string $path): void
    {
        if (!empty($path) && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function perbaikiRotasiExif(\GdImage $image, UploadedFile $file): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }

        $mime = strtolower((string) $file->getMimeType());
        if (!in_array($mime, ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $exif = @exif_read_data($file->getRealPath());
        $orientation = $exif['Orientation'] ?? 1;

        return match ($orientation) {
            3 => imagerotate($image, 180, 0) ?: $image,
            6 => imagerotate($image, -90, 0) ?: $image,
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }
}