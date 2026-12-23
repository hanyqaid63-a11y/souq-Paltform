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

const feedGrid = document.querySelector('[data-feed-grid]');
const feedLoader = document.querySelector('[data-feed-loader]');

if (feedGrid instanceof HTMLElement && feedLoader instanceof HTMLButtonElement) {
    let isLoadingFeed = false;

    const loadNextFeedPage = async () => {
        if (isLoadingFeed) return;

        isLoadingFeed = true;
        feedObserver.unobserve(feedLoader);
        feedLoader.textContent = feedLoader.dataset.loadingLabel;

        try {
            const url = new URL(window.location.href);
            url.searchParams.set('page', feedLoader.dataset.nextPage);

            const response = await fetch(url, { credentials: 'same-origin' });

            if (!response.ok) throw new Error('Unable to load the next feed page.');

            const nextDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextLoader = nextDocument.querySelector('[data-feed-loader]');

            nextDocument.querySelectorAll('[data-feed-grid] > [data-post-card]').forEach((card) => {
                if (!feedGrid.querySelector(`[data-post-id="${card.dataset.postId}"]`)) {
                    feedGrid.append(card);
                }
            });

            if (nextLoader instanceof HTMLElement) {
                feedLoader.dataset.nextPage = nextLoader.dataset.nextPage;
                feedObserver.observe(feedLoader);
            } else {
                feedLoader.remove();
            }
        } catch {
            feedLoader.textContent = feedLoader.dataset.retryLabel;
        } finally {
            isLoadingFeed = false;
        }
    };

    const feedObserver = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) loadNextFeedPage();
    }, { rootMargin: '600px' });

    feedLoader.addEventListener('click', loadNextFeedPage);
    feedObserver.observe(feedLoader);
}

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

const navbarSearchShell = document.querySelector('[data-navbar-shell]');
const navbarSearchToggles = document.querySelectorAll('[data-navbar-search-toggle]');
const navbarSearchPanel = navbarSearchShell?.querySelector('[data-navbar-search-panel]');
const navbarSearchInput = navbarSearchShell?.querySelector('[data-navbar-search-input]');
const navbarSearchForm = navbarSearchShell?.querySelector('[data-navbar-search-form]');
const navbarSearchHistory = navbarSearchShell?.querySelector('[data-navbar-search-history]');
const navbarSearchEmpty = navbarSearchShell?.querySelector('[data-navbar-search-empty]');
const navbarSearchClear = navbarSearchShell?.querySelector('[data-navbar-search-clear]');
const popularHashtagList = navbarSearchShell?.querySelector('[data-popular-hashtags]');
const popularHashtagsEmpty = navbarSearchShell?.querySelector('[data-popular-hashtags-empty]');
const navbarSearchStorageKey = 'souq-search-history';

