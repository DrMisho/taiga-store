@props(['rows', 'empty' => 'لا توجد بيانات لعرضها.', 'emptyIcon' => 'inbox'])

{{--
    A list screen in one component: the table inside a card, the empty state
    and the pagination links. `rows` is a paginator or a collection.
--}}
<x-card flush {{ $attributes }}>
    @isset($actions)
        <x-slot:actions>{{ $actions }}</x-slot:actions>
    @endisset

    @if ($rows->isEmpty())
        <x-empty-state :title="$empty" :icon="$emptyIcon">
            {{ $emptyHint ?? '' }}
            @isset($emptyAction)
                <x-slot:action>{{ $emptyAction }}</x-slot:action>
            @endisset
        </x-empty-state>
    @else
        {{-- `relative` makes this the containing block of screen-reader-only labels, so they scroll with the table instead of widening the page. --}}
        <div class="relative overflow-x-auto">
            <table class="data-table">
                <thead><tr>{{ $head }}</tr></thead>
                <tbody>{{ $slot }}</tbody>
            </table>
        </div>
    @endif

    @if ($rows instanceof \Illuminate\Contracts\Pagination\Paginator && $rows->hasPages())
        <x-slot:footer>{{ $rows->links() }}</x-slot:footer>
    @endif
</x-card>
