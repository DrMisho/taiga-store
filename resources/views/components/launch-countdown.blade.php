@php
    $timezone = config('marketplace.display_timezone', 'Asia/Damascus');
    $launchAtRaw = config('marketplace.launch_at', '2026-04-01 00:00:00');
    $target = \Carbon\CarbonImmutable::parse($launchAtRaw, $timezone);
    $remaining = max(0, $target->getTimestamp() - now()->getTimestamp());

    $days = intdiv($remaining, 86400);
    $hours = intdiv($remaining % 86400, 3600);
    $minutes = intdiv($remaining % 3600, 60);
    $seconds = $remaining % 60;
    $isLaunched = $remaining === 0;
    $launchDateLabel = $target->format('Y-m-d');
@endphp

<div {{ $attributes->merge(['class' => 'launch-countdown']) }}
     data-launch-countdown
     data-target="{{ $target->toIso8601String() }}"
     role="timer"
     aria-live="off">
    <div class="launch-countdown-heading">
        <span class="launch-countdown-icon" aria-hidden="true">
            <x-icon name="clock" class="size-4" />
        </span>
        <div class="launch-countdown-copy">
            <span class="launch-countdown-title" data-countdown-title>
                {{ $isLaunched ? 'تم إطلاق النظام' : 'العد التنازلي لإطلاق النظام' }}
            </span>
            <span class="launch-countdown-date ltr-text">{{ $launchDateLabel }}</span>
        </div>
    </div>

    <div class="launch-countdown-units" aria-label="الوقت المتبقي لإطلاق النظام">
        <div class="launch-countdown-unit">
            <span class="launch-countdown-value" data-countdown-days>{{ str_pad((string) $days, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="launch-countdown-label">يوم</span>
        </div>
        <span class="launch-countdown-sep" aria-hidden="true">:</span>
        <div class="launch-countdown-unit">
            <span class="launch-countdown-value" data-countdown-hours>{{ str_pad((string) $hours, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="launch-countdown-label">ساعة</span>
        </div>
        <span class="launch-countdown-sep" aria-hidden="true">:</span>
        <div class="launch-countdown-unit">
            <span class="launch-countdown-value" data-countdown-minutes>{{ str_pad((string) $minutes, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="launch-countdown-label">دقيقة</span>
        </div>
        <span class="launch-countdown-sep" aria-hidden="true">:</span>
        <div class="launch-countdown-unit">
            <span class="launch-countdown-value" data-countdown-seconds>{{ str_pad((string) $seconds, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="launch-countdown-label">ثانية</span>
        </div>
    </div>
</div>

@once
    @php($cspNonce = \Illuminate\Support\Facades\Vite::cspNonce())
    <style @if ($cspNonce) nonce="{{ $cspNonce }}" @endif>
        .launch-countdown { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem 1.25rem; width: 100%; }
        .launch-countdown-heading { display: flex; align-items: center; gap: 0.625rem; min-width: 0; }
        .launch-countdown-icon { display: grid; place-items: center; width: 2rem; height: 2rem; flex-shrink: 0; border-radius: 0.625rem; background-color: #f0f9f4; color: #1f5d43; border: 1px solid #b9e1ca; }
        .launch-countdown-copy { display: flex; flex-wrap: wrap; align-items: baseline; gap: 0.25rem 0.5rem; }
        .launch-countdown-title { font-size: 0.875rem; font-weight: 700; color: #1c1917; }
        .launch-countdown-date { font-size: 0.75rem; font-weight: 600; color: #267452; background-color: #f0f9f4; border: 1px solid #dbf0e3; border-radius: 0.375rem; padding: 0.125rem 0.45rem; }
        .launch-countdown-units { display: flex; align-items: center; gap: 0.375rem; }
        .launch-countdown-unit { display: flex; flex-direction: column; align-items: center; justify-content: center; min-width: 3.125rem; padding: 0.25rem 0.5rem; border-radius: 0.625rem; border: 1px solid #b9e1ca; background-color: #f0f9f4; }
        .launch-countdown-value { font-size: 0.9375rem; line-height: 1.2; font-weight: 800; color: #173d2e; font-variant-numeric: tabular-nums; }
        .launch-countdown-label { font-size: 0.625rem; line-height: 1.2; font-weight: 600; color: #1f5d43; margin-top: 0.125rem; }
        .launch-countdown-sep { font-size: 0.875rem; font-weight: 700; color: #8acaa9; }
    </style>
    <script @if ($cspNonce) nonce="{{ $cspNonce }}" @endif>
        (() => {
            if (window.__taigaLaunchCountdownBound) {
                return;
            }
            window.__taigaLaunchCountdownBound = true;

            const pad = (value) => String(value).padStart(2, '0');

            const updateCountdown = (el) => {
                const targetMs = Date.parse(el.dataset.target || '');
                if (Number.isNaN(targetMs)) {
                    return;
                }

                const diffSec = Math.max(0, Math.floor((targetMs - Date.now()) / 1000));
                const days = Math.floor(diffSec / 86400);
                const hours = Math.floor((diffSec % 86400) / 3600);
                const minutes = Math.floor((diffSec % 3600) / 60);
                const seconds = diffSec % 60;

                const daysEl = el.querySelector('[data-countdown-days]');
                const hoursEl = el.querySelector('[data-countdown-hours]');
                const minutesEl = el.querySelector('[data-countdown-minutes]');
                const secondsEl = el.querySelector('[data-countdown-seconds]');
                const titleEl = el.querySelector('[data-countdown-title]');

                if (daysEl) daysEl.textContent = pad(days);
                if (hoursEl) hoursEl.textContent = pad(hours);
                if (minutesEl) minutesEl.textContent = pad(minutes);
                if (secondsEl) secondsEl.textContent = pad(seconds);

                if (titleEl) {
                    titleEl.textContent = diffSec === 0
                        ? 'تم إطلاق النظام'
                        : 'العد التنازلي لإطلاق النظام';
                }
            };

            const tickAll = () => {
                document.querySelectorAll('[data-launch-countdown]').forEach(updateCountdown);
            };

            tickAll();
            window.setInterval(tickAll, 1000);
        })();
    </script>
@endonce
