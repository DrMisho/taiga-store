@props(['store'])

{{-- What a merchant must know about their store's standing, on every screen (docs/15-UI-UX.md). --}}
@if ($store->isSuspended())
    <x-alert tone="danger" title="المتجر معلّق من قبل الإدارة">
        متجرك غير ظاهر للمشترين ولا يمكنه استقبال طلبات جديدة أو تعديل الكتالوج.
        للاستفسار تواصل مع الإدارة على الرقم
        <span class="ltr-text font-semibold">{{ app(\App\Support\Settings::class)->supportPhone() ?: '—' }}</span>.
        <x-slot:action>
            <x-button :href="route('merchant.tickets.create')" variant="secondary" size="sm">فتح تذكرة</x-button>
        </x-slot:action>
    </x-alert>
@elseif (\App\Services\SubscriptionService::isEnabled() && ! $store->hasValidSubscription())
    <x-alert tone="warning" title="انتهى اشتراك المتجر">
        منتجاتك مخفية عن المشترين ولا يمكن نشر تعديلات جديدة حتى تجديد الاشتراك. طلباتك السابقة ما زالت متاحة للمتابعة.
        <x-slot:action>
            <x-button :href="route('merchant.subscription.index')" size="sm">تجديد الاشتراك</x-button>
        </x-slot:action>
    </x-alert>
@elseif (\App\Services\SubscriptionService::isEnabled() && $store->isExpiringSoon())
    <x-alert tone="info">
        ينتهي اشتراك متجرك خلال <strong>{{ $store->subscriptionDaysLeft() }}</strong> يوم.
        <x-slot:action>
            <x-button :href="route('merchant.subscription.index')" variant="secondary" size="sm">إدارة الاشتراك</x-button>
        </x-slot:action>
    </x-alert>
@endif
