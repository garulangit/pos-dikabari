@if($product->image)
    <img class="size-12 shrink-0 rounded-xl bg-slate-100 object-cover" width="48" height="48" loading="lazy" src="{{ route('products.image', $product->id) }}" alt="">
@else
    <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-700" aria-hidden="true">
        <x-icon name="package" class="size-6" />
    </span>
@endif
