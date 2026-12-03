//
import '@fontsource/cairo/400.css';
import '@fontsource/cairo/500.css';
import '@fontsource/cairo/600.css';
import '@fontsource/cairo/700.css';

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/service-worker.js')
            .catch((error) => console.error('تعذر تسجيل عامل خدمة سوق.', error));
    });
}

const installButton = document.querySelector('[data-install-app]');
const installDialog = document.querySelector('[data-install-dialog]');
let installPromptEvent = null;
const isStandalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;

if (installButton instanceof HTMLButtonElement && !isStandalone) {
    installButton.hidden = false;

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        installPromptEvent = event;
    });

    installButton.addEventListener('click', async () => {
        if (!installPromptEvent) {
            if (installDialog instanceof HTMLDialogElement) installDialog.showModal();
            return;
        }

        installPromptEvent.prompt();
        const result = await installPromptEvent.userChoice;
        installPromptEvent = null;

        if (result.outcome === 'accepted') installButton.hidden = true;
    });

    window.addEventListener('appinstalled', () => {
        installButton.hidden = true;
        installPromptEvent = null;
    });
}

if (installDialog instanceof HTMLDialogElement) {
    installDialog.querySelector('[data-install-dialog-close]')?.addEventListener('click', () => installDialog.close());
    installDialog.addEventListener('click', (event) => {
        if (event.target === installDialog) installDialog.close();
    });
}

const prefersDarkMode = window.matchMedia('(prefers-color-scheme: dark)');
const themeStorageKey = 'souq-theme';

const applyTheme = (mode) => {
    const nextMode = mode === 'dark' ? 'dark' : 'light';
    document.documentElement.classList.toggle('dark', nextMode === 'dark');
    document.documentElement.setAttribute('data-theme', nextMode);
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        const icon = button.querySelector('[data-theme-icon]');
        if (icon) {
            icon.textContent = nextMode === 'dark' ? '☀️' : '🌙';
        }
        button.setAttribute('aria-label', nextMode === 'dark' ? 'تبديل إلى الوضع الفاتح' : 'تبديل إلى الوضع الداكن');
    });
};

const savedTheme = localStorage.getItem(themeStorageKey);
applyTheme(savedTheme ?? (prefersDarkMode.matches ? 'dark' : 'light'));

prefersDarkMode.addEventListener?.('change', (event) => {
    if (!localStorage.getItem(themeStorageKey)) {
        applyTheme(event.matches ? 'dark' : 'light');
    }
});

document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const nextMode = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
        localStorage.setItem(themeStorageKey, nextMode);
        applyTheme(nextMode);
    });
});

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

