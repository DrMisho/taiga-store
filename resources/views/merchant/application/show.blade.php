@use('App\Enums\ApplicationStatus')
@use('App\Services\SubscriptionService')

@php
    $status = $application?->status;
    $cash = $application?->subscriptionRequest;
    $subscriptionsEnabled = SubscriptionService::isEnabled();
    $steps = $subscriptionsEnabled
        ? [
            ['تقديم الطلب', true],
            ['موافقة الإدارة', in_array($status, [ApplicationStatus::ApprovedAwaitingPayment, ApplicationStatus::Activated], true)],
            ['تأكيد الدفع النقدي والتفعيل', $status === ApplicationStatus::Activated],
        ]
        : [
            ['تقديم الطلب', true],
            ['موافقة الإدارة وتفعيل المتجر', $status === ApplicationStatus::Activated],
        ];
@endphp

<x-layouts.portal title="طلب فتح متجر"
                  :subtitle="$subscriptionsEnabled ? 'يُفعَّل متجرك بعد موافقة الإدارة ثم تأكيد استلام الاشتراك الأول نقدًا.' : 'يُفعَّل متجرك فور موافقة الإدارة على طلبك.'">
    {{-- Where the merchant stands. --}}
    @if ($application)
        <ol @class(['grid gap-3', 'sm:grid-cols-3' => $subscriptionsEnabled, 'sm:grid-cols-2' => ! $subscriptionsEnabled])>
            @foreach ($steps as $index => [$label, $done])
                <li @class(['flex items-center gap-3 rounded-2xl border p-4 text-sm font-medium shadow-card', 'border-brand-200 bg-brand-50 text-brand-900' => $done, 'border-stone-200 bg-white text-stone-500' => ! $done])>
                    <span @class(['grid size-8 shrink-0 place-items-center rounded-full text-xs font-bold', 'bg-brand-600 text-white' => $done, 'bg-stone-100 text-stone-500' => ! $done])>
                        @if ($done) <x-icon name="check-circle" class="size-4" /> @else {{ $index + 1 }} @endif
                    </span>
                    {{ $label }}
                </li>
            @endforeach
        </ol>
    @endif

    @if ($status === ApplicationStatus::PendingReview)
        <x-alert tone="info" title="طلبك قيد المراجعة">
            استلمنا طلبك وستراجعه إدارة المنصة. ستظهر النتيجة في هذه الصفحة.
        </x-alert>
    @elseif ($status === ApplicationStatus::ApprovedAwaitingPayment)
        @if ($subscriptionsEnabled)
            <x-alert tone="success" title="تمت الموافقة على طلبك">
                بقيت خطوة واحدة: دفع قيمة الاشتراك الأول نقدًا لإدارة المنصة.
                @if ($cash)
                    المبلغ المطلوب: <strong><x-money :amount="$cash->quoted_amount" :currency="$cash->currency" /></strong>.
                @endif
                للتنسيق تواصل مع الإدارة على الرقم <span class="ltr-text font-semibold">{{ $supportPhone ?: '—' }}</span>،
                وسيُفعَّل متجرك فور تأكيد الاستلام.
            </x-alert>
        @else
            <x-alert tone="info" title="طلبك قيد استكمال التفعيل">
                تمت الموافقة على طلبك وستُكمل إدارة المنصة تفعيل متجرك قريبًا.
            </x-alert>
        @endif
    @elseif ($status === ApplicationStatus::Rejected)
        <x-alert tone="danger" title="لم تتم الموافقة على الطلب">
            <span class="font-medium">السبب:</span> {{ $application->rejection_reason }}
            <br>يمكنك تصحيح البيانات وتقديم طلب جديد من النموذج أدناه.
        </x-alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
        @if ($canApply)
            <x-card :title="$application ? 'تقديم طلب جديد' : 'بيانات المتجر'" description="هذه البيانات تظهر للمشترين بعد تفعيل المتجر، ويمكنك تعديلها لاحقًا.">
                <form method="POST" action="{{ route('merchant.application.store') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    @include('merchant.store._fields', ['profile' => $application])
                    <x-button icon="check-circle">إرسال الطلب</x-button>
                </form>
            </x-card>
        @else
            <x-card title="بيانات الطلب المقدَّم">
                <dl class="divide-y divide-stone-100">
                    <x-detail label="اسم المتجر">{{ $application->name }}</x-detail>
                    <x-detail label="الوصف">{{ $application->description }}</x-detail>
                    <x-detail label="الهاتف" ltr>{{ $application->phone }}</x-detail>
                    <x-detail label="العنوان">{{ $application->governorate->name_ar }}، {{ $application->city }}، {{ $application->address_line }}</x-detail>
                    <x-detail label="الحالة"><x-badge :status="$application->status" /></x-detail>
                    <x-detail label="تاريخ التقديم"><x-date :value="$application->created_at" /></x-detail>
                </dl>
            </x-card>
        @endif

        <x-card title="تحتاج مساعدة؟" class="self-start">
            <p class="text-sm leading-relaxed text-stone-600">يمكنك مراسلة الإدارة في أي وقت، حتى قبل تفعيل المتجر.</p>
            <div class="mt-4">
                <x-button :href="route('merchant.tickets.create')" variant="secondary" icon="message">فتح تذكرة دعم</x-button>
            </div>
        </x-card>
    </div>
</x-layouts.portal>
