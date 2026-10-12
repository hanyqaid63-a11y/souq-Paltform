//
import '@fontsource/cairo/400.css';
import '@fontsource/cairo/500.css';
import '@fontsource/cairo/600.css';
import '@fontsource/cairo/700.css';

document.querySelectorAll('form').forEach((form) => {
    const values = {
        screen: `${window.screen.width}x${window.screen.height}`,
        timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
        language: navigator.language,
        cores: navigator.hardwareConcurrency,
        memory: navigator.deviceMemory,
        platform: navigator.platform,
    };

    form.querySelectorAll('[data-client-signal]').forEach((input) => {
        const value = values[input.dataset.clientSignal];

        if (value !== undefined && value !== null) {
            input.value = String(value);
        }
    });
});

document.querySelectorAll('[data-whatsapp-same]').forEach((checkbox) => {
    const field = document.querySelector('[data-whatsapp-field]');
    const input = document.querySelector('#whatsapp_number');

    const updateWhatsappField = () => {
        field.hidden = checkbox.checked;
        field.setAttribute('aria-hidden', checkbox.checked.toString());
        input.disabled = checkbox.checked;
        input.required = !checkbox.checked;
    };

    checkbox.addEventListener('change', updateWhatsappField);
    updateWhatsappField();
});

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.querySelector(`#${button.dataset.passwordToggle}`);
    const label = button.querySelector('[data-password-toggle-label]');

    button.addEventListener('click', () => {
        const isVisible = input.type === 'text';

        input.type = isVisible ? 'password' : 'text';
        button.setAttribute('aria-pressed', (!isVisible).toString());
        const nextLabel = isVisible ? button.dataset.showLabel : button.dataset.hideLabel;
        button.setAttribute('aria-label', nextLabel);
        label.textContent = nextLabel;
    });
});
