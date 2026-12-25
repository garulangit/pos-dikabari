<?php

namespace App\Http\Controllers;

use App\Services\Sales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class QrisController extends Controller
{
    public function show(Request $request): StreamedResponse
    {
        $merchant = $request->user()->merchant;
        $path = $merchant->qris_image;
        abort_unless($path && self::belongsTo($path, $merchant->id) && Storage::disk('local')->exists($path), 404);
        abort_if($request->has('v') && $request->query('v') !== hash('sha256', $path), 404);

        return Storage::disk('local')->response($path, 'qris.png', [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request, Sales $sales): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'remove_qris' => ['sometimes', 'in:1'],
            'qris' => ['required_without:remove_qris', 'prohibits:remove_qris', 'file', 'max:2048', 'mimes:png,jpg,jpeg',
                'dimensions:min_width=192,min_height=192,max_width=2048,max_height=2048'],
        ], [
            'qris.prohibits' => 'Pilih unggah atau hapus QRIS saja.',
            'qris.*' => 'Pilih gambar QRIS PNG atau JPG maksimal 2 MB dengan panjang dan lebar 192–2.048 piksel.',
        ]);

        $actor = $request->user();
        $path = $request->hasFile('qris') ? $this->store($request->file('qris'), $actor->merchant_id) : null;
        try {
            $old = DB::transaction(function () use ($sales, $actor, $path) {
                $merchant = $sales->lockAccount($actor);
                $previous = $merchant->qris_image;
                $merchant->update(['qris_image' => $path]);
                audit('business.qris', ['operation' => $path ? 'upload' : 'remove']);

                return $previous;
            }, 3);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
        if ($old && self::belongsTo($old, $actor->merchant_id)) {
            Storage::disk('local')->delete($old);
        }

        return to_route('settings.index', ['tab' => 'business'])->with('success', $path
            ? 'QRIS tersimpan. Periksa nama penerima dengan pemindaian dan muat ulang halaman kasir.'
            : 'Gambar QRIS dihapus. Muat ulang halaman kasir.');
    }

    private static function belongsTo(string $path, int $merchantId): bool
    {
        return dirname($path) === "qris/$merchantId" && str_ends_with($path, '.png')
            && Str::isUuid(basename($path, '.png'));
    }

    private function store(UploadedFile $file, int $merchantId): string
    {
        $source = @imagecreatefromstring($file->get());
        if (! $source) {
            throw ValidationException::withMessages(['qris' => 'Gambar QRIS tidak terbaca.']);
        }

        // Flatten transparency onto white and keep the original pixels sharp.
        $width = imagesx($source);
        $height = imagesy($source);
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);
        ob_start();
        $encoded = imagepng($canvas);
        $bytes = ob_get_clean();
        $path = "qris/$merchantId/".Str::uuid().'.png';
        if (! $encoded || ! $bytes || ! Storage::disk('local')->put($path, $bytes)) {
            throw ValidationException::withMessages(['qris' => 'QRIS gagal disimpan. Coba lagi.']);
        }

        return $path;
    }
}
