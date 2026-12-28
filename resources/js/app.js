// Small enhancements only: every form works, and is validated by the server, without this.
document.documentElement.classList.add('js');

const country = document.getElementById('country_id');
const region = document.getElementById('region_id');

// Offer only what belongs to the chosen country (and region).
function narrow() {
    for (const el of document.querySelectorAll('[data-country]')) {
        const wrongCountry = country.value !== el.dataset.country;
        const wrongRegion = el.dataset.region && region?.value && region.value !== el.dataset.region;
        const off = Boolean(wrongCountry || wrongRegion);
        el.hidden = off;
        const controls = el.matches('option') ? [el] : el.querySelectorAll('input');
        for (const control of controls) {
            control.disabled = off;
            if (off) control.checked = control.selected = false;
        }
    }
}

if (country && document.querySelector('[data-country]')) {
    country.addEventListener('change', () => {
        const code = document.getElementById('dial_code');
        if (code) code.value = country.selectedOptions[0]?.dataset.dial ?? '';
        narrow();
    });
    region?.addEventListener('change', narrow);
    narrow();
}

for (const button of document.querySelectorAll('[data-show]')) {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.show);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.textContent = show ? 'Hide' : 'Show';
        button.setAttribute('aria-pressed', String(show));
    });
}

// Search suggestions: wait for a pause in typing, and ignore answers that arrive late.
const search = document.querySelector('[data-suggest]');

if (search) {
    let timer;
    search.addEventListener('input', () => {
        clearTimeout(timer);
        const typed = search.value.trim();
        if (typed.length < 2) return;
        timer = setTimeout(async () => {
            const url = new URL(search.dataset.suggest, location.origin);
            url.searchParams.set('q', typed);
            const chosen = document.getElementById('country')?.value;
            if (chosen) url.searchParams.set('country', chosen);
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok || search.value.trim() !== typed) return;
            document.getElementById('suggestions').replaceChildren(
                ...(await response.json()).map((value) => Object.assign(document.createElement('option'), { value })),
            );
        }, 250);
    });
}

// Narrow the list of places as someone types.
const placeFilter = document.querySelector('[data-place-filter]');

placeFilter?.addEventListener('input', () => {
    const wanted = placeFilter.value.trim().toLowerCase();

    for (const group of document.querySelectorAll('[data-place-group]')) {
        const regionMatches = group.querySelector('summary').textContent.toLowerCase().includes(wanted);
        let shown = 0;

        for (const place of group.querySelectorAll('[data-place]')) {
            place.hidden = !regionMatches && !place.textContent.toLowerCase().includes(wanted);
            shown += place.hidden ? 0 : 1;
        }

        group.hidden = shown === 0;
        group.querySelector('details').open = wanted !== '' && shown > 0;
    }
});
