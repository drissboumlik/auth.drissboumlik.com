document.addEventListener('DOMContentLoaded', () => {
    const section = document.querySelector('[data-media-url]');
    if (!section) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const mediaUrl = section.dataset.mediaUrl;
    const uploadStatusTemplate = section.dataset.uploadStatusUrl;
    const removeAvatarUrl = section.dataset.removeAvatarUrl;
    let hasSavedAvatar = section.dataset.hasAvatar === '1';

    const form = document.getElementById('profile-form');
    const submitBtn = document.getElementById('profile-submit-btn');
    const submitLabel = document.getElementById('profile-submit-label');
    const avatarInput = document.getElementById('avatar');
    const avatarMediaIdInput = document.getElementById('avatar-media-id');
    const removeAvatarInput = document.getElementById('remove-avatar-input');
    const removeAvatarBtn = document.getElementById('remove-avatar-btn');
    const previewImg = document.getElementById('avatar-preview-img');
    const previewFallback = document.getElementById('avatar-preview-fallback');
    const selectionLabel = document.getElementById('avatar-selection-label');
    const statusBanner = document.getElementById('profile-status-banner');
    const currentPasswordInput = document.getElementById('current_password');
    const passwordInput = document.getElementById('password');
    const passwordConfirmationInput = document.getElementById('password_confirmation');

    const modal = document.getElementById('media-library-modal');
    const openModalBtn = document.getElementById('open-media-library-btn');
    const closeModalBtn = document.getElementById('close-media-library-btn');
    const searchInput = document.getElementById('media-library-search');
    const grid = document.getElementById('media-library-grid');
    const meta = document.getElementById('media-library-meta');
    const prevBtn = document.getElementById('media-prev-btn');
    const nextBtn = document.getElementById('media-next-btn');

    let currentPage = 1;
    let lastPage = 1;
    let searchTimer = null;

    function getInitials(name) {
        return (
            String(name || '')
                .trim()
                .split(/\s+/)
                .filter(Boolean)
                .slice(0, 2)
                .map((part) => part[0].toUpperCase())
                .join('') || 'U'
        );
    }

    function showStatus(message, isError = false) {
        if (!statusBanner) return;
        statusBanner.textContent = message;
        statusBanner.classList.remove('hidden', 'border-(--danger)', 'text-(--danger)');
        if (isError) {
            statusBanner.classList.add('border-(--danger)', 'text-(--danger)');
        }
    }

    function clearErrors() {
        form?.querySelectorAll('[data-error-for]').forEach((el) => {
            el.textContent = '';
            el.classList.add('hidden');
        });
        form?.querySelectorAll('input').forEach((input) => {
            input.classList.remove('border-(--danger)');
        });
    }

    function showErrors(errors = {}) {
        Object.entries(errors).forEach(([field, messages]) => {
            const message = Array.isArray(messages) ? messages[0] : String(messages);
            const errorEl = form?.querySelector(`[data-error-for="${field}"]`);
            if (errorEl) {
                errorEl.textContent = message;
                errorEl.classList.remove('hidden');
            }
            const input = form?.querySelector(`[name="${field}"]`);
            if (input) {
                input.classList.add('border-(--danger)');
            }
        });
    }

    function showPreview(compressedUrl, originalUrl = null, labelText = '') {
        if (previewImg && previewFallback) {
            const compressed = compressedUrl || originalUrl || '';
            const original = originalUrl || compressed;
            previewImg.src = compressed;
            if (original) {
                previewImg.dataset.src = original;
                previewImg.classList.remove('lazyloaded');
                previewImg.classList.add('lazyload');
            } else {
                delete previewImg.dataset.src;
                previewImg.classList.remove('lazyload', 'lazyloaded');
            }
            previewImg.classList.remove('hidden');
            previewFallback.classList.add('hidden');
        }
        removeAvatarBtn?.classList.remove('hidden');
        if (selectionLabel) {
            if (labelText) {
                selectionLabel.textContent = labelText;
                selectionLabel.classList.remove('hidden');
            } else {
                selectionLabel.classList.add('hidden');
            }
        }
    }

    function clearPreview(labelText) {
        if (previewImg && previewFallback) {
            previewImg.src = '';
            delete previewImg.dataset.src;
            previewImg.classList.remove('lazyload', 'lazyloaded');
            previewImg.classList.add('hidden');
            previewFallback.classList.remove('hidden');
        }
        removeAvatarBtn?.classList.add('hidden');
        if (selectionLabel) {
            if (labelText) {
                selectionLabel.textContent = labelText;
                selectionLabel.classList.remove('hidden');
            } else {
                selectionLabel.classList.add('hidden');
            }
        }
    }

    function startUploadPolling(uploadId) {
        if (!uploadId || !uploadStatusTemplate) return;

        const statusUrl = uploadStatusTemplate.replace(
            '__UPLOAD_ID__',
            encodeURIComponent(uploadId)
        );
        let attempts = 0;
        const maxAttempts = 20;

        const poll = async () => {
            attempts += 1;
            try {
                const response = await fetch(statusUrl, {
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) return;

                const payload = await response.json();
                const item = payload.item;
                if (!item) return;

                if (item.status === 'uploaded') {
                    const media = Array.isArray(item.media) ? item.media[0] : null;
                    const compressed = media?.compressed || media?.original;
                    const original = media?.original || compressed;
                    if (compressed) {
                        hasSavedAvatar = true;
                        showPreview(compressed, original, 'Avatar uploaded successfully.');
                    }
                    showStatus('Avatar uploaded and saved.');
                    return;
                }

                if (item.status === 'failed') {
                    showStatus('Avatar upload failed. Please try again.', true);
                    return;
                }

                if (attempts < maxAttempts) {
                    setTimeout(poll, 1500);
                }
            } catch {
                // Stop polling silently on transient fetch failures.
            }
        };

        setTimeout(poll, 1000);
    }

    avatarInput?.addEventListener('change', () => {
        const file = avatarInput.files?.[0];
        if (!file) return;

        avatarMediaIdInput.value = '';
        removeAvatarInput.value = '0';

        const objectUrl = URL.createObjectURL(file);
        showPreview(objectUrl, objectUrl, `Selected file: ${file.name} (save to upload to WS)`);
    });

    removeAvatarBtn?.addEventListener('click', async () => {
        if (avatarInput?.files?.length || avatarMediaIdInput.value) {
            if (avatarInput) avatarInput.value = '';
            avatarMediaIdInput.value = '';
            removeAvatarInput.value = '0';
            if (!hasSavedAvatar) {
                clearPreview('');
            } else {
                selectionLabel?.classList.add('hidden');
            }
            return;
        }

        if (!hasSavedAvatar || !removeAvatarUrl) return;

        removeAvatarBtn.disabled = true;
        try {
            const response = await fetch(removeAvatarUrl, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                showStatus(payload.message || 'Unable to remove avatar.', true);
                return;
            }

            hasSavedAvatar = false;
            removeAvatarInput.value = '0';
            clearPreview('');
            showStatus(payload.message || 'Avatar removed successfully.');
        } catch {
            showStatus('Unable to remove avatar.', true);
        } finally {
            removeAvatarBtn.disabled = false;
        }
    });

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors();

        submitBtn.disabled = true;
        const originalLabel = submitLabel.textContent;
        submitLabel.textContent = 'Saving...';

        try {
            const formData = new FormData(form);
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: formData,
            });

            const payload = await response.json().catch(() => ({}));

            if (response.status === 422) {
                showErrors(payload.errors || {});
                showStatus(payload.message || 'Please fix the highlighted errors.', true);
                return;
            }

            if (!response.ok) {
                if (payload.errors) {
                    showErrors(payload.errors);
                }
                showStatus(payload.message || 'Unable to update profile.', true);
                return;
            }

            if (payload.user) {
                if (previewFallback) {
                    previewFallback.textContent = getInitials(payload.user.name);
                }
                const compressed = payload.user.avatar?.compressed || payload.user.avatar?.original;
                const original = payload.user.avatar?.original || compressed;
                if (compressed && !payload.upload_id) {
                    hasSavedAvatar = true;
                    showPreview(compressed, original, '');
                } else if (!compressed && !payload.upload_id) {
                    hasSavedAvatar = false;
                    clearPreview('');
                }
            }

            if (avatarInput) avatarInput.value = '';
            avatarMediaIdInput.value = '';
            removeAvatarInput.value = '0';
            if (currentPasswordInput) currentPasswordInput.value = '';
            if (passwordInput) passwordInput.value = '';
            if (passwordConfirmationInput) passwordConfirmationInput.value = '';

            showStatus(payload.message || 'Profile updated successfully.');

            if (payload.upload_id) {
                startUploadPolling(payload.upload_id);
            }
        } catch {
            showStatus('Something went wrong while updating your profile.', true);
        } finally {
            submitBtn.disabled = false;
            submitLabel.textContent = originalLabel;
        }
    });

    async function loadMedia(page = 1) {
        const search = searchInput?.value?.trim() || '';
        const params = new URLSearchParams({
            page: String(page),
            per_page: '12',
        });
        if (search) params.set('search', search);

        grid.innerHTML =
            '<p class="col-span-full m-0 py-8 text-center text-sm text-(--muted)">Loading media...</p>';

        try {
            const response = await fetch(`${mediaUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error('Unable to load media library.');

            const payload = await response.json();
            const items = Array.isArray(payload.items) ? payload.items : [];
            const pagination = payload.pagination || {
                current_page: 1,
                last_page: 1,
                total: 0,
            };

            currentPage = pagination.current_page;
            lastPage = pagination.last_page;
            meta.textContent = `${pagination.total} item(s) · Page ${currentPage} of ${lastPage}`;
            prevBtn.disabled = currentPage <= 1;
            nextBtn.disabled = currentPage >= lastPage;

            if (items.length === 0) {
                grid.innerHTML =
                    '<p class="col-span-full m-0 py-8 text-center text-sm text-(--muted)">No media found.</p>';
                return;
            }

            grid.innerHTML = '';
            items.forEach((item) => {
                const compressed = item.compressed || item.original;
                const original = item.original || compressed;

                const button = document.createElement('button');
                button.type = 'button';
                button.className =
                    'group relative aspect-square cursor-pointer overflow-hidden rounded-xl border border-(--line) bg-(--page) p-0 transition hover:border-(--accent)';

                const img = document.createElement('img');
                img.src = compressed;
                img.dataset.src = original;
                img.alt = 'Media item';
                img.loading = 'lazy';
                img.className =
                    'lazyload h-full w-full object-cover transition group-hover:scale-105';
                button.appendChild(img);

                button.addEventListener('click', () => {
                    if (avatarInput) avatarInput.value = '';
                    removeAvatarInput.value = '0';
                    avatarMediaIdInput.value = String(item.id);
                    showPreview(
                        compressed,
                        original,
                        'Selected from media library (save to apply).'
                    );
                    closeModal();
                });

                grid.appendChild(button);
            });
        } catch {
            grid.innerHTML =
                '<p class="col-span-full m-0 py-8 text-center text-sm text-(--danger)">Failed to load media library.</p>';
        }
    }

    function openModal() {
        modal.classList.remove('hidden');
        modal.classList.add('grid');
        loadMedia(1);
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('grid');
    }

    openModalBtn?.addEventListener('click', openModal);
    closeModalBtn?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (event) => {
        if (event.target === modal) closeModal();
    });
    prevBtn?.addEventListener('click', () => {
        if (currentPage > 1) loadMedia(currentPage - 1);
    });
    nextBtn?.addEventListener('click', () => {
        if (currentPage < lastPage) loadMedia(currentPage + 1);
    });
    searchInput?.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadMedia(1), 250);
    });

    if (section.dataset.uploadId) {
        startUploadPolling(section.dataset.uploadId);
    }
});