if (
    navbarSearchShell instanceof HTMLElement
    && navbarSearchToggles instanceof NodeList
    && navbarSearchPanel instanceof HTMLElement
    && navbarSearchInput instanceof HTMLInputElement
    && navbarSearchForm instanceof HTMLFormElement
    && navbarSearchHistory instanceof HTMLUListElement
    && navbarSearchEmpty instanceof HTMLElement
    && navbarSearchClear instanceof HTMLButtonElement
    && popularHashtagList instanceof HTMLElement
    && popularHashtagsEmpty instanceof HTMLElement
) {
    let popularHashtagsLoaded = false;

    const readSearchHistory = () => {
        try {
            const history = JSON.parse(localStorage.getItem(navbarSearchStorageKey) || '[]');
            return Array.isArray(history) ? history.filter((term) => typeof term === 'string') : [];
        } catch {
            return [];
        }
    };

    const saveSearchHistory = (history) => {
        try {
            localStorage.setItem(navbarSearchStorageKey, JSON.stringify(history));
        } catch {}
    };

    const renderSearchHistory = () => {
        const history = readSearchHistory();
        navbarSearchHistory.replaceChildren();
        navbarSearchEmpty.hidden = history.length > 0;
        navbarSearchClear.hidden = history.length === 0;

        history.forEach((term) => {
            const item = document.createElement('li');
            item.className = 'flex items-center gap-2 rounded-xl p-1 transition hover:bg-[var(--page-surface-soft)]';

            const selectButton = document.createElement('button');
            selectButton.type = 'button';
            selectButton.dataset.searchTerm = term;
            selectButton.className = 'flex min-w-0 flex-1 items-center gap-3 rounded-lg px-2 py-2 text-start text-sm text-[var(--page-text)]';
            selectButton.innerHTML = '<span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-[var(--page-surface-soft)]" aria-hidden="true">◷</span>';
            const termLabel = document.createElement('span');
            termLabel.className = 'truncate';
            termLabel.textContent = term;
            selectButton.append(termLabel);

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.dataset.removeSearchTerm = term;
            removeButton.className = 'inline-flex size-9 shrink-0 items-center justify-center rounded-full text-lg text-[var(--page-text-muted)] hover:bg-[var(--page-border)] hover:text-[var(--page-text)]';
            removeButton.setAttribute('aria-label', navbarSearchHistory.dataset.removeLabel || 'Remove search');
            removeButton.textContent = '×';

            item.append(selectButton, removeButton);
            navbarSearchHistory.append(item);
        });
    };

    const loadPopularHashtags = async () => {
        if (popularHashtagsLoaded) return;

        try {
            const response = await fetch(navbarSearchPanel.dataset.popularHashtagsUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) throw new Error('Unable to load hashtags.');

            const payload = await response.json();
            const hashtags = Array.isArray(payload.hashtags) ? payload.hashtags : [];
            popularHashtagList.replaceChildren();

            hashtags.forEach((hashtag) => {
                if (typeof hashtag.tag !== 'string' || typeof hashtag.count !== 'number') return;

                const button = document.createElement('button');
                button.type = 'button';
                button.dataset.popularHashtag = hashtag.tag;
                button.className = 'inline-flex min-h-9 items-center gap-2 rounded-full border border-[var(--page-border)] bg-[var(--page-surface-soft)] px-3 py-1.5 text-xs font-semibold text-[var(--page-text)] transition hover:border-[var(--page-accent)] hover:text-[var(--page-accent-strong)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]';

                const tag = document.createElement('span');
                tag.textContent = `#${hashtag.tag}`;
                const count = document.createElement('span');
                count.className = 'text-[10px] text-[var(--page-text-muted)]';
                count.textContent = (popularHashtagList.dataset.countLabel || ':count')
                    .replace(':count', String(hashtag.count));
                button.append(tag, count);
                popularHashtagList.append(button);
            });

            popularHashtagsEmpty.hidden = popularHashtagList.childElementCount > 0;
            popularHashtagsLoaded = true;
        } catch {
            popularHashtagsEmpty.textContent = popularHashtagList.dataset.errorLabel || '';
            popularHashtagsEmpty.hidden = false;
        }
    };

    const closeSearchPanel = () => {
        navbarSearchPanel.hidden = true;
        navbarSearchToggles.forEach((toggle) => toggle.setAttribute('aria-expanded', 'false'));
    };

    const positionSearchPanel = (trigger) => {
        if (window.matchMedia('(min-width: 768px)').matches && trigger instanceof HTMLElement) {
            const triggerBounds = trigger.getBoundingClientRect();
            navbarSearchPanel.style.right = `${Math.max(12, window.innerWidth - triggerBounds.right)}px`;
            navbarSearchPanel.style.left = 'auto';
            navbarSearchPanel.style.top = `${triggerBounds.bottom + 8}px`;
            navbarSearchPanel.style.bottom = 'auto';
            navbarSearchPanel.style.width = 'min(24rem, calc(100vw - 1.5rem))';
            return;
        }

        ['right', 'left', 'top', 'bottom', 'width'].forEach((property) => navbarSearchPanel.style.removeProperty(property));
    };

    navbarSearchToggles.forEach((toggle) => toggle.addEventListener('click', (event) => {
        const shouldOpen = navbarSearchPanel.hidden;
        navbarSearchPanel.hidden = !shouldOpen;
        navbarSearchToggles.forEach((searchToggle) => searchToggle.setAttribute('aria-expanded', String(shouldOpen)));

        if (shouldOpen) {
            positionSearchPanel(event.currentTarget);
            renderSearchHistory();
            loadPopularHashtags();
            navbarSearchInput.focus();
        }
    }));

    window.addEventListener('resize', () => {
        if (!navbarSearchPanel.hidden) {
            const visibleTrigger = Array.from(navbarSearchToggles).find((toggle) => toggle.getClientRects().length > 0);
            positionSearchPanel(visibleTrigger);
        }
    });

    navbarSearchForm.addEventListener('submit', () => {
        const term = navbarSearchInput.value.trim();
        if (!term) return;

        const history = [term, ...readSearchHistory().filter((savedTerm) => savedTerm !== term)].slice(0, 8);
        saveSearchHistory(history);
    });

    navbarSearchHistory.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;

        const removeButton = event.target.closest('[data-remove-search-term]');
        if (removeButton instanceof HTMLButtonElement) {
            const nextHistory = readSearchHistory().filter((term) => term !== removeButton.dataset.removeSearchTerm);
            saveSearchHistory(nextHistory);
            renderSearchHistory();
            return;
        }

        const selectButton = event.target.closest('[data-search-term]');
        if (selectButton instanceof HTMLButtonElement) {
            navbarSearchInput.value = selectButton.dataset.searchTerm || '';
            navbarSearchForm.requestSubmit();
        }
    });

    navbarSearchClear.addEventListener('click', () => {
        saveSearchHistory([]);
        renderSearchHistory();
    });

    popularHashtagList.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;

        const button = event.target.closest('[data-popular-hashtag]');
        if (!(button instanceof HTMLButtonElement)) return;

        navbarSearchInput.value = `#${button.dataset.popularHashtag || ''}`;
        navbarSearchForm.requestSubmit();
    });

    document.addEventListener('click', (event) => {
        if (
            event.target instanceof Node
            && !navbarSearchShell.contains(event.target)
            && !(event.target instanceof Element && event.target.closest('[data-navbar-search-toggle]'))
        ) {
            closeSearchPanel();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !navbarSearchPanel.hidden) {
            closeSearchPanel();
            Array.from(navbarSearchToggles).find((toggle) => toggle.getClientRects().length > 0)?.focus();
        }
    });
}