document.querySelectorAll('[data-home-banner-slider]').forEach((slider) => {
    const slides = Array.from(slider.querySelectorAll('[data-home-banner-slide]'));

    if (slides.length < 2) return;

    const reduceMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    const autoplayIntervalMs = 20_000;
    let currentIndex = 0;
    let isPaused = reduceMotionQuery.matches;
    let autoplayTimer = null;

    const showSlide = (index) => {
        currentIndex = (index + slides.length) % slides.length;

        slides.forEach((slide, slideIndex) => {
            slide.hidden = slideIndex !== currentIndex;
        });

        const nextImage = slides[(currentIndex + 1) % slides.length].querySelector('img');

        if (nextImage instanceof HTMLImageElement) nextImage.loading = 'eager';
    };

    const syncAutoplay = () => {
        window.clearInterval(autoplayTimer);

        if (isPaused || document.visibilityState !== 'visible') return;

        autoplayTimer = window.setInterval(() => showSlide(currentIndex + 1), autoplayIntervalMs);
    };

    reduceMotionQuery.addEventListener('change', (event) => {
        isPaused = event.matches;
        syncAutoplay();
    });

    document.addEventListener('visibilitychange', syncAutoplay);
    showSlide(currentIndex);
    syncAutoplay();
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

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

const homePostComposer = document.querySelector('[data-home-post-composer]');

if (homePostComposer instanceof HTMLFormElement) {
    const caption = homePostComposer.querySelector('[data-home-composer-caption]');
    const captionError = homePostComposer.querySelector('[data-home-composer-caption-error]');
    const imagePicker = homePostComposer.querySelector('[data-home-composer-images]');
    const imageCount = homePostComposer.querySelector('[data-home-composer-image-count]');
    const imagePreview = homePostComposer.querySelector('[data-home-composer-preview]');
    const imageError = homePostComposer.querySelector('[data-home-composer-images-error]');
    const clearImagesButton = homePostComposer.querySelector('[data-home-composer-clear-images]');
    const feedback = homePostComposer.querySelector('[data-home-composer-feedback]');
    const submitButton = homePostComposer.querySelector('[data-home-composer-submit]');
    const objectUrls = [];

    const clearImagePreview = () => {
        objectUrls.forEach((url) => URL.revokeObjectURL(url));
        objectUrls.length = 0;
        imagePreview?.replaceChildren();
    };

    const renderSelectedImages = () => {
        if (!(imagePicker instanceof HTMLInputElement) || !(imagePreview instanceof HTMLElement)) return;

        clearImagePreview();
        const files = Array.from(imagePicker.files || []);
        const maximumImages = Number(homePostComposer.dataset.maxImages);
        const maximumSize = Number(homePostComposer.dataset.maxSize);

        if (imageCount) imageCount.textContent = files.length ? `${files.length} / ${maximumImages}` : '';
        if (clearImagesButton instanceof HTMLButtonElement) clearImagesButton.hidden = files.length === 0;
        if (imageError) {
            imageError.textContent = files.length === 0
                ? homePostComposer.dataset.noImagesMessage || ''
                : files.length > maximumImages
                    ? homePostComposer.dataset.tooManyImagesMessage || ''
                    : files.some((file) => file.size > maximumSize)
                        ? homePostComposer.dataset.imageTooLargeMessage || ''
                        : '';
        }

        files.slice(0, maximumImages).forEach((file) => {
            const imageUrl = URL.createObjectURL(file);
            objectUrls.push(imageUrl);

            const image = document.createElement('img');
            image.src = imageUrl;
            image.alt = file.name;
            image.className = 'aspect-square w-full rounded-xl border border-[var(--page-border)] object-cover';
            imagePreview.append(image);
        });
    };

    imagePicker?.addEventListener('change', renderSelectedImages);
    clearImagesButton?.addEventListener('click', () => {
        if (imagePicker instanceof HTMLInputElement) imagePicker.value = '';
        renderSelectedImages();
    });

    homePostComposer.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!(caption instanceof HTMLTextAreaElement) || !(imagePicker instanceof HTMLInputElement) || !(submitButton instanceof HTMLButtonElement)) return;

        if (captionError) captionError.textContent = '';
        if (imageError) imageError.textContent = '';
        if (feedback) {
            feedback.textContent = '';
            feedback.classList.remove('text-emerald-700', 'text-[var(--page-danger)]');
        }

        const files = Array.from(imagePicker.files || []);
        const maximumImages = Number(homePostComposer.dataset.maxImages);
        const maximumSize = Number(homePostComposer.dataset.maxSize);

        if (files.length === 0 || files.length > maximumImages || files.some((file) => file.size > maximumSize)) {
            renderSelectedImages();
            return;
        }

        submitButton.disabled = true;
        homePostComposer.setAttribute('aria-busy', 'true');
        if (feedback) feedback.textContent = homePostComposer.dataset.sendingMessage || '';

        try {
            const response = await fetch(homePostComposer.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                },
                credentials: 'same-origin',
                body: new FormData(homePostComposer),
            });
            const payload = await response.json();

            if (!response.ok) {
                const captionMessage = payload.errors?.caption?.[0] || '';
                const imageMessages = Object.entries(payload.errors || {})
                    .filter(([field]) => field === 'images' || field.startsWith('images.'))
                    .flatMap(([, messages]) => messages);

                if (captionError) captionError.textContent = captionMessage;
                if (imageError) imageError.textContent = imageMessages[0] || '';
                throw new Error(captionMessage || imageMessages[0] || payload.message || 'تعذر إرسال المنشور.');
            }

            homePostComposer.reset();
            clearImagePreview();
            renderSelectedImages();
            if (imageError) imageError.textContent = '';
            caption.style.height = '';
            if (feedback) {
                feedback.textContent = payload.message || homePostComposer.dataset.successMessage || '';
                feedback.classList.add('text-emerald-700');
            }
        } catch (error) {
            if (feedback) {
                feedback.textContent = error instanceof Error ? error.message : 'تعذر إرسال المنشور.';
                feedback.classList.remove('text-emerald-700');
                feedback.classList.add('text-[var(--page-danger)]');
            }
        } finally {
            submitButton.disabled = false;
            homePostComposer.removeAttribute('aria-busy');
        }
    });
}

const updateCommentCount = (card, count) => {
    const counter = card.querySelector('[data-comment-count]');
    if (counter) counter.textContent = String(count);
};

