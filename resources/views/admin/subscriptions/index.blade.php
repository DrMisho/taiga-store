@use('App\Enums\SubscriptionRequestType')

<x-layouts.portal title="الاشتراكات والقبض النقدي"
                  subtitle="المتجر يُفعَّل أو يُجدَّد فقط عند تأكيد استلام المبلغ نقدًا. كل تأكيد يُسجَّل باسم من أكّده.">
    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-stat-card label="مقبوض هذا الشهر" icon="dollar">
                <x-slot:value><x-money :amount="$cashThisMonth" /></x-slot:value>
            </x-stat-card>
            <x-stat-card label="إجمالي المقبوض" icon="credit-card" tone="neutral">
                <x-slot:value><x-money :amount="$cashTotal" /></x-slot:value>
            </x-stat-card>
        </div>

        <x-card title="سعر الاشتراك الشهري" description="يسري على الطلبات الجديدة فقط؛ الطلبات المفتوحة تحتفظ بسعرها.">
            @if ($plan)
                <form method="POST" action="{{ route('admin.subscriptions.plan') }}" class="flex items-start gap-2">
                    @csrf
                    @method('PUT')
                    <x-form.input name="price" :value="$plan->price" required ltr inputmode="decimal" aria-label="سعر الخطة" wrapper-class="flex-1 space-y-1.5"
                                  :hint="$plan->hasRealPrice() ? 'العملة: '.$plan->currency : 'لم يُحدَّد سعر حقيقي بعد: لا يمكن قبول الطلبات أو التجديد قبل تحديده.'" />
                    <x-button>حفظ</x-button>
                </form>
            @else
                <p class="text-sm text-stone-600">لا توجد خطة اشتراك فعّالة. شغّل أمر التهيئة <code class="ltr-text">db:seed</code>.</p>
            @endif
        </x-card>
    </div>

    <x-filters>
        <x-filter-select name="status" label="الحالة" :options="\App\Enums\SubscriptionRequestStatus::options()" />
        <x-filter-select name="type" label="النوع" :options="SubscriptionRequestType::options()" />
    </x-filters>

    @unless (request()->filled('status'))
        <p class="-mt-3 text-xs text-stone-500">تُعرض افتراضيًا الطلبات التي بانتظار القبض. استخدم التصفية لعرض المؤكَّدة أو المرفوضة.</p>
    @endunless

    <x-table :rows="$requests" empty="لا توجد طلبات اشتراك مطابقة." empty-icon="credit-card">
        <x-slot:head>
            <th>المتجر</th>
            <th>النوع</th>
            <th>المبلغ المطلوب</th>
            <th>الحالة</th>
            <th>التفاصيل</th>
        </x-slot:head>

        @foreach ($requests as $request)
            <tr class="align-top">
                <td>
                    @if ($request->store)
                        <a href="{{ route('admin.stores.show', $request->store) }}" class="font-semibold text-stone-900 hover:text-brand-700">{{ $request->store->name }}</a>
                    @elseif ($request->application)
                        <a href="{{ route('admin.applications.show', $request->application) }}" class="font-semibold text-stone-900 hover:text-brand-700">{{ $request->application->name }}</a>
                        <span class="block text-xs text-stone-500">متجر جديد لم يُفعَّل بعد</span>
                    @endif
                    <span class="mt-1 block text-xs text-stone-500"><x-date :value="$request->created_at" /></span>
                </td>
                <td><x-badge :status="$request->type" /></td>
                <td class="font-semibold text-stone-900"><x-money :amount="$request->quoted_amount" :currency="$request->currency" /></td>
                <td><x-badge :status="$request->status" /></td>
                <td class="min-w-80">
                    @if ($request->isAwaitingCash())
                        {{-- Each row carries its own form; ids are suffixed to stay unique. --}}
                        <form method="POST" action="{{ route('admin.subscriptions.confirm', $request) }}" class="flex flex-wrap items-end gap-2"
                              data-confirm="تأكيد استلام المبلغ نقدًا؟ سيُفعَّل الاشتراك فورًا ولا يمكن التراجع.">
                            @csrf
                            <div>
                                <label for="amount-{{ $request->id }}" class="mb-1 block text-xs text-stone-500">المبلغ المستلم</label>
                                <input type="text" name="confirmed_amount" id="amount-{{ $request->id }}" value="{{ $request->quoted_amount }}" required inputmode="decimal" class="field-control ltr-text w-32 py-1.5 text-start">
                            </div>
                            <div>
                                <label for="reference-{{ $request->id }}" class="mb-1 block text-xs text-stone-500">رقم الإيصال (اختياري)</label>
                                <input type="text" name="cash_reference" id="reference-{{ $request->id }}" maxlength="100" class="field-control w-36 py-1.5">
                            </div>
                            <x-button size="sm" icon="check-circle">تأكيد القبض</x-button>
                        </form>

                        @if ($request->type === SubscriptionRequestType::Renewal)
                            <div class="mt-2">
                                <x-action :action="route('admin.subscriptions.reject', $request)" variant="ghost" class="text-red-600 hover:bg-red-50 hover:text-red-700"
                                          confirm="سيُرفض طلب التجديد دون تغيير الاشتراك الحالي. متابعة؟">
                                    رفض طلب التجديد
                                </x-action>
                            </div>
                        @else
                            <p class="mt-2 text-xs text-stone-500">لرفض الاشتراك الأول ارفض طلب الانضمام نفسه.</p>
                        @endif
                    @elseif ($request->isConfirmed())
                        <dl class="space-y-1 text-xs text-stone-600">
                            <div><dt class="inline text-stone-400">المقبوض:</dt> <dd class="inline font-semibold text-stone-900"><x-money :amount="$request->confirmed_amount" :currency="$request->currency" /></dd></div>
                            <div><dt class="inline text-stone-400">أكّده:</dt> <dd class="inline">{{ $request->confirmer?->name }} · <x-date :value="$request->confirmed_at" /></dd></div>
                            @if ($request->cash_reference)
                                <div><dt class="inline text-stone-400">الإيصال:</dt> <dd class="ltr-text inline">{{ $request->cash_reference }}</dd></div>
                            @endif
                            @if ($request->subscription)
                                <div><dt class="inline text-stone-400">الفترة:</dt> <dd class="inline"><x-date :value="$request->subscription->starts_at" :time="false" /> ← <x-date :value="$request->subscription->ends_at" :time="false" /></dd></div>
                            @endif
                        </dl>
                    @else
                        <span class="text-xs text-stone-500">{{ $request->notes ?: '—' }}</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-table>
</x-layouts.portal>
