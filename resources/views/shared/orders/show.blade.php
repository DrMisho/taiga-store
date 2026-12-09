@php($isAdmin = $portal === \App\Enums\Portal::Admin)

<x-layouts.portal :title="'الطلب '.$order->code" :back="route($portal->route('orders.index'))"
                  subtitle="الدفع والتسليم يتمّان خارج المنصة بالتواصل المباشر بين المتجر والمشتري.">
    <x-slot:actions>
        <x-badge :status="$order->status" class="px-3.5 py-1.5 text-sm" />
    </x-slot:actions>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            <x-card title="المنتجات" description="الأسعار والأسماء كما كانت لحظة إنشاء الطلب." flush>
                <div class="relative overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>المنتج</th>
                                <th>النوع</th>
                                <th>سعر الوحدة</th>
                                <th>الكمية</th>
                                <th>الإجمالي</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="font-medium text-stone-900">{{ $item->product_title_snapshot }}</td>
                                    <td><x-badge :status="$item->product_type_snapshot" /></td>
                                    <td><x-money :amount="$item->unit_price" :currency="$order->currency" /></td>
                                    <td class="tabular-nums">{{ $item->quantity }}</td>
                                    <td class="font-semibold text-stone-900"><x-money :amount="$item->line_total" :currency="$order->currency" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <x-slot:footer>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-stone-500">قيمة الطلب</span>
                        <span class="text-lg font-bold text-stone-900"><x-money :amount="$order->total_amount" :currency="$order->currency" /></span>
                    </div>
                </x-slot:footer>
            </x-card>

            <x-card title="سجل الحالات">
                <ol class="space-y-5">
                    @foreach ($order->histories as $history)
                        <li class="relative flex gap-4">
                            <span class="mt-1.5 size-2.5 shrink-0 rounded-full bg-brand-500 ring-4 ring-brand-100"></span>
                            <div class="min-w-0 flex-1 text-sm">
                                <p class="flex flex-wrap items-center gap-2">
                                    <x-badge :status="$history->to_status" />
                                    <span class="text-xs text-stone-500"><x-date :value="$history->created_at" /></span>
                                </p>
                                <p class="mt-1.5 text-stone-600">
                                    بواسطة:
                                    <span class="font-medium text-stone-900">{{ $history->actor?->name ?? 'النظام' }}</span>
                                    @if ($history->actor)
                                        <span class="text-xs text-stone-400">({{ $history->actor->role->label() }})</span>
                                    @endif
                                </p>
                                @if ($history->note)
                                    <p class="mt-1.5 rounded-lg bg-stone-50 px-3 py-2 leading-relaxed text-stone-700">{{ $history->note }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </x-card>
        </div>

        <div class="space-y-6">
            @if ($transitions !== [])
                <x-card title="تحديث الحالة"
                        :description="$isAdmin ? 'تدخّل إداري استثنائي: يُسجَّل في سجل التدقيق ويتطلب ذكر السبب.' : null">
                    <form method="POST" action="{{ route($portal->route('orders.transition'), $order) }}" class="space-y-4"
                          data-confirm="سيُحدَّث الطلب ولا يمكن التراجع عن هذه الخطوة. متابعة؟">
                        @csrf

                        <x-form.textarea name="note" rows="2" maxlength="500" :required="$isAdmin"
                                         :label="$isAdmin ? 'سبب التدخل' : 'ملاحظة (اختيارية)'" />

                        <div class="flex flex-wrap gap-2">
                            @foreach ($transitions as $target)
                                <x-button name="status" :value="$target->value"
                                          :variant="$target === \App\Enums\OrderStatus::Cancelled ? 'danger-outline' : 'primary'">
                                    {{ $target->actionLabel() }}
                                </x-button>
                            @endforeach
                        </div>
                        @error('status')
                            <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </form>
                </x-card>
            @endif

            <x-card title="بيانات المشتري" description="كما كانت لحظة إنشاء الطلب.">
                <dl class="divide-y divide-stone-100">
                    <x-detail label="الاسم">{{ $order->buyer_name_snapshot }}</x-detail>
                    <x-detail label="الهاتف" ltr>{{ $order->buyer_phone_snapshot }}</x-detail>
                    <x-detail label="المحافظة">{{ $order->buyerGovernorate?->name_ar }}</x-detail>
                    <x-detail label="ملاحظة المشتري">{{ $order->buyer_note }}</x-detail>
                </dl>
                @if ($isAdmin)
                    <x-slot:footer>
                        <a href="{{ route('admin.users.show', $order->buyer_id) }}" class="text-sm font-medium text-brand-700 hover:underline">فتح حساب المشتري</a>
                    </x-slot:footer>
                @endif
            </x-card>

            @if ($isAdmin)
                <x-card title="المتجر">
                    <dl class="divide-y divide-stone-100">
                        <x-detail label="الاسم">
                            <a href="{{ route('admin.stores.show', $order->store_id) }}" class="text-brand-700 hover:underline">{{ $order->store->name }}</a>
                        </x-detail>
                        <x-detail label="الهاتف" ltr>{{ $order->store->phone }}</x-detail>
                    </dl>
                </x-card>
            @endif

            <x-card title="التواريخ">
                <dl class="divide-y divide-stone-100">
                    <x-detail label="الإنشاء"><x-date :value="$order->created_at" /></x-detail>
                    @foreach (\App\Enums\OrderStatus::cases() as $status)
                        @if ($status->timestampColumn() && $order->{$status->timestampColumn()})
                            <x-detail :label="$status->label()"><x-date :value="$order->{$status->timestampColumn()}" /></x-detail>
                        @endif
                    @endforeach
                </dl>
            </x-card>
        </div>
    </div>
</x-layouts.portal>