const setCommentError = (container, message) => {
    const error = container.querySelector('[data-comments-load-error]');
    if (!error) return;

    error.textContent = message || '';
    error.classList.toggle('hidden', !message);
};

const readJson = async (response) => {
    const payload = await response.json();

    if (!response.ok) {
        const message = payload.errors?.body?.[0] || payload.message || 'تعذر تنفيذ الطلب.';
        throw new Error(message);
    }

    return payload;
};

const fetchCommentPage = async (panel, page, replace = false) => {
    const card = panel.closest('[data-post-card]');
    const toggle = card?.querySelector('[data-comments-toggle]');
    const list = panel.querySelector('[data-comment-list]');
    const loadMore = panel.querySelector('[data-comments-more]');

    if (!card || !toggle || !list || !loadMore) return;

    const url = new URL(toggle.dataset.commentsUrl, window.location.href);
    url.searchParams.set('page', String(page));
    list.setAttribute('aria-busy', 'true');
    loadMore.disabled = true;
    setCommentError(panel, '');

    try {
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        const payload = await readJson(response);
        const template = document.createElement('template');
        template.innerHTML = payload.html;
        const wrapper = template.content.querySelector('[data-comment-fragment]');

        if (!wrapper) throw new Error('تعذر تحميل التعليقات.');

        if (replace) list.replaceChildren();
        list.querySelector('[data-comment-empty]')?.remove();
        Array.from(wrapper.children).forEach((item) => list.append(item));
        panel.dataset.commentsLoaded = 'true';
        panel.dataset.nextPage = payload.next_page ? String(payload.next_page) : '';
        panel.dataset.hasMore = payload.has_more ? 'true' : 'false';
        loadMore.hidden = !payload.has_more;
    } catch (error) {
        setCommentError(panel, error.message);
    } finally {
        list.setAttribute('aria-busy', 'false');
        loadMore.disabled = false;
    }
};

const updateCommentInput = (input) => {
    const form = input.closest('[data-comment-form]');
    const replyForm = input.closest('[data-comment-reply-form]');
    const counter = (form || replyForm)?.querySelector('[data-comment-counter]');

    input.style.height = 'auto';
    input.style.height = `${Math.min(input.scrollHeight, 144)}px`;
    if (counter) counter.textContent = `${Array.from(input.value).length} / ${input.maxLength}`;
};

document.querySelectorAll('[data-comment-input]').forEach((input) => {
    if (input instanceof HTMLTextAreaElement) updateCommentInput(input);
});

document.addEventListener('input', (event) => {
    if (event.target instanceof HTMLTextAreaElement && event.target.matches('[data-comment-input]')) {
        updateCommentInput(event.target);
    }
});

document.addEventListener('click', async (event) => {
    const toggle = event.target.closest('[data-comments-toggle]');
    if (toggle instanceof HTMLAnchorElement) {
        const card = toggle.closest('[data-post-card]');
        const panel = card?.querySelector('[data-inline-comments]');

        if (!card || !panel) return;

        event.preventDefault();
        const expanded = toggle.getAttribute('aria-expanded') === 'true';
        toggle.setAttribute('aria-expanded', (!expanded).toString());
        panel.hidden = expanded;

        if (!expanded && panel.dataset.commentsLoaded !== 'true') {
            await fetchCommentPage(panel, 1, true);
        }

        return;
    }

    const loadMore = event.target.closest('[data-comments-more]');
    if (loadMore instanceof HTMLButtonElement) {
        const panel = loadMore.closest('[data-inline-comments]');
        if (panel && panel.dataset.nextPage) {
            await fetchCommentPage(panel, Number(panel.dataset.nextPage));
        }
    }
});

