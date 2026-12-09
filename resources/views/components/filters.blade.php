@props(['search' => null, 'placeholder' => 'بحث...'])

{{--
    Filter bar of a list screen: a plain GET form, so a filtered list is a
    bookmarkable URL. Extra <select> filters go in the slot.
--}}
<form method="GET" {{ $attributes->merge(['class' => 'flex flex-wrap items-end gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-card']) }}>
    @if ($search !== null)
        <div class="relative min-w-56 flex-1">
            <label for="filter-q" class="sr-only">بحث</label>
            <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-3 my-auto size-4 text-stone-400" />
            <input type="search" name="q" id="filter-q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" maxlength="100" class="field-control ps-10">
        </div>
    @endif

    {{ $slot }}

    <div class="flex gap-2">
        <x-button icon="search">تصفية</x-button>
        @if (request()->except('page') !== [])
            <x-button :href="url()->current()" variant="ghost">إعادة ضبط</x-button>
        @endif
    </div>
</form>