const mobileAccountMenu = document.querySelector('[data-account-menu="mobile"]');

if (mobileAccountMenu instanceof HTMLDetailsElement) {
    document.addEventListener('click', (event) => {
        if (event.target instanceof Node && !mobileAccountMenu.contains(event.target)) {
            mobileAccountMenu.open = false;
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') mobileAccountMenu.open = false;
    });
}

document.querySelectorAll('[data-hashtag-input]').forEach((input) => {
    if (!(input instanceof HTMLTextAreaElement)) return;

    const form = input.closest('form');
    const suggestionsPanel = form?.querySelector('[data-hashtag-suggestions]');
    const suggestionsUrl = form?.dataset.hashtagSuggestionsUrl;

    if (!(suggestionsPanel instanceof HTMLElement) || !suggestionsUrl) return;

    suggestionsPanel.id = `${input.id}-hashtag-suggestions`;
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', suggestionsPanel.id);
    input.setAttribute('aria-haspopup', 'listbox');

    let debounceTimer = null;
    let activeRequest = null;

    const currentHashtag = () => {
        const textBeforeCursor = input.value.slice(0, input.selectionStart);
        const match = textBeforeCursor.match(/(?:^|[^\p{L}\p{N}_])#([\p{L}\p{N}_]{1,50})$/u);

        if (!match) return null;

        return {
            query: match[1],
            start: input.selectionStart - match[1].length - 1,
            end: input.selectionStart,
        };
    };

    const hideSuggestions = () => {
        suggestionsPanel.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        suggestionsPanel.replaceChildren();
    };

    const insertHashtag = (hashtag) => {
        const activeHashtag = currentHashtag();

        if (!activeHashtag) return;

        const insertedText = `#${hashtag} `;
        input.value = input.value.slice(0, activeHashtag.start)
            + insertedText
            + input.value.slice(activeHashtag.end);

        const cursorPosition = activeHashtag.start + insertedText.length;
        input.focus();
        input.setSelectionRange(cursorPosition, cursorPosition);
        input.dispatchEvent(new Event('input', { bubbles: true }));
        hideSuggestions();
    };

    const loadSuggestions = async () => {
        const activeHashtag = currentHashtag();

        if (!activeHashtag) {
            hideSuggestions();
            return;
        }

        activeRequest?.abort();
        activeRequest = new AbortController();
        const requestedPrefix = activeHashtag.query;

        try {
            const url = new URL(suggestionsUrl, window.location.href);
            url.searchParams.set('q', activeHashtag.query);

            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: activeRequest.signal,
            });

            if (!response.ok) {
                hideSuggestions();
                return;
            }

            const payload = await response.json();
            if (currentHashtag()?.query !== requestedPrefix || !Array.isArray(payload.hashtags) || payload.hashtags.length === 0) {
                hideSuggestions();
                return;
            }

            suggestionsPanel.replaceChildren();
            payload.hashtags.forEach((hashtag) => {
                if (typeof hashtag !== 'string') return;

                const option = document.createElement('button');
                option.type = 'button';
                option.setAttribute('role', 'option');
                option.className = 'block w-full rounded-lg px-3 py-2 text-start text-sm font-semibold text-[var(--page-accent-strong)] transition hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]';
                option.textContent = `#${hashtag}`;
                option.addEventListener('pointerdown', (event) => event.preventDefault());
                option.addEventListener('mousedown', (event) => event.preventDefault());
                option.addEventListener('click', () => insertHashtag(hashtag));
                suggestionsPanel.append(option);
            });

            suggestionsPanel.hidden = suggestionsPanel.childElementCount === 0;
            input.setAttribute('aria-expanded', String(!suggestionsPanel.hidden));
        } catch (error) {
            if (!(error instanceof DOMException && error.name === 'AbortError')) hideSuggestions();
        }
    };

    const scheduleSuggestions = () => {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(loadSuggestions, 180);
    };

    input.addEventListener('input', scheduleSuggestions);
    input.addEventListener('keyup', (event) => {
        if (event.key === 'Escape') {
            activeRequest?.abort();
            hideSuggestions();
        } else if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            scheduleSuggestions();
        }
    });
    input.addEventListener('click', scheduleSuggestions);
    input.addEventListener('blur', () => window.setTimeout(hideSuggestions, 120));
});

