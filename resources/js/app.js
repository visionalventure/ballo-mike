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
