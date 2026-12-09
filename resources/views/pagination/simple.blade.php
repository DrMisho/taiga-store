{{-- Previous/next only: used for large tables, where counting every row would be wasteful. --}}
@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3" aria-label="التنقل بين الصفحات">
        <span class="text-xs text-stone-500">الصفحة {{ $paginator->currentPage() }}</span>
        <div class="flex gap-2">
            @if ($paginator->onFirstPage())
                <x-button type="button" variant="secondary" size="sm" disabled>السابق</x-button>
            @else
                <x-button :href="$paginator->previousPageUrl()" variant="secondary" size="sm" rel="prev">السابق</x-button>
            @endif

            @if ($paginator->hasMorePages())
                <x-button :href="$paginator->nextPageUrl()" variant="secondary" size="sm" rel="next">التالي</x-button>
            @else
                <x-button type="button" variant="secondary" size="sm" disabled>التالي</x-button>
            @endif
        </div>
    </nav>
@endif
