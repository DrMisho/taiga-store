/*
 | The portals are server-rendered and work without JavaScript. These small
 | progressive enhancements are all the script there is. Everything is wired
 | through data attributes: the Content-Security-Policy forbids inline handlers.
 */

// 1. Ask before a destructive form is submitted: <form data-confirm="...">
document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

// 2. Preview a chosen image: <input type="file" data-preview="#target">
document.addEventListener('change', (event) => {
    const input = event.target;
    const target = input.dataset?.preview && document.querySelector(input.dataset.preview);

    if (!target || !input.files?.length) {
        return;
    }

    target.replaceChildren(
        ...[...input.files].map((file) => {
            const image = document.createElement('img');
            image.src = URL.createObjectURL(file);
            image.alt = '';
            image.className = 'h-20 w-20 rounded-lg border border-stone-200 object-cover';
            image.addEventListener('load', () => URL.revokeObjectURL(image.src), { once: true });

            return image;
        }),
    );
});

// 3. Repeatable rows (product specifications):
//    <div data-repeater data-max="20"> <template>…__INDEX__…</template>
//      <div data-repeater-rows>…</div> <button data-repeater-add> </div>
document.addEventListener('click', (event) => {
    const add = event.target.closest('[data-repeater-add]');
    const remove = event.target.closest('[data-repeater-remove]');

    if (remove) {
        remove.closest('[data-repeater-row]')?.remove();

        return;
    }

    if (!add) {
        return;
    }

    const repeater = add.closest('[data-repeater]');
    const rows = repeater.querySelector('[data-repeater-rows]');

    if (rows.children.length >= Number(repeater.dataset.max ?? Infinity)) {
        return;
    }

    // A timestamp keeps the field names unique without renumbering rows.
    const html = repeater.querySelector('template').innerHTML.replaceAll('__INDEX__', `n${Date.now()}`);
    rows.insertAdjacentHTML('beforeend', html);
    rows.lastElementChild.querySelector('select, input')?.focus();
});

// 4 & 5. Product form enhancements: specification custom input + USD/SYP switch preview.
if (!window.__taigaProductFormBound) {
    window.__taigaProductFormBound = true;

    const syncSpecRow = (select, shouldFocus = false) => {
        const row = select.closest('[data-repeater-row]');
        const wrap = row?.querySelector('[data-spec-custom-wrap]');
        const customInput = row?.querySelector('[data-spec-custom]');
        const valueInput = row?.querySelector('[data-spec-value]');

        if (!wrap || !customInput) {
            return;
        }

        const isCustom = select.value === '__custom__';
        wrap.hidden = !isCustom;
        wrap.classList.toggle('hidden', !isCustom);

        if (isCustom) {
            if (shouldFocus) {
                customInput.focus();
            }
        } else {
            customInput.value = '';

            if (shouldFocus && select.value !== '') {
                valueInput?.focus();
            }
        }
    };

    document.addEventListener('change', (event) => {
        const select = event.target.closest?.('[data-spec-select]');

        if (select) {
            syncSpecRow(select, true);
        }
    });

    document.querySelectorAll('[data-spec-select]').forEach((select) => syncSpecRow(select, false));

    const PRICE_PATTERN = /^\d{1,10}(?:\.\d{1,2})?$/;

    const toMinor = (value) => {
        const trimmed = String(value ?? '').trim();

        if (!PRICE_PATTERN.test(trimmed)) {
            return null;
        }

        const [whole, fraction = ''] = trimmed.split('.');

        return BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0'));
    };

    const formatMinor = (minor) => {
        const whole = (minor / 100n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        const fraction = (minor % 100n).toString().padStart(2, '0');

        return fraction === '00' ? whole : `${whole}.${fraction}`;
    };

    const refreshCurrencyPreview = (container) => {
        const toggle = container.querySelector('[data-currency-switch]');
        const priceInput = container.querySelector('[data-price-input]');
        const preview = container.querySelector('[data-price-preview]');
        const amountEl = container.querySelector('[data-price-preview-amount]');
        const hintEl = container.querySelector('[data-currency-hint]');
        const labelEl = container.querySelector('[data-price-currency-label]');

        if (!toggle || !priceInput || !preview || !amountEl) {
            return;
        }

        const isUsd = toggle.checked;
        preview.hidden = !isUsd;
        preview.classList.toggle('hidden', !isUsd);

        if (hintEl) {
            hintEl.textContent = isUsd
                ? 'سيظهر للمشتري تلقائيًا بالليرة السورية.'
                : 'السعر بالليرة السورية (ل.س).';
        }

        if (labelEl) {
            labelEl.textContent = isUsd ? 'السعر (USD)' : 'السعر (ل.س)';
        }

        if (!isUsd) {
            return;
        }

        const priceMinor = toMinor(priceInput.value);
        const rateMinor = toMinor(container.dataset.exchangeRate);

        if (priceMinor === null || priceMinor <= 0n || rateMinor === null || rateMinor <= 0n) {
            amountEl.textContent = 'أدخل السعر بالدولار لعرض القيمة بالليرة السورية';

            return;
        }

        const convertedMinor = (priceMinor * rateMinor + 50n) / 100n;
        amountEl.textContent = `السعر بالليرة السورية: ${formatMinor(convertedMinor)} ل.س`;
    };

    const handleCurrencyEvent = (event) => {
        const container = event.target.closest?.('[data-currency-price]');

        if (container) {
            refreshCurrencyPreview(container);
        }
    };

    document.addEventListener('input', handleCurrencyEvent);
    document.addEventListener('change', handleCurrencyEvent);
    document.querySelectorAll('[data-currency-price]').forEach(refreshCurrencyPreview);
}

// 6. System launch countdown timer in the header.
if (!window.__taigaLaunchCountdownBound) {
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

        if (daysEl) {
            daysEl.textContent = pad(days);
        }
        if (hoursEl) {
            hoursEl.textContent = pad(hours);
        }
        if (minutesEl) {
            minutesEl.textContent = pad(minutes);
        }
        if (secondsEl) {
            secondsEl.textContent = pad(seconds);
        }
        if (titleEl) {
            titleEl.textContent = diffSec === 0
                ? 'تم إطلاق النظام'
                : 'العد التنازلي لإطلاق النظام';
        }
    };

    const tickCountdowns = () => {
        document.querySelectorAll('[data-launch-countdown]').forEach(updateCountdown);
    };

    if (document.querySelector('[data-launch-countdown]')) {
        tickCountdowns();
        window.setInterval(tickCountdowns, 1000);
    }
}

