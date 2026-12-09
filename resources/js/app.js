/*
 | The portals are server-rendered and work without JavaScript. These three
 | small progressive enhancements are all the script there is. Everything is
 | wired through data attributes: the Content-Security-Policy forbids inline
 | handlers.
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
    rows.lastElementChild.querySelector('input')?.focus();
});
