<x-layouts.portal :title="$user->name" :subtitle="$user->role->label()" :back="route('admin.users.index', $user->isBuyer() ? ['role' => 'buyer'] : [])">
    <x-slot:actions>
        <x-badge :status="$user->status" class="px-3.5 py-1.5 text-sm" />
    </x-slot:actions>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            <x-card title="بيانات الحساب">
                <dl class="divide-y divide-stone-100">
                    <x-detail label="الاسم">{{ $user->name }}</x-detail>
                    <x-detail label="البريد الإلكتروني" ltr>{{ $user->email }}</x-detail>
                    <x-detail label="الهاتف" ltr>{{ $user->phone }}</x-detail>
                    <x-detail label="الدور"><x-badge :status="$user->role" /></x-detail>
                    <x-detail label="تاريخ التسجيل"><x-date :value="$user->created_at" /></x-detail>
                    @if ($user->store)
                        <x-detail label="المتجر">
                            <a href="{{ route('admin.stores.show', $user->store) }}" class="text-brand-700 hover:underline">{{ $user->store->name }}</a>
                            <x-badge :status="$user->store->status" class="ms-2" />
                        </x-detail>
                    @endif
                </dl>
            </x-card>

            @if ($user->isBuyer())
                <x-table :rows="$recentOrders" title="أحدث طلبات المشتري" empty="لم ينشئ هذا المشتري طلبات بعد." empty-icon="shopping-bag">
                    <x-slot:actions>
                        <x-button :href="route('admin.orders.index', ['buyer_id' => $user->id])" variant="ghost" size="sm">كل الطلبات ({{ number_format($ordersCount) }})</x-button>
                    </x-slot:actions>
                    <x-slot:head>
                        <th>رقم الطلب</th>
                        <th>المتجر</th>
                        <th>الإجمالي</th>
                        <th>الحالة</th>
                        <th>التاريخ</th>
                    </x-slot:head>

                    @foreach ($recentOrders as $order)
                        <tr>
                            <td><a href="{{ route('admin.orders.show', $order) }}" class="ltr-text font-semibold text-brand-700 hover:underline">{{ $order->code }}</a></td>
                            <td>{{ $order->store->name }}</td>
                            <td><x-money :amount="$order->total_amount" :currency="$order->currency" /></td>
                            <td><x-badge :status="$order->status" /></td>
                            <td><x-date :value="$order->created_at" /></td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </div>

        <div class="space-y-6">
            <x-card title="النشاط">
                <dl class="divide-y divide-stone-100">
                    <x-detail label="عدد الطلبات">{{ number_format($ordersCount) }}</x-detail>
                    <x-detail label="تذاكر الدعم">{{ number_format($ticketsCount) }}</x-detail>
                </dl>
            </x-card>

            @unless ($user->isAdmin())
                <x-card title="إجراءات الإدارة">
                    @if ($user->isSuspended())
                        <p class="mb-4 text-sm leading-relaxed text-stone-600">الحساب معلّق ولا يستطيع تسجيل الدخول.</p>
                        <x-action :action="route('admin.users.reactivate', $user)" variant="primary" size="md" icon="check-circle" class="w-full"
                                  confirm="سيتمكن صاحب الحساب من تسجيل الدخول مجددًا. متابعة؟">
                            إعادة تنشيط الحساب
                        </x-action>
                        @if ($user->isMerchant())
                            <p class="mt-3 text-xs leading-relaxed text-stone-500">متجر التاجر يبقى معلّقًا حتى تعيد تفعيله من صفحة المتجر.</p>
                        @endif
                    @else
                        <form method="POST" action="{{ route('admin.users.suspend', $user) }}" class="space-y-3"
                              data-confirm="سيُسجَّل خروج الحساب من جميع الأجهزة ويُمنع من الدخول. متابعة؟">
                            @csrf
                            <x-form.textarea name="reason" label="سبب التعليق (اختياري)" rows="2" maxlength="500" hint="يُحفظ في سجل التدقيق." />
                            @if ($user->isMerchant())
                                <p class="text-xs leading-relaxed text-stone-500">تعليق حساب التاجر يعلّق متجره أيضًا.</p>
                            @endif
                            <x-button variant="danger-outline" icon="slash" class="w-full">تعليق الحساب</x-button>
                        </form>
                    @endif
                </x-card>
            @endunless
        </div>
    </div>
</x-layouts.portal>
