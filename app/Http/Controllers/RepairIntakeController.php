<?php

namespace App\Http\Controllers;

use App\Models\RepairCustomer;
use App\Models\RepairTechnician;
use App\Models\RepairTicket;
use App\Services\MerchantImage;
use App\Services\RepairWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class RepairIntakeController extends Controller
{
    public function customers(Request $request): View
    {
        $merchantId = $request->user()->merchant_id;
        $query = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '';
        $customers = RepairCustomer::forMerchant($merchantId)
            ->withCount(['tickets' => fn ($tickets) => $tickets->forMerchant($merchantId)]);
        if ($query !== '') {
            $phone = preg_replace('/[^0-9]/', '', $query);
            $customers->where(function ($search) use ($query, $phone) {
                $search->whereLike('name', '%'.$query.'%');
                if ($phone !== '') {
                    $search->orWhereLike('phone', '%'.preg_replace('/^08/', '628', $phone).'%');
                }
            });
        }

        return view('repairs.customers', [
            'customers' => $customers->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
            'query' => $query,
        ]);
    }

    public function customer(Request $request, int $id): View
    {
        $merchantId = $request->user()->merchant_id;
        $customer = RepairCustomer::forMerchant($merchantId)->findOrFail($id);

        return view('repairs.customer', [
            'customer' => $customer,
            'tickets' => $customer->tickets()->forMerchant($merchantId)->latest('id')->paginate(15),
        ]);
    }

    public function create(Request $request): View
    {
        $merchant = $request->user()->merchant;
        $customer = $match = null;
        if ($request->has('customer')) {
            $request->validate(['customer' => ['integer', 'min:1']]);
            $customer = RepairCustomer::forMerchant($merchant->id)->findOrFail($request->integer('customer'));
        } elseif (is_numeric(old('customer_id'))) {
            $customer = RepairCustomer::forMerchant($merchant->id)->find((int) old('customer_id'));
        } elseif (is_string(old('phone'))) {
            $match = RepairCustomer::forMerchant($merchant->id)->where('phone', old('phone'))->first();
        }

        return view('repairs.create', [
            'customer' => $customer,
            'match' => $match,
            'merchant' => $merchant,
            'technicians' => RepairTechnician::forMerchant($merchant->id)->where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function photo(Request $request, int $id): StreamedResponse
    {
        $merchantId = $request->user()->merchant_id;
        $ticket = RepairTicket::forMerchant($merchantId)->findOrFail($id);
        $photo = $ticket->photo;
        abort_unless($photo && dirname($photo) === "repairs/{$merchantId}" && Storage::disk('local')->exists($photo), 404);

        return Storage::disk('local')->response($photo, 'penerimaan.jpg', [
            'Cache-Control' => 'private, no-store', 'Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $data = $this->validated($request);
        // The same intake may be retried with another display action (print/share).
        $image = $request->file('image');
        $hash = hash('sha256', json_encode([Arr::except($data, ['image', 'intent']),
            $image ? hash_file('sha256', $image->getRealPath()) : null], JSON_THROW_ON_ERROR));
        $photo = $image ? MerchantImage::store($image, $actor->merchant_id, repair: true) : null;
        try {
            $ticket = DB::transaction(function () use ($actor, $data, $hash, $photo) {
                $merchant = RepairWorkflow::lockMerchant($actor);

                $previous = RepairTicket::forMerchant($merchant->id)->where('intake_key', $data['intake_key'])->first();
                if ($previous) {
                    if ($previous->user_id !== $actor->id || ! hash_equals((string) $previous->intake_hash, $hash)) {
                        throw ValidationException::withMessages(['intake_key' => 'Formulir sudah dipakai. Periksa daftar tiket sebelum membuka formulir baru.']);
                    }

                    return $previous;
                }

                if (array_diff(array_keys($data['extra'] ?? []), $merchant->repair_fields ?? [])) {
                    throw ValidationException::withMessages(['extra' => 'Kolom tambahan berubah. Periksa kembali data barang.']);
                }
                if (isset($data['technician_id'])) {
                    RepairTechnician::forMerchant($merchant->id)->where('active', true)->lockForUpdate()->findOrFail($data['technician_id']);
                }
                if (isset($data['customer_id'])) {
                    $customer = RepairCustomer::forMerchant($merchant->id)->findOrFail($data['customer_id']);
                } else {
                    if (RepairCustomer::forMerchant($merchant->id)->where('phone', $data['phone'])->exists()) {
                        throw ValidationException::withMessages(['phone' => 'Nomor WhatsApp sudah terdaftar. Pilih pelanggan tersebut atau periksa kembali nomornya.']);
                    }
                    $customer = RepairCustomer::create(['merchant_id' => $merchant->id] + Arr::only($data, ['name', 'phone', 'address']));
                }

                $ticket = RepairTicket::create([
                    'merchant_id' => $merchant->id,
                    'user_id' => $actor->id,
                    'customer_id' => $customer->id,
                    'intake_hash' => $hash,
                    'number' => ($merchant->repair_prefix ?: 'SRV').'-'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
                    'token' => Str::random(48),
                    'photo' => $photo,
                    'status' => 'received',
                    'warranty_days' => $data['warranty_days'] ?? $merchant->repair_warranty_days ?? 0,
                    'extra' => array_filter($data['extra'] ?? [], 'filled'),
                ] + Arr::only($data, [
                    'intake_key', 'device', 'brand', 'model', 'serial', 'complaint', 'condition', 'accessories',
                    'technician_id', 'priority', 'expected_date', 'public_note', 'internal_note',
                ]));
                $ticket->record('received', $ticket->public_note);
                audit('repair.received', ['ticket_id' => $ticket->id]);

                return $ticket;
            }, 3);
        } finally {
            // Failed writes and duplicate deliveries must not leave private images behind.
            if ($photo && ($ticket->photo ?? null) !== $photo) {
                Storage::disk('local')->delete($photo);
            }
        }

        return match ($data['intent'] ?? 'save') {
            'print' => to_route('repairs.print', $ticket->id),
            'share' => to_route('repairs.show', ['id' => $ticket->id, 'share' => 1]),
            default => to_route('repairs.show', $ticket->id)->with('success', 'Tiket tersimpan. Tambahkan biaya pemeriksaan di penawaran dan catat uang muka jika sudah diterima.'),
        };
    }

    private function validated(Request $request): array
    {
        if (is_string($phone = $request->input('phone'))) {
            $digits = preg_replace('/[ ()-]/', '', $phone);
            $request->merge(['phone' => preg_replace('/^(?:\+?62|0)?(?=8)/', '62', $digits)]);
        }
        $existing = $request->filled('customer_id');

        return $request->validate([
            'intake_key' => ['required', 'uuid'],
            'intent' => ['sometimes', 'in:save,print,share'],
            'customer_id' => ['nullable', 'integer', 'min:1'],
            'name' => [Rule::excludeIf($existing), 'required', 'string', 'max:100'],
            'phone' => [Rule::excludeIf($existing), 'required', 'string', 'regex:/^628[1-9][0-9]{6,11}$/D'],
            'address' => [Rule::excludeIf($existing), 'nullable', 'string', 'max:500'],
            'device' => ['required', 'string', 'max:80'],
            'brand' => ['nullable', 'string', 'max:80'],
            'model' => ['nullable', 'string', 'max:100'],
            'serial' => ['nullable', 'string', 'max:100'],
            'complaint' => ['required', 'string', 'max:1000'],
            'condition' => ['nullable', 'string', 'max:500'],
            'accessories' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'file', 'max:2048', 'mimes:jpeg,jpg,png,webp', 'dimensions:max_width=3000,max_height=3000'],
            'technician_id' => ['nullable', 'integer', 'min:1'],
            'priority' => ['sometimes', 'boolean'],
            'expected_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'warranty_days' => ['nullable', 'integer', 'between:0,3650'],
            'public_note' => ['nullable', 'string', 'max:500'],
            'internal_note' => ['nullable', 'string', 'max:1000'],
            'extra' => ['sometimes', 'array', 'max:10'],
            'extra.*' => ['nullable', 'string', 'max:200'],
        ], [
            'phone.regex' => 'Gunakan nomor WhatsApp Indonesia, misalnya 081234567890.',
            'image.*' => 'Gunakan foto JPG, PNG, atau WebP hingga 2 MB dan 3.000 × 3.000 piksel.',
            'expected_date.after_or_equal' => 'Estimasi selesai paling awal hari ini.',
            'extra.*.*' => 'Isi setiap kolom tambahan dengan teks maksimal 200 karakter.',
        ], [
            'intake_key' => 'kode formulir', 'name' => 'nama pelanggan', 'phone' => 'nomor WhatsApp',
            'address' => 'alamat', 'device' => 'jenis barang', 'brand' => 'merek', 'model' => 'model',
            'serial' => 'nomor seri', 'complaint' => 'keluhan', 'condition' => 'kondisi barang',
            'accessories' => 'kelengkapan', 'technician_id' => 'teknisi', 'priority' => 'prioritas',
            'expected_date' => 'estimasi selesai', 'warranty_days' => 'masa garansi',
            'public_note' => 'catatan pelanggan', 'internal_note' => 'catatan internal',
        ]);
    }
}
