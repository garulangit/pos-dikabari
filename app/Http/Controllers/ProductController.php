<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Services\MerchantImage;
use App\Services\Reservations;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $merchantId = $request->user()->merchant_id;
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'kind' => ['nullable', Rule::in(array_keys(Product::KINDS))],
            'category' => ['nullable', 'string', 'max:60'],
            'status' => ['nullable', 'in:active,inactive,unavailable,archived'],
        ]);
        $products = Product::forMerchant($merchantId);
        if (filled($filters['q'] ?? null)) {
            $term = '%'.$filters['q'].'%';
            $products->where(function ($query) use ($term) {
                $query->whereLike('name', $term)->orWhereLike('sku', $term)->orWhereLike('barcode', $term);
            });
        }
        if (filled($filters['kind'] ?? null)) {
            $products->where('kind', $filters['kind']);
        }
        if (filled($filters['category'] ?? null)) {
            $products->where('category', $filters['category']);
        }
        $status = $filters['status'] ?? '';
        if ($status === 'archived') {
            $products->whereNotNull('archived_at');
        } else {
            $products->whereNull('archived_at');
            match ($status) {
                'active' => $products->where('active', true)->where('available', true),
                'inactive' => $products->where('active', false),
                'unavailable' => $products->where('active', true)->where('available', false),
                default => null,
            };
        }

        return view('products.index', [
            'products' => $products->orderBy('name')->orderBy('id')->paginate(16)->withQueryString(),
            'categories' => $this->categories($merchantId),
            'filters' => $filters,
        ]);
    }

    public function image(Request $request, int $id): StreamedResponse
    {
        $product = Product::forMerchant($request->user()->merchant_id)->findOrFail($id);
        abort_if($request->user()->role === 'cashier' && (! $product->active || ! $product->available || $product->archived_at), 404);
        abort_unless($product->image && str_starts_with($product->image, "products/{$product->merchant_id}/") && Storage::disk('local')->exists($product->image), 404);

        $path = $request->boolean('thumbnail') ? MerchantImage::thumbnail($product->image) : $product->image;

        return Storage::disk('local')->response($path, 'produk.jpg', [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new Product([
            'active' => true, 'available' => true, 'track_stock' => false, 'low_stock_threshold' => 5,
        ]));
    }

    public function edit(Request $request, int $id): View
    {
        $product = Product::forMerchant($request->user()->merchant_id)->whereNull('archived_at')->findOrFail($id);

        return $this->form($request, $product);
    }

    private function form(Request $request, Product $product): View
    {
        return view('products.form', [
            'product' => $product,
            'categories' => $this->categories($request->user()->merchant_id),
        ]);
    }

    private function categories(int $merchantId)
    {
        return Product::forMerchant($merchantId)->whereNull('archived_at')->distinct()->orderBy('category')->limit(200)->pluck('category');
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Product);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $product = Product::forMerchant($request->user()->merchant_id)->whereNull('archived_at')->findOrFail($id);

        return $this->save($request, $product);
    }

    private function save(Request $request, Product $product): RedirectResponse
    {
        $merchantId = $request->user()->merchant_id;
        $data = $this->validated($request, $product);
        $photo = $request->hasFile('image') ? MerchantImage::store($request->file('image'), $merchantId) : null;

        try {
            $obsolete = DB::transaction(function () use ($request, $merchantId, $product, $data, $photo) {
                $creating = ! $product->exists;
                $row = $creating ? new Product(['merchant_id' => $merchantId])
                    : Product::forMerchant($merchantId)->whereNull('archived_at')->lockForUpdate()->findOrFail($product->id);

                if (! $creating && $request->has('revision') && $request->input('revision') !== $row->revision()) {
                    throw ValidationException::withMessages(['revision' => 'Item telah diubah. Muat ulang sebelum menyimpan.']);
                }
                // Even with zero stock a prior tracked sale can be refunded later.
                if (! $creating && $row->kind !== 'service' && $data['kind'] === 'service'
                    && ($row->stock !== 0 || $row->movements()->where('merchant_id', $merchantId)->exists())) {
                    throw ValidationException::withMessages(['kind' => 'Barang dengan riwayat stok tidak dapat diubah menjadi jasa. Buat jasa baru.']);
                }
                $obsolete = null;
                if ($photo || $request->boolean('remove_image')) {
                    $obsolete = $row->image;
                    $row->image = $photo;
                }
                if (! $creating && $row->track_stock && ! $data['track_stock'] && $row->stock !== 0) {
                    throw ValidationException::withMessages(['track_stock' => 'Sesuaikan stok menjadi nol sebelum menonaktifkan pelacakan.']);
                }
                $row->fill($data);
                if (! $creating && $row->isDirty(['active', 'available', 'name', 'price', 'track_stock', 'kind', 'variants', 'modifiers', 'flexible_price']) && isset(Reservations::quantities($merchantId)[$row->id])) {
                    throw ValidationException::withMessages(['price' => 'Item masih terikat penawaran servis yang disetujui.']);
                }
                // Editing metadata never overwrites stock changed by a concurrent sale.
                if ($creating) {
                    $row->stock = $row->track_stock ? $request->integer('stock') : 0;
                }
                $row->save();
                if ($creating && $row->stock !== 0) {
                    StockMovement::create([
                        'merchant_id' => $merchantId, 'product_id' => $row->id,
                        'user_id' => $request->user()->id, 'type' => 'initial',
                        'quantity' => $row->stock, 'balance' => $row->stock, 'note' => 'Stok awal',
                    ]);
                }
                audit($creating ? 'product.created' : 'product.updated', ['product_id' => $row->id]);

                return $obsolete;
            }, 3);
        } catch (Throwable $e) {
            if ($photo) {
                Storage::disk('local')->delete($photo);
            }
            if ($e instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['sku' => 'SKU atau kode batang sudah dipakai produk lain.']);
            }
            throw $e;
        }
        if ($obsolete && str_starts_with($obsolete, "products/{$merchantId}/")) {
            Storage::disk('local')->delete([$obsolete, 'thumbnails/'.$obsolete]);
        }

        return to_route('products.index')->with('success', 'Item berhasil disimpan.');
    }

    private function validated(Request $request, Product $product): array
    {
        $merchantId = $request->user()->merchant_id;
        if (is_string($request->input('sku'))) {
            $request->merge(['sku' => Str::upper($request->input('sku'))]);
        }
        $unique = fn (string $field) => Rule::unique('products', $field)->where('merchant_id', $merchantId)->ignore($product);
        $data = $request->validate([
            'kind' => ['sometimes', 'required', Rule::in(array_keys(Product::KINDS))],
            'flexible_price' => ['sometimes', 'boolean'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'file', 'max:2048', 'mimes:jpeg,jpg,png,webp', 'dimensions:max_width=3000,max_height=3000'],
            'remove_image' => ['sometimes', 'boolean'],
            'category' => ['required', 'string', 'max:60'],
            'price' => ['required', 'integer', 'between:1,999999999'],
            'cost' => ['required', 'integer', 'between:0,999999999'],
            'sku' => ['nullable', 'string', 'max:60', $unique('sku')],
            'barcode' => ['nullable', 'string', 'max:60', $unique('barcode')],
            'active' => ['required', 'boolean'],
            'available' => ['required', 'boolean'],
            'track_stock' => [Rule::requiredIf($request->input('kind', $product->kind) !== 'service'), 'boolean'],
            'low_stock_threshold' => ['nullable', 'integer', 'between:0,999999999'],
            'stock' => [$product->exists ? 'prohibited' : 'nullable', 'integer', 'between:0,999999999'],
            'variants' => ['sometimes', 'array', 'list', 'max:12'],
            'variants.*' => ['array:name,price'],
            'variants.*.name' => ['required', 'string', 'max:40', 'distinct:ignore_case'],
            'variants.*.price' => ['required', 'integer', 'between:0,9999999'],
            'modifiers' => ['sometimes', 'array', 'list', 'max:8'],
            'modifiers.*' => ['array:name,multiple,options'],
            'modifiers.*.name' => ['required', 'string', 'max:40', 'distinct:ignore_case'],
            'modifiers.*.multiple' => ['required', 'boolean'],
            'modifiers.*.options' => ['required', 'array', 'list', 'min:1', 'max:12'],
            'modifiers.*.options.*' => ['array:name,price'],
            'modifiers.*.options.*.name' => ['required', 'string', 'max:40'],
            'modifiers.*.options.*.price' => ['required', 'integer', 'between:0,9999999'],
        ], [
            'image.*' => 'Pilih foto JPG, PNG, atau WebP maksimal 2 MB dan 3.000 × 3.000 piksel.',
            'sku.unique' => 'SKU sudah dipakai produk lain, termasuk yang diarsipkan.',
            'barcode.unique' => 'Kode batang sudah dipakai produk lain, termasuk yang diarsipkan.',
            'variants.*.name.*' => 'Nama varian wajib diisi, unik dan maksimal 40 karakter.',
            'modifiers.*.name.*' => 'Nama grup pilihan wajib diisi, unik dan maksimal 40 karakter.',
            'modifiers.*.options.required' => 'Setiap grup harus memiliki minimal satu pilihan.',
            'modifiers.*.options.*.name.*' => 'Nama pilihan wajib diisi dan maksimal 40 karakter.',
            'variants.*.price.*' => 'Isi tambahan harga varian antara Rp0 dan Rp9.999.999.',
            'modifiers.*.options.*.price.*' => 'Isi tambahan harga pilihan antara Rp0 dan Rp9.999.999.',
        ], [
            'kind' => 'jenis item', 'name' => 'nama produk', 'category' => 'kategori', 'price' => 'harga jual', 'cost' => 'harga modal',
            'stock' => 'stok awal', 'low_stock_threshold' => 'batas stok menipis', 'description' => 'deskripsi',
        ]);

        $data['kind'] ??= $product->kind;
        if ($data['kind'] === 'service') {
            if ($request->boolean('track_stock') || $request->integer('stock') !== 0) {
                throw ValidationException::withMessages(['track_stock' => 'Jasa tidak dapat memiliki stok.']);
            }
            $data['track_stock'] = false;
        } elseif ($request->boolean('flexible_price')) {
            throw ValidationException::withMessages(['flexible_price' => 'Hanya harga jasa yang dapat disesuaikan di kasir.']);
        }
        $data['flexible_price'] = $request->boolean('flexible_price');
        unset($data['stock'], $data['image'], $data['remove_image']);
        $data['low_stock_threshold'] ??= $product->low_stock_threshold ?? 5;
        $normalize = static fn (array $option) => ['name' => $option['name'], 'price' => (int) $option['price']];
        $data['variants'] = array_map($normalize, $data['variants'] ?? []);
        $data['modifiers'] = array_map(function (array $group) use ($normalize) {
            $options = array_map($normalize, $group['options']);
            if (collect($options)->unique(fn ($item) => Str::lower($item['name']))->count() !== count($options)) {
                throw ValidationException::withMessages(['modifiers' => 'Nama pilihan dalam satu grup harus berbeda.']);
            }

            return ['name' => $group['name'], 'multiple' => (bool) $group['multiple'], 'options' => $options];
        }, $data['modifiers'] ?? []);

        return $data;
    }

    public function archive(Request $request, int $id): RedirectResponse
    {
        return $this->setArchived($request, $id, true);
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        return $this->setArchived($request, $id, false);
    }

    private function setArchived(Request $request, int $id, bool $archived): RedirectResponse
    {
        DB::transaction(function () use ($request, $id, $archived) {
            $product = Product::forMerchant($request->user()->merchant_id)->lockForUpdate()->findOrFail($id);
            if ($archived && isset(Reservations::quantities($request->user()->merchant_id)[$id])) {
                throw ValidationException::withMessages(['product' => 'Item masih dipesan untuk servis.']);
            }
            if ((bool) $product->archived_at !== $archived) {
                $product->update(['archived_at' => $archived ? now() : null]);
                audit($archived ? 'product.archived' : 'product.restored', ['product_id' => $id]);
            }
        }, 3);

        return to_route('products.index')->with('success', $archived ? 'Item diarsipkan.' : 'Item dipulihkan.');
    }
}
