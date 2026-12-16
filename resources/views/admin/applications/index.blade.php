@php
    $subscriptionsEnabled = \App\Services\SubscriptionService::isEnabled();
    $statusOptions = \App\Enums\ApplicationStatus::options();

    if (! $subscriptionsEnabled && request('status') !== \App\Enums\ApplicationStatus::ApprovedAwaitingPayment->value) {
        unset($statusOptions[\App\Enums\ApplicationStatus::ApprovedAwaitingPayment->value]);
    }
@endphp

<x-layouts.portal title="طلبات الانضمام"
                  :subtitle="$subscriptionsEnabled ? 'طلبات التجار لفتح متاجر. القبول يفتح طلب قبض نقدي، والمتجر يُفعَّل بعد تأكيد القبض.' : 'طلبات التجار لفتح متاجر. يُفعَّل المتجر فور قبول الطلب.'">
    <x-filters>
        <x-filter-select name="status" label="الحالة" :options="$statusOptions" />
    </x-filters>

    <x-table :rows="$applications" empty="لا توجد طلبات انضمام." empty-icon="clipboard">
        <x-slot:head>
            <th>المتجر</th>
            <th>التاجر</th>
            <th>الموقع</th>
            <th>الحالة</th>
            <th>تاريخ التقديم</th>
            <th class="w-px"><span class="sr-only">إجراءات</span></th>
        </x-slot:head>

        @foreach ($applications as $application)
            <tr>
                <td class="font-semibold text-stone-900">{{ $application->name }}</td>
                <td>
                    <span class="block font-medium text-stone-900">{{ $application->merchant->name }}</span>
                    <span class="ltr-text block text-start text-xs text-stone-500">{{ $application->merchant->phone }}</span>
                </td>
                <td>{{ $application->governorate->name_ar }}، {{ $application->city }}</td>
                <td><x-badge :status="$application->status" /></td>
                <td><x-date :value="$application->created_at" /></td>
                <td><x-button :href="route('admin.applications.show', $application)" variant="ghost" size="sm" icon="eye">عرض</x-button></td>
            </tr>
        @endforeach
    </x-table>
</x-layouts.portal>