document.addEventListener('submit', async (event) => {
    const form = event.target;

    if (form instanceof HTMLFormElement && form.matches('[data-comment-reply-form]')) {
        const parent = form.closest('[data-comment-id]');
        const panel = form.closest('[data-inline-comments]');
        const submitButton = form.querySelector('button[type="submit"]');
        const formError = form.querySelector('[data-comment-error]');

        if (!parent || !panel) return;

        event.preventDefault();
        if (submitButton) submitButton.disabled = true;
        if (formError) formError.textContent = '';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                },
                credentials: 'same-origin',
                body: new FormData(form),
            });
            const payload = await readJson(response);
            const template = document.createElement('template');
            template.innerHTML = payload.html;
            const reply = template.content.querySelector('[data-comment-id]');
            const repliesList = parent.querySelector('[data-replies-list]');
            const replyCount = parent.querySelector('[data-reply-count]');
            const card = panel.closest('[data-post-card]');

            if (!reply || !repliesList || !replyCount) throw new Error('تعذر إضافة الرد.');

            parent.querySelector('[data-replies-empty]')?.remove();
            repliesList.append(reply);
            reply.querySelector('[data-comment-input]')?.dispatchEvent(new Event('input', { bubbles: true }));
            replyCount.textContent = `(${payload.reply_count})`;
            if (card) updateCommentCount(card, payload.count);
            form.reset();
            form.querySelector('[data-comment-input]')?.dispatchEvent(new Event('input', { bubbles: true }));
        } catch (error) {
            if (formError) formError.textContent = error.message;
        } finally {
            if (submitButton) submitButton.disabled = false;
        }

        return;
    }

    if (form instanceof HTMLFormElement && form.matches('[data-comment-form]')) {
        const panel = form.closest('[data-inline-comments]');
        if (!panel) return;

        event.preventDefault();
        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) submitButton.disabled = true;
        const formError = form.querySelector('[data-comment-error]');
        if (formError) formError.textContent = '';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                },
                credentials: 'same-origin',
                body: new FormData(form),
            });
            const payload = await readJson(response);
            const card = panel.closest('[data-post-card]');
            const list = panel.querySelector('[data-comment-list]');
            const template = document.createElement('template');
            template.innerHTML = payload.html;
            const comment = template.content.querySelector('[data-comment-id]');

            if (!card || !list || !comment) throw new Error('تعذر إضافة التعليق.');

            list.querySelector('[data-comment-empty]')?.remove();
            list.prepend(comment);
            panel.dataset.commentsLoaded = 'true';
            form.reset();
            form.querySelector('[data-comment-input]')?.dispatchEvent(new Event('input', { bubbles: true }));
            updateCommentCount(card, payload.count);
            setCommentError(panel, '');
        } catch (error) {
            if (formError) formError.textContent = error.message;
        } finally {
            if (submitButton) submitButton.disabled = false;
        }

        return;
    }

    if (form instanceof HTMLFormElement && form.matches('[data-comment-update-form]')) {
        const comment = form.closest('[data-comment-id]');
        const panel = form.closest('[data-inline-comments]');
        const submitButton = form.querySelector('button[type="submit"]');
        const formError = form.querySelector('[data-comment-edit-error]');

        if (!comment || !panel) return;

        event.preventDefault();
        if (submitButton) submitButton.disabled = true;
        if (formError) formError.textContent = '';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                },
                credentials: 'same-origin',
                body: new FormData(form),
            });
            const payload = await readJson(response);
            const template = document.createElement('template');
            template.innerHTML = payload.html;
            const updatedComment = template.content.querySelector('[data-comment-id]');

            if (!updatedComment) throw new Error('تعذر تعديل التعليق.');

            comment.replaceWith(updatedComment);
        } catch (error) {
            if (formError) formError.textContent = error.message;
        } finally {
            if (submitButton) submitButton.disabled = false;
        }

        return;
    }

    if (!(form instanceof HTMLFormElement) || !form.matches('[data-comment-delete-form]')) return;

    const comment = form.closest('[data-comment-id]');
    const panel = form.closest('[data-inline-comments]');
    if (!comment || !panel) return;

    event.preventDefault();

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
            },
            credentials: 'same-origin',
            body: new FormData(form),
        });
        const payload = await readJson(response);
        const card = panel.closest('[data-post-card]');
        comment.remove();
        if (card) updateCommentCount(card, payload.count);
        if (comment.dataset.commentParentId) {
            const parent = panel.querySelector(`[data-comment-id="${comment.dataset.commentParentId}"]`);
            const replyCount = parent?.querySelector('[data-reply-count]');
            const repliesList = parent?.querySelector('[data-replies-list]');
            if (replyCount && repliesList) {
                const nextReplyCount = Math.max(0, Number(replyCount.textContent.replace(/\D/g, '')) - 1);
                replyCount.textContent = `(${nextReplyCount})`;

                if (nextReplyCount === 0) {
                    const section = repliesList.parentElement;
                    const emptyMessage = document.createElement('p');
                    emptyMessage.className = 'text-xs text-[var(--page-text-muted)]';
                    emptyMessage.dataset.repliesEmpty = '';
                    emptyMessage.textContent = section.dataset.repliesEmptyText;
                    section.prepend(emptyMessage);
                }
            }
        }
    } catch (error) {
        setCommentError(panel, error.message);
    }
});
