@props(['amount', 'currency' => null])

<span class="whitespace-nowrap tabular-nums">{{ \App\Support\Money::format($amount, $currency ?? app(\App\Support\Settings::class)->currency()) }}</span>
