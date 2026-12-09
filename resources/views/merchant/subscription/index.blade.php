<x-layouts.portal title="الاشتراك" subtitle="الاشتراك شهري ويُدفع نقدًا لإدارة المنصة. لا يوجد دفع إلكتروني.">
    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card label="نهاية الاشتراك الحالي" icon="calendar" :tone="$store->hasValidSubscription() ? 'brand' : 'danger'">
            <x-slot:value><x-date :value="$store->subscription_ends_at" :time="false" /></x-slot:value>
        </x-stat-card>
        <x-stat-card label="الأيام المتبقية" :value="$store->subscriptionDaysLeft()" icon="clock" :tone="$store->isExpiringSoon() || ! $store->hasValidSubscription() ? 'warning' : 'brand'" />
        <x-stat-card label="سعر الاشتراك الشهري" icon="dollar" tone="neutral">
            <x-slot:value>
                @if ($plan?->hasRealPrice())
                    <x-money :amount="$plan->price" :currency="$plan->currency" />
                @else
                    غير محدَّد
                @endif
            </x-slot:value>
        </x-stat-card>
    </div>

    <x-card title="تجديد الاشتراك">
        @if ($openRequest)
            <x-alert tone="info" title="لديك طلب تجديد بانتظار الدفع">
                المبلغ المطلوب: <strong><x-money :amount="$openRequest->quoted_amount" :currency="$openRequest->currency" /></strong>.
                ادفع المبلغ نقدًا لإدارة المنصة (هاتف: <span class="ltr-text font-semibold">{{ $supportPhone ?: '—' }}</span>)،
                وستُضاف الفترة الجديدة فور تأكيد الاستلام.
                <span class="mt-1 block text-xs opacity-80">تاريخ الطلب: <x-date :value="$openRequest->created_at" /></span>
            </x-alert>
        @elseif ($store->isSuspended())
            <p class="text-sm leading-relaxed text-stone-600">لا يمكن طلب التجديد والمتجر معلّق. تواصل مع الإدارة أولًا.</p>
        @elseif (! $plan?->hasRealPrice())
            <p class="text-sm leading-relaxed text-stone-600">لم تحدِّد الإدارة سعر الاشتراك بعد، لذلك لا يمكن طلب التجديد حاليًا.</p>
        @else
            <div class="flex flex-wrap items-center justify-between gap-4">
                <p class="max-w-xl text-sm leading-relaxed text-stone-600">
                    أرسل طلب التجديد ثم ادفع المبلغ نقدًا للإدارة. عند تأكيد الاستلام تُضاف فترة شهر
                    @if ($store->hasValidSubscription())
                        تبدأ من نهاية اشتراكك الحالي، فلا تخسر الأيام المتبقية.
                    @else
                        تبدأ من لحظة التأكيد.
                    @endif
                </p>
                <x-action :action="route('merchant.subscription.renew')" variant="primary" size="md" icon="refresh"
                          confirm="سيُرسل طلب تجديد بسعر الخطة الحالي. متابعة؟">
                    طلب تجديد الاشتراك
                </x-action>
            </div>
        @endif
    </x-card>

    <x-table :rows="$periods" title="فترات الاشتراك" empty="لا توجد فترات اشتراك مسجَّلة." empty-icon="calendar">
        <x-slot:head>
            <th>النوع</th>
            <th>من</th>
            <th>إلى</th>
            <th>المبلغ المدفوع</th>
            <th>الحالة</th>
        </x-slot:head>

        @foreach ($periods as $period)
            <tr>
                <td><x-badge :status="$period->request->type" /></td>
                <td><x-date :value="$period->starts_at" :time="false" /></td>
                <td><x-date :value="$period->ends_at" :time="false" /></td>
                <td><x-money :amount="$period->request->confirmed_amount" :currency="$period->request->currency" /></td>
                <td>
                    @if ($period->isCurrent())
                        <x-badge tone="success">سارية</x-badge>
                    @elseif ($period->starts_at->isFuture())
                        <x-badge tone="info">قادمة</x-badge>
                    @else
                        <x-badge>منتهية</x-badge>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-table>
</x-layouts.portal>