// 7. Storefront promotional banner carousel.
if (!window.__taigaBannerCarouselBound) {
    window.__taigaBannerCarouselBound = true;

    document.querySelectorAll('[data-banner-carousel]').forEach((carousel) => {
        const slides = Array.from(carousel.querySelectorAll('[data-banner-slide]'));
        const dots = Array.from(carousel.querySelectorAll('[data-banner-dot]'));

        if (slides.length <= 1) {
            return;
        }

        let current = 0;

        const goTo = (index) => {
            current = (index + slides.length) % slides.length;

            slides.forEach((slide, i) => {
                const active = i === current;
                slide.classList.toggle('opacity-100', active);
                slide.classList.toggle('z-10', active);
                slide.classList.toggle('opacity-0', !active);
                slide.classList.toggle('pointer-events-none', !active);
                slide.classList.toggle('z-0', !active);
            });

            dots.forEach((dot, i) => {
                const active = i === current;
                dot.classList.toggle('w-6', active);
                dot.classList.toggle('bg-[#3DB582]', active);
                dot.classList.toggle('w-2', !active);
                dot.classList.toggle('bg-white/35', !active);
            });
        };

        carousel.querySelector('[data-banner-prev]')?.addEventListener('click', () => goTo(current - 1));
        carousel.querySelector('[data-banner-next]')?.addEventListener('click', () => goTo(current + 1));
        dots.forEach((dot, idx) => dot.addEventListener('click', () => goTo(idx)));

        let timer = window.setInterval(() => goTo(current + 1), 6000);
        carousel.addEventListener('mouseenter', () => window.clearInterval(timer));
        carousel.addEventListener('mouseleave', () => {
            timer = window.setInterval(() => goTo(current + 1), 6000);
        });
    });
}

// 8. Storefront product gallery thumbnail switcher.
if (!window.__taigaGalleryBound) {
    window.__taigaGalleryBound = true;

    document.addEventListener('click', (event) => {
        const thumb = event.target.closest?.('[data-gallery-thumb]');

        if (!thumb) {
            return;
        }

        const gallery = thumb.closest('[data-product-gallery]');
        const main = gallery?.querySelector('[data-gallery-main]');

        if (!main) {
            return;
        }

        main.src = thumb.dataset.galleryThumb;

        gallery.querySelectorAll('[data-gallery-thumb]').forEach((btn) => {
            btn.classList.remove('border-[#0F2744]');
            btn.classList.add('border-[#E1E5EC]');
        });

        thumb.classList.remove('border-[#E1E5EC]');
        thumb.classList.add('border-[#0F2744]');
    });
}

