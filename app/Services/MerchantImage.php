<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class MerchantImage
{
    // Called only after merchant and image access checks. Older products need no backfill.
    public static function thumbnail(string $path): string
    {
        $disk = Storage::disk('local');
        $target = 'thumbnails/'.$path;
        if ($disk->exists($target)) {
            return $target;
        }
        $image = @imagecreatefromjpeg($disk->path($path));
        if (! $image || imagesx($image) <= 320) {
            return $path;
        }
        $small = imagescale($image, 320);
        if (! $small) {
            return $path;
        }
        ob_start();
        $ok = imagejpeg($small, null, 82);
        $bytes = ob_get_clean();
        $tmp = $target.'.'.Str::uuid();
        if ($ok && $bytes && $disk->put($tmp, $bytes) && $disk->move($tmp, $target)) {
            return $target;
        }
        $disk->delete($tmp);

        return $path;
    }

    /** Input must pass the controller's dimensions, size and MIME rules before decoding. */
    public static function store(UploadedFile $file, int $merchantId, bool $logo = false, bool $repair = false): string
    {
        $field = $logo ? 'logo' : 'image';
        // Drop all source metadata and any bytes appended to a valid image.
        $source = @imagecreatefromstring($file->get());
        if (! $source) {
            throw ValidationException::withMessages([$field => 'Gambar rusak atau tidak dapat dibaca.']);
        }
        $scale = min(1, 800 / max(imagesx($source), imagesy($source)));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));
        $thumb = imagecreatetruecolor($width, $height);
        imagefill($thumb, 0, 0, imagecolorallocate($thumb, 255, 255, 255));
        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        ob_start();
        $ok = imagejpeg($thumb, null, 85);
        $bytes = ob_get_clean();
        $folder = $repair ? 'repairs' : ($logo ? 'logos' : 'products');
        $path = $folder."/{$merchantId}/".Str::uuid().'.jpg';
        if (! $ok || ! $bytes || ! Storage::disk('local')->put($path, $bytes)) {
            throw ValidationException::withMessages([$field => 'Gambar gagal disimpan. Coba lagi.']);
        }

        return $path;
    }
}
