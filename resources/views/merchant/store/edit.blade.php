<x-layouts.portal title="متجري" subtitle="البيانات التي يراها المشترون في صفحة متجرك.">
    <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <x-card title="بيانات المتجر">
            <form method="POST" action="{{ route('merchant.store.update') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PUT')
                @include('merchant.store._fields', ['profile' => $store, 'currentLogo' => $store->logo_url])
                <x-button :disabled="! $store->canSell()">حفظ التعديلات</x-button>
            </form>
        </x-card>

        <x-card title="حالة المتجر" class="self-start">
            <dl class="divide-y divide-stone-100">
                <x-detail label="الحالة"><x-badge :status="$store->status" /></x-detail>
                <x-detail label="تاريخ التفعيل"><x-date :value="$store->activated_at" :time="false" /></x-detail>
                @if (\App\Services\SubscriptionService::isEnabled())
                    <x-detail label="نهاية الاشتراك"><x-date :value="$store->subscription_ends_at" :time="false" /></x-detail>
                @else
                    <x-detail label="الاشتراك"><x-badge tone="success">مجاني</x-badge></x-detail>
                @endif
            </dl>
        </x-card>
    </div>
</x-layouts.portal>