const homePostComposer = document.querySelector('[data-home-post-composer]');

if (homePostComposer instanceof HTMLFormElement) {
    const composerDialog = homePostComposer.closest('[data-home-composer-dialog]');
    const openComposerButton = document.querySelector('[data-home-composer-open]');
    const closeComposerButton = composerDialog?.querySelector('[data-home-composer-close]');
    const caption = homePostComposer.querySelector('[data-home-composer-caption]');
    const captionError = homePostComposer.querySelector('[data-home-composer-caption-error]');
    const governorate = homePostComposer.querySelector('[name="governorate"]');
    const governorateError = homePostComposer.querySelector('[data-home-composer-governorate-error]');
    const imagePicker = homePostComposer.querySelector('[data-home-composer-images]');
    const imageCount = homePostComposer.querySelector('[data-home-composer-image-count]');
    const imagePreview = homePostComposer.querySelector('[data-home-composer-preview]');
    const imageError = homePostComposer.querySelector('[data-home-composer-images-error]');
    const clearImagesButton = homePostComposer.querySelector('[data-home-composer-clear-images]');
    const dropzone = homePostComposer.querySelector('[data-home-composer-dropzone]');
    const feedback = homePostComposer.querySelector('[data-home-composer-feedback]');
    const submitButton = homePostComposer.querySelector('[data-home-composer-submit]');
    const objectUrls = [];
    let selectedFiles = [];

    governorate?.addEventListener('change', () => {
        if (governorateError) governorateError.textContent = '';
    });

    openComposerButton?.addEventListener('click', () => {
        if (composerDialog instanceof HTMLDialogElement && !composerDialog.open) {
            composerDialog.showModal();
            caption instanceof HTMLTextAreaElement && caption.focus();
        }
    });
    closeComposerButton?.addEventListener('click', () => {
        if (composerDialog instanceof HTMLDialogElement) composerDialog.close();
    });
    composerDialog?.addEventListener('click', (event) => {
        if (event.target === composerDialog && composerDialog instanceof HTMLDialogElement) composerDialog.close();
    });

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

    const addImages = (incomingFiles) => {
        if (!(imagePicker instanceof HTMLInputElement)) return;

        const transfer = new DataTransfer();
        [...selectedFiles, ...Array.from(incomingFiles)].forEach((file) => transfer.items.add(file));
        imagePicker.files = transfer.files;
        selectedFiles = Array.from(transfer.files);
        renderSelectedImages();
    };

    imagePicker?.addEventListener('change', () => {
        if (!(imagePicker instanceof HTMLInputElement)) return;
        addImages(imagePicker.files || []);
    });

    if (dropzone instanceof HTMLElement && imagePicker instanceof HTMLInputElement) {
        ['dragenter', 'dragover'].forEach((eventName) => dropzone.addEventListener(eventName, (event) => {
            event.preventDefault();
            dropzone.dataset.dragging = 'true';
        }));
        ['dragleave', 'drop'].forEach((eventName) => dropzone.addEventListener(eventName, (event) => {
            event.preventDefault();
            delete dropzone.dataset.dragging;
        }));
        dropzone.addEventListener('drop', (event) => {
            if (event.dataTransfer?.files.length) addImages(event.dataTransfer.files);
        });
    }
    clearImagesButton?.addEventListener('click', () => {
        selectedFiles = [];
        if (imagePicker instanceof HTMLInputElement) imagePicker.value = '';
        renderSelectedImages();
    });

    homePostComposer.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!(caption instanceof HTMLTextAreaElement) || !(imagePicker instanceof HTMLInputElement) || !(submitButton instanceof HTMLButtonElement)) return;

        if (captionError) captionError.textContent = '';
        if (governorateError) governorateError.textContent = '';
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
                const governorateMessage = payload.errors?.governorate?.[0] || '';
                const imageMessages = Object.entries(payload.errors || {})
                    .filter(([field]) => field === 'images' || field.startsWith('images.'))
                    .flatMap(([, messages]) => messages);

                if (captionError) captionError.textContent = captionMessage;
                if (governorateError) governorateError.textContent = governorateMessage;
                if (imageError) imageError.textContent = imageMessages[0] || '';
                throw new Error(captionMessage || governorateMessage || imageMessages[0] || payload.message || 'تعذر إرسال المنشور.');
            }

            homePostComposer.reset();
            selectedFiles = [];
            clearImagePreview();
            renderSelectedImages();
            if (imageError) imageError.textContent = '';
            caption.style.height = '';
            if (feedback) {
                feedback.textContent = payload.message || homePostComposer.dataset.successMessage || '';
                feedback.classList.add('text-emerald-700');
            }
            if (composerDialog instanceof HTMLDialogElement) composerDialog.close();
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
