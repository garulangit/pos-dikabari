<?php

namespace App\Http\Controllers;

use App\Models\Merchant;
use App\Models\RepairTicket;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RepairSettingsController extends Controller
{
    public function index(): RedirectResponse
    {
        return to_route('settings.index', ['tab' => 'repairs']);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'repairs_enabled' => ['required', 'boolean'],
            'repair_slug' => ['sometimes', 'required', 'string', 'between:3,48', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/iD'],
            'repair_prefix' => ['sometimes', 'required', 'string', 'regex:/^[a-z0-9]{1,8}$/iD'],
            'repair_show_logo' => ['sometimes', 'boolean'],
            'repair_phone' => ['nullable', 'string', 'regex:/^(?:\+?62|0)8[0-9]{7,12}$/D'],
            'repair_warranty_days' => ['sometimes', 'required', 'integer', 'between:0,3650'],
            'repair_terms' => ['nullable', 'string', 'max:1000'],
            'repair_labels' => ['sometimes', 'array', 'list', 'size:4'],
            'repair_labels.*' => ['required', 'string', 'max:32', 'distinct:ignore_case'],
            'repair_fields' => ['nullable', 'string', 'max:550'],
            'repair_categories' => ['nullable', 'string', 'max:1600'],
            'repair_message' => ['nullable', 'string', 'max:500', 'regex:/\{tautan\}/'],
        ], [
            'repair_slug.regex' => 'Alamat hanya boleh memakai huruf, angka, dan tanda hubung di antara kata.',
            'repair_prefix.regex' => 'Gunakan 1–8 huruf atau angka untuk awalan tiket.',
            'repair_phone.regex' => 'Gunakan nomor WhatsApp Indonesia, misalnya 081234567890 atau 6281234567890.',
            'repair_message.regex' => 'Sertakan {tautan} agar pelanggan dapat membuka halaman pelacakan.',
        ], [
            'repairs_enabled' => 'pilihan modul servis', 'repair_slug' => 'alamat pelacakan',
            'repair_prefix' => 'awalan tiket', 'repair_show_logo' => 'pilihan logo', 'repair_phone' => 'nomor WhatsApp',
            'repair_warranty_days' => 'masa garansi', 'repair_terms' => 'ketentuan servis',
            'repair_labels' => 'tahap servis', 'repair_labels.*' => 'nama tahap',
            'repair_fields' => 'kolom tambahan', 'repair_categories' => 'jenis barang', 'repair_message' => 'pesan WhatsApp',
        ]);
        if (isset($data['repair_slug'])) {
            $data['repair_slug'] = strtolower($data['repair_slug']);
        }
        if (isset($data['repair_prefix'])) {
            $data['repair_prefix'] = strtoupper($data['repair_prefix']);
        }
        if (isset($data['repair_phone'])) {
            $data['repair_phone'] = preg_replace('/^(?:\+62|0)/', '62', $data['repair_phone']);
        }
        foreach (['repair_fields' => 10, 'repair_categories' => 30] as $key => $limit) {
            if (array_key_exists($key, $data)) {
                $data[$key] = $this->listValues($key, $data[$key], $limit);
            }
        }

        try {
            DB::transaction(function () use ($request, $data) {
                $merchant = Merchant::lockForUpdate()->findOrFail($request->user()->merchant_id);
                $merchant->fill($data);
                if ($merchant->repairs_enabled && ! $merchant->repair_slug) {
                    throw ValidationException::withMessages(['repair_slug' => 'Tentukan alamat pelacakan terlebih dahulu.']);
                }
                $tickets = RepairTicket::forMerchant($merchant->id);
                if ($merchant->isDirty('repair_slug') && $tickets->exists()) {
                    throw ValidationException::withMessages(['repair_slug' => 'Alamat sudah digunakan pada tiket dan tidak bisa diubah.']);
                }
                if (! $merchant->repairs_enabled && $tickets->whereNotIn('status', RepairTicket::TERMINAL)->exists()) {
                    throw ValidationException::withMessages(['repairs_enabled' => 'Selesaikan semua tiket terbuka sebelum menonaktifkan servis.']);
                }
                $merchant->save();
                audit('repair.settings', ['enabled' => $merchant->repairs_enabled, 'fields' => array_keys($merchant->getChanges())]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['repair_slug' => 'Alamat sudah dipakai toko lain. Pilih alamat yang berbeda.']);
        }

        return $this->index()->with('success', 'Pengaturan servis disimpan.');
    }

    // Keep the list order. New tickets use this order when rendering the intake form.
    private function listValues(string $key, ?string $raw, int $limit): array
    {
        $values = preg_split('/\R/u', $raw ?? '');
        $values = array_values(array_filter(array_map('trim', $values), fn ($line) => $line !== ''));
        $label = $key === 'repair_fields' ? 'kolom tambahan' : 'jenis barang';
        if (count($values) > $limit) {
            throw ValidationException::withMessages([$key => "Masukkan maksimal $limit $label."]);
        }
        $seen = [];
        foreach ($values as $value) {
            if (mb_strlen($value) > 50 || isset($seen[mb_strtolower($value)])) {
                throw ValidationException::withMessages([$key => "Setiap $label harus berbeda dan maksimal 50 karakter."]);
            }
            if ($key === 'repair_fields' && (is_numeric($value) || strpbrk($value, '[].') !== false)) {
                throw ValidationException::withMessages([$key => 'Hindari titik, kurung siku, dan nama kolom yang hanya berisi angka.']);
            }
            $seen[mb_strtolower($value)] = true;
        }

        return $values;
    }

    public function storeTechnician(Request $request): RedirectResponse
    {
        return $this->saveTechnician($request, null);
    }

    public function updateTechnician(Request $request, int $id): RedirectResponse
    {
        return $this->saveTechnician($request, $id);
    }

    private function saveTechnician(Request $request, ?int $id): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'active' => [$id ? 'required' : 'prohibited', 'boolean'],
        ]);
        try {
            DB::transaction(function () use ($request, $id, $data) {
                $merchant = Merchant::lockForUpdate()->findOrFail($request->user()->merchant_id);
                abort_unless($merchant->repairs_enabled, 404);
                $technician = $id === null
                    ? $merchant->technicians()->make(['active' => true])
                    : $merchant->technicians()->lockForUpdate()->findOrFail($id);
                $technician->fill($data)->save();
                audit($id === null ? 'technician.create' : 'technician.update',
                    ['technician' => $technician->id, 'active' => $technician->active]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Nama teknisi sudah terdaftar di toko ini.']);
        }

        return redirect(route('settings.index', ['tab' => 'repairs']).'#teknisi')->with('success', 'Data teknisi disimpan.');
    }
}
