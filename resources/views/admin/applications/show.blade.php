@use('App\Enums\ApplicationStatus')
@use('App\Services\SubscriptionService')

@php
    $cash = $application->subscriptionRequest;
    $subscriptionsEnabled = SubscriptionService::isEnabled();
    $canDecide = $application->status === ApplicationStatus::PendingReview
        || (! $subscriptionsEnabled && $application->status === ApplicationStatus::ApprovedAwaitingPayment);
@endphp

<x-layouts.portal :title="'طلب انضمام: '.$application->name" :back="route('admin.applications.index')">
    <x-slot:actions>
        <x-badge :status="$application->status" class="px-3.5 py-1.5 text-sm" />
    </x-slot:actions>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            <x-card title="بيانات المتجر المطلوب">
                <div class="flex flex-col gap-5 sm:flex-row">
                    @if ($application->logo_url)
                        <img src="{{ $application->logo_url }}" alt="شعار المتجر" class="size-24 shrink-0 rounded-xl border border-stone-200 object-cover">
                    @endif
                    <dl class="min-w-0 flex-1 divide-y divide-stone-100">
                        <x-detail label="اسم المتجر">{{ $application->name }}</x-detail>
                        <x-detail label="الوصف">{{ $application->description }}</x-detail>
                        <x-detail label="هاتف المتجر" ltr>{{ $application->phone }}</x-detail>
                        <x-detail label="المحافظة">{{ $application->governorate->name_ar }}</x-detail>
                        <x-detail label="المدينة">{{ $application->city }}</x-detail>
                        <x-detail label="العنوان">{{ $application->address_line }}</x-detail>
                        <x-detail label="تاريخ التقديم"><x-date :value="$application->created_at" /></x-detail>
                    </dl>
                </div>
            </x-card>

            @if ($application->reviewed_at)
                <x-card title="نتيجة المراجعة">
                    <dl class="divide-y divide-stone-100">
                        <x-detail label="المراجِع">{{ $application->reviewer?->name }}</x-detail>
                        <x-detail label="تاريخ المراجعة"><x-date :value="$application->reviewed_at" /></x-detail>
                        @if ($application->status === ApplicationStatus::Rejected)
                            <x-detail label="سبب الرفض">{{ $application->rejection_reason }}</x-detail>
                        @endif
                        @if ($subscriptionsEnabled && $cash)
                            <x-detail label="طلب القبض"><x-badge :status="$cash->status" /></x-detail>
                            <x-detail label="المبلغ المطلوب"><x-money :amount="$cash->quoted_amount" :currency="$cash->currency" /></x-detail>
                        @endif
                    </dl>
                    @if ($subscriptionsEnabled && $cash?->isAwaitingCash())
                        <x-slot:footer>
                            <a href="{{ route('admin.subscriptions.index') }}" class="text-sm font-medium text-brand-700 hover:underline">الانتقال إلى تأكيد القبض النقدي</a>
                        </x-slot:footer>
                    @endif
                </x-card>
            @endif
        </div>

        <div class="space-y-6">
            <x-card title="التاجر">
                <dl class="divide-y divide-stone-100">
                    <x-detail label="الاسم">
                        <a href="{{ route('admin.users.show', $application->merchant) }}" class="text-brand-700 hover:underline">{{ $application->merchant->name }}</a>
                    </x-detail>
                    <x-detail label="البريد" ltr>{{ $application->merchant->email }}</x-detail>
                    <x-detail label="الهاتف" ltr>{{ $application->merchant->phone }}</x-detail>
                    <x-detail label="حالة الحساب"><x-badge :status="$application->merchant->status" /></x-detail>
                </dl>
            </x-card>

            @if ($canDecide)
                <x-card title="القرار"
                        :description="$subscriptionsEnabled ? 'القبول لا يفعّل المتجر؛ يفتح طلب قبض نقدي للاشتراك الأول بسعر الخطة الحالي.' : 'قبول الطلب يفعّل المتجر مباشرة ويُتيح للتاجر البدء بالبيع دون اشتراك.'">
                    <div class="space-y-5">
                        <x-action :action="route('admin.applications.approve', $application)" variant="primary" size="md" icon="check-circle" class="w-full"
                                  :confirm="$subscriptionsEnabled ? 'سيُقبل الطلب ويُفتح طلب قبض نقدي للاشتراك الأول. متابعة؟' : 'سيُقبل الطلب ويُفعَّل المتجر فورًا. متابعة؟'">
                            {{ $subscriptionsEnabled ? 'قبول الطلب' : 'قبول وتفعيل المتجر' }}
                        </x-action>

                        <form method="POST" action="{{ route('admin.applications.reject', $application) }}" class="space-y-3 border-t border-stone-100 pt-5"
                              data-confirm="سيُرفض الطلب ويُعرض السبب للتاجر. متابعة؟">
                            @csrf
                            <x-form.textarea name="reason" label="سبب الرفض" rows="3" required minlength="5" maxlength="500" hint="يظهر للتاجر كما هو." />
                            <x-button variant="danger-outline" icon="x-circle" class="w-full">رفض الطلب</x-button>
                        </form>
                    </div>
                </x-card>
            @endif
        </div>
    </div>
</x-layouts.portal>
