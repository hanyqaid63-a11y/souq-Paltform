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

const galleryDialog = document.querySelector('#feed-lightbox');

if (galleryDialog instanceof HTMLDialogElement) {
    const galleryImage = galleryDialog.querySelector('[data-gallery-current]');
    const galleryCounter = galleryDialog.querySelector('[data-gallery-counter]');
    const previousButton = galleryDialog.querySelector('[data-gallery-previous]');
    const nextButton = galleryDialog.querySelector('[data-gallery-next]');
    let galleryItems = [];
    let currentGalleryIndex = 0;

    const showGalleryImage = () => {
        const currentItem = galleryItems[currentGalleryIndex];

        if (!currentItem || !(galleryImage instanceof HTMLImageElement)) return;

        galleryImage.src = currentItem.href;
        galleryImage.alt = currentItem.dataset.imageAlt || '';
        galleryCounter.textContent = `${currentGalleryIndex + 1} / ${galleryItems.length}`;
        previousButton.disabled = galleryItems.length < 2;
        nextButton.disabled = galleryItems.length < 2;
    };

    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-gallery-image]');

        if (!(opener instanceof HTMLAnchorElement)) return;

        const gallery = opener.closest('[data-post-gallery]');

        if (!gallery) return;

        event.preventDefault();
        galleryItems = Array.from(gallery.querySelectorAll('[data-gallery-image]'));
        currentGalleryIndex = galleryItems.indexOf(opener);
        showGalleryImage();
        galleryDialog.showModal();
    });

    previousButton.addEventListener('click', () => {
        currentGalleryIndex = (currentGalleryIndex - 1 + galleryItems.length) % galleryItems.length;
        showGalleryImage();
    });

    nextButton.addEventListener('click', () => {
        currentGalleryIndex = (currentGalleryIndex + 1) % galleryItems.length;
        showGalleryImage();
    });

    galleryDialog.querySelector('[data-gallery-close]').addEventListener('click', () => {
        galleryDialog.close();
    });

    galleryDialog.addEventListener('click', (event) => {
        if (event.target === galleryDialog) galleryDialog.close();
    });

    document.addEventListener('keydown', (event) => {
        if (!galleryDialog.open || galleryItems.length < 2) return;

        if (event.key === 'ArrowLeft') {
            currentGalleryIndex = (currentGalleryIndex + 1) % galleryItems.length;
            showGalleryImage();
        } else if (event.key === 'ArrowRight') {
            currentGalleryIndex = (currentGalleryIndex - 1 + galleryItems.length) % galleryItems.length;
            showGalleryImage();
        }
    });
}
