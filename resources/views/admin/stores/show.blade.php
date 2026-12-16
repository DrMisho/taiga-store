@php($subscriptionsEnabled = \App\Services\SubscriptionService::isEnabled())

<x-layouts.portal :title="$store->name" :subtitle="$subscriptionsEnabled ? 'بيانات المتجر، اشتراكه وإجراءات الإدارة.' : 'بيانات المتجر وإجراءات الإدارة.'" :back="route('admin.stores.index')">
    <x-slot:actions>
        <x-badge :status="$store->status" class="px-3.5 py-1.5 text-sm" />
        @if ($subscriptionsEnabled && ! $store->hasValidSubscription())
            <x-badge tone="danger" class="px-3.5 py-1.5 text-sm">الاشتراك منتهٍ</x-badge>
        @endif
    </x-slot:actions>

    <div @class(['grid gap-4', 'sm:grid-cols-3' => $subscriptionsEnabled, 'sm:grid-cols-2' => ! $subscriptionsEnabled])>
        <x-stat-card label="منتجات فعّالة" :value="number_format($activeProducts)" icon="box" />
        <x-stat-card label="إجمالي الطلبات" :value="number_format($ordersCount)" icon="shopping-bag" tone="info"
                     :href="route('admin.orders.index', ['store_id' => $store->id])" />
        @if ($subscriptionsEnabled)
            <x-stat-card label="أيام الاشتراك المتبقية" :value="$store->subscriptionDaysLeft()" icon="clock"
                         :tone="$store->hasValidSubscription() ? 'neutral' : 'danger'" />
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            <x-card title="بيانات المتجر">
                <div class="flex flex-col gap-5 sm:flex-row">
                    @if ($store->logo_url)
                        <img src="{{ $store->logo_url }}" alt="شعار المتجر" class="size-24 shrink-0 rounded-xl border border-stone-200 object-cover">
                    @endif
                    <dl class="min-w-0 flex-1 divide-y divide-stone-100">
                        <x-detail label="الوصف">{{ $store->description }}</x-detail>
                        <x-detail label="الهاتف" ltr>{{ $store->phone }}</x-detail>
                        <x-detail label="العنوان">{{ $store->governorate->name_ar }}، {{ $store->city }}، {{ $store->address_line }}</x-detail>
                        <x-detail label="تاريخ التفعيل"><x-date :value="$store->activated_at" /></x-detail>
                        @if ($subscriptionsEnabled)
                            <x-detail label="نهاية الاشتراك"><x-date :value="$store->subscription_ends_at" /></x-detail>
                        @endif
                    </dl>
                </div>
            </x-card>

            @if ($subscriptionsEnabled)
                <x-table :rows="$periods" title="فترات الاشتراك المدفوعة" empty="لا توجد فترات اشتراك." empty-icon="calendar">
                    <x-slot:head>
                        <th>النوع</th>
                        <th>من</th>
                        <th>إلى</th>
                        <th>المبلغ المقبوض</th>
                    </x-slot:head>

                    @foreach ($periods as $period)
                        <tr>
                            <td><x-badge :status="$period->request->type" /></td>
                            <td><x-date :value="$period->starts_at" :time="false" /></td>
                            <td><x-date :value="$period->ends_at" :time="false" /></td>
                            <td><x-money :amount="$period->request->confirmed_amount" :currency="$period->request->currency" /></td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </div>

        <div class="space-y-6">
            <x-card title="التاجر">
                <dl class="divide-y divide-stone-100">
                    <x-detail label="الاسم">
                        <a href="{{ route('admin.users.show', $store->owner) }}" class="text-brand-700 hover:underline">{{ $store->owner->name }}</a>
                    </x-detail>
                    <x-detail label="البريد" ltr>{{ $store->owner->email }}</x-detail>
                    <x-detail label="الهاتف" ltr>{{ $store->owner->phone }}</x-detail>
                    <x-detail label="حالة الحساب"><x-badge :status="$store->owner->status" /></x-detail>
                </dl>
            </x-card>

            <x-card title="إجراءات الإدارة">
                @if ($store->isSuspended())
                    <p class="mb-4 text-sm leading-relaxed text-stone-600">
                        {{ $subscriptionsEnabled ? 'المتجر معلّق: مخفي عن المشترين ولا يستقبل طلبات. إعادة التفعيل لا تمدّد الاشتراك.' : 'المتجر معلّق: مخفي عن المشترين ولا يستقبل طلبات.' }}
                    </p>
                    <x-action :action="route('admin.stores.reactivate', $store)" variant="primary" size="md" icon="check-circle" class="w-full"
                              :confirm="$subscriptionsEnabled ? 'سيعود المتجر للظهور إن كان اشتراكه ساريًا. متابعة؟' : 'سيعود المتجر للظهور للمشترين فورًا. متابعة؟'">
                        إعادة تفعيل المتجر
                    </x-action>
                @else
                    <form method="POST" action="{{ route('admin.stores.suspend', $store) }}" class="space-y-3"
                          data-confirm="سيُخفى المتجر ومنتجاته عن المشترين فورًا. متابعة؟">
                        @csrf
                        <x-form.textarea name="reason" label="سبب التعليق (اختياري)" rows="2" maxlength="500" hint="يُحفظ في سجل التدقيق." />
                        <x-button variant="danger-outline" icon="slash" class="w-full">تعليق المتجر</x-button>
                    </form>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.portal>
