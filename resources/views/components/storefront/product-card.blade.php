@props(['product'])

@php
    $isFavorite = (bool) ($product->getAttribute('is_favorite') ?? false);
    $buyer = auth()->user();
    $canFavorite = $buyer?->isBuyer() ?? false;
    $categoryLabel = $product->category?->name ?? '';
@endphp

<article class="group flex flex-col overflow-hidden rounded-2xl border border-[#E1E5EC] bg-white transition duration-200 hover:-translate-y-0.5 hover:border-[#C7CEDA] hover:shadow-md">
    <div class="relative aspect-square overflow-hidden bg-[#ECEFF4]">
        <a href="{{ route('storefront.products.show', $product->id) }}" class="block size-full">
            @if ($product->main_image_url)
                <img src="{{ $product->main_image_url }}" alt="{{ $product->title }}" loading="lazy"
                     class="size-full object-cover transition duration-300 group-hover:scale-[1.03]">
            @else
                <div class="flex size-full items-center justify-center text-[#929CAB]">
                    <x-icon name="box" class="size-10 opacity-50" />
                </div>
            @endif
        </a>

        @if ($canFavorite)
            <form method="POST" action="{{ route('storefront.favorites.toggle', $product->id) }}" class="absolute top-2.5 end-2.5">
                @csrf
                <button type="submit"
                        aria-label="{{ $isFavorite ? 'إزالة '.$product->title.' من المفضلة' : 'إضافة '.$product->title.' إلى المفضلة' }}"
                        class="grid size-9 cursor-pointer place-items-center rounded-full border border-[#E1E5EC] bg-white/95 shadow-xs transition hover:scale-105 {{ $isFavorite ? 'text-[#D14343]' : 'text-[#5A6678] hover:text-[#D14343]' }}">
                    <svg class="size-4.5" viewBox="0 0 24 24" fill="{{ $isFavorite ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                    </svg>
                </button>
            </form>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-3.5 sm:p-4">
        <div class="flex items-center gap-1.5 truncate text-xs text-[#5A6678]">
            @if ($product->store)
                <a href="{{ route('storefront.stores.show', $product->store->id) }}" class="truncate font-medium transition hover:text-[#0F2744]">{{ $product->store->name }}</a>
            @endif
            @if ($product->store && $categoryLabel)
                <span aria-hidden="true">·</span>
            @endif
            @if ($categoryLabel)
                <span class="truncate text-[#929CAB]">{{ $categoryLabel }}</span>
            @endif
        </div>

        <h3 class="mt-1.5 line-clamp-2 text-sm font-bold leading-snug text-[#0F1B2D] sm:text-[15px]">
            <a href="{{ route('storefront.products.show', $product->id) }}" class="transition hover:text-[#0F2744]">
                {{ $product->title }}
            </a>
        </h3>

        <div class="mt-auto flex items-baseline justify-between gap-2 pt-3">
            <p class="text-base font-extrabold text-[#0F2744] tabular-nums">
                {{ \App\Support\Money::format($product->effective_price) }}
                <span class="text-xs font-bold text-[#5A6678]">ل.س</span>
            </p>
            @if ($product->type === \App\Enums\ProductType::Digital)
                <span class="text-[11px] font-semibold text-[#3DB582]">رقمي</span>
            @endif
        </div>
    </div>
</article>
