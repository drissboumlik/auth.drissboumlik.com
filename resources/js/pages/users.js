document.addEventListener('DOMContentLoaded', () => {
    const section = document.querySelector('[data-users-url]');
    if (!section) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const usersUrl = section.dataset.usersUrl;
    const storeUrl = section.dataset.storeUrl;
    const updateUrlTemplate = section.dataset.updateUrl;
    const deleteUrlTemplate = section.dataset.deleteUrl;
    const mediaUrl = section.dataset.mediaUrl;
    const uploadStatusTemplate = section.dataset.uploadStatusUrl;

    const statusBanner = document.getElementById('users-status-banner');
    const searchInput = document.getElementById('users-search');
    const metaEl = document.getElementById('users-meta');
    const listEl = document.getElementById('users-list');
    const prevBtn = document.getElementById('users-prev-btn');
    const nextBtn = document.getElementById('users-next-btn');
    const addUserBtn = document.getElementById('add-user-btn');

    const userModal = document.getElementById('user-modal');
    const userModalTitle = document.getElementById('user-modal-title');
    const closeUserModalBtn = document.getElementById('close-user-modal-btn');
    const cancelUserModalBtn = document.getElementById('cancel-user-modal-btn');
    const userForm = document.getElementById('user-form');
    const userIdInput = document.getElementById('user-id');
    const userNameInput = document.getElementById('user-name');
    const userEmailInput = document.getElementById('user-email');
    const userPasswordInput = document.getElementById('user-password');
    const userPasswordConfirmInput = document.getElementById('user-password-confirmation');
    const userPasswordHint = document.getElementById('user-password-hint');
    const userSubmitBtn = document.getElementById('user-submit-btn');

    const userAvatarInput = document.getElementById('user-avatar');
    const userAvatarMediaIdInput = document.getElementById('user-avatar-media-id');
    const userRemoveAvatarInput = document.getElementById('user-remove-avatar');
    const userAvatarPreview = document.getElementById('user-avatar-preview');
    const userAvatarFallback = document.getElementById('user-avatar-fallback');
    const userAvatarNote = document.getElementById('user-avatar-note');
    const userRemoveAvatarBtn = document.getElementById('user-remove-avatar-btn');
    const userOpenMediaBtn = document.getElementById('user-open-media-btn');

    const deleteModal = document.getElementById('delete-user-modal');
    const deleteModalText = document.getElementById('delete-user-modal-text');
    const cancelDeleteBtn = document.getElementById('cancel-delete-user-btn');
    const confirmDeleteBtn = document.getElementById('confirm-delete-user-btn');

    const mediaModal = document.getElementById('users-media-modal');
    const closeMediaBtn = document.getElementById('close-users-media-btn');
    const mediaSearchInput = document.getElementById('users-media-search');
    const mediaGrid = document.getElementById('users-media-grid');
    const mediaMeta = document.getElementById('users-media-meta');
    const mediaPrevBtn = document.getElementById('users-media-prev-btn');
    const mediaNextBtn = document.getElementById('users-media-next-btn');

    let currentPage = 1;
    let lastPage = 1;
    let searchTimer = null;
    let mediaCurrentPage = 1;
    let mediaLastPage = 1;
    let mediaSearchTimer = null;
    let pendingDeleteUser = null;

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

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = String(value ?? '');
        return div.innerHTML;
    }

    function showStatus(message, isError = false) {
        statusBanner.textContent = message;
        statusBanner.classList.remove('hidden', 'border-(--danger)', 'text-(--danger)');
        if (isError) {
            statusBanner.classList.add('border-(--danger)', 'text-(--danger)');
        }
    }

    function clearFormErrors() {
        userForm.querySelectorAll('[data-error-for]').forEach((el) => {
            el.textContent = '';
            el.classList.add('hidden');
        });
        userForm.querySelectorAll('input').forEach((input) => {
            input.classList.remove('border-(--danger)');
        });
    }

    function showFormErrors(errors = {}) {
        Object.entries(errors).forEach(([field, messages]) => {
            const message = Array.isArray(messages) ? messages[0] : String(messages);
            const errorEl = userForm.querySelector(`[data-error-for="${field}"]`);
            if (errorEl) {
                errorEl.textContent = message;
                errorEl.classList.remove('hidden');
            }
            const input = userForm.querySelector(`[name="${field}"]`);
            if (input) {
                input.classList.add('border-(--danger)');
            }
        });
    }

    function setAvatarPreview(compressedUrl, originalUrl, name, note = '', showRemove = false) {
        userAvatarFallback.textContent = getInitials(name);
        if (compressedUrl) {
            const compressed = compressedUrl || originalUrl || '';
            const original = originalUrl || compressed;
            userAvatarPreview.src = compressed;
            userAvatarPreview.dataset.src = original;
            userAvatarPreview.classList.remove('lazyloaded', 'hidden');
            userAvatarPreview.classList.add('lazyload');
            userAvatarFallback.classList.add('hidden');
        } else {
            userAvatarPreview.src = '';
            delete userAvatarPreview.dataset.src;
            userAvatarPreview.classList.remove('lazyload', 'lazyloaded');
            userAvatarPreview.classList.add('hidden');
            userAvatarFallback.classList.remove('hidden');
        }

        if (note) {
            userAvatarNote.textContent = note;
            userAvatarNote.classList.remove('hidden');
        } else {
            userAvatarNote.classList.add('hidden');
        }

        userRemoveAvatarBtn.classList.toggle('hidden', !showRemove);
    }

    function openUserModal(user = null) {
        clearFormErrors();
        userForm.reset();
        userAvatarMediaIdInput.value = '';
        userRemoveAvatarInput.value = '0';

        if (user) {
            userIdInput.value = String(user.id);
            userModalTitle.textContent = 'Edit user';
            userNameInput.value = user.name || '';
            userEmailInput.value = user.email || '';
            userPasswordInput.required = false;
            userPasswordConfirmInput.required = false;
            userPasswordHint.textContent = '(optional)';
            userSubmitBtn.textContent = 'Save changes';
            const compressed = user.avatar?.compressed || user.avatar?.original || '';
            const original = user.avatar?.original || compressed;
            setAvatarPreview(compressed, original, user.name, '', Boolean(compressed));
        } else {
            userIdInput.value = '';
            userModalTitle.textContent = 'Add user';
            userPasswordInput.required = true;
            userPasswordConfirmInput.required = true;
            userPasswordHint.textContent = '(required)';
            userSubmitBtn.textContent = 'Create user';
            setAvatarPreview('', '', 'User', '', false);
        }

        userModal.classList.remove('hidden');
        userModal.classList.add('grid');
        userNameInput.focus();
    }

    function closeUserModal() {
        userModal.classList.add('hidden');
        userModal.classList.remove('grid');
    }

    function openDeleteModal(user) {
        pendingDeleteUser = user;
        deleteModalText.textContent = `Are you sure you want to delete ${user.name} (${user.email})? This will revoke their tokens and cannot be undone.`;
        deleteModal.classList.remove('hidden');
        deleteModal.classList.add('grid');
    }

    function closeDeleteModal() {
        pendingDeleteUser = null;
        deleteModal.classList.add('hidden');
        deleteModal.classList.remove('grid');
    }

    function renderUsers(items) {
        if (items.length === 0) {
            listEl.innerHTML =
                '<p class="m-0 rounded-2xl border border-(--line) bg-(--page) p-8 text-center text-sm text-(--muted)">No users found.</p>';
            return;
        }

        listEl.innerHTML = '';
        items.forEach((user) => {
            const row = document.createElement('div');
            row.className =
                'flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-(--line) bg-(--page) p-4';

            const compressed = user.avatar?.compressed || user.avatar?.original || '';
            const original = user.avatar?.original || compressed;
            const avatarHtml = compressed
                ? `<img src="${escapeHtml(compressed)}" data-src="${escapeHtml(original)}" alt="${escapeHtml(user.name)}" loading="lazy" class="lazyload size-11 shrink-0 rounded-full border border-(--line) object-cover">`
                : `<div class="grid size-11 shrink-0 place-items-center rounded-full border border-[color-mix(in_srgb,var(--accent)_35%,var(--line))] bg-[color-mix(in_srgb,var(--accent)_14%,var(--surface-raised))] text-sm font-bold text-(--accent)">${escapeHtml(getInitials(user.name))}</div>`;

            const youBadge = user.is_current_user
                ? '<span class="ml-2 rounded-full border border-[color-mix(in_srgb,var(--accent)_35%,var(--line))] bg-[color-mix(in_srgb,var(--accent)_12%,transparent)] px-2 py-0.5 text-[0.68rem] font-semibold uppercase tracking-wide text-(--accent)">You</span>'
                : '';

            row.innerHTML = `
                <div class="flex min-w-0 items-center gap-3.5">
                    ${avatarHtml}
                    <div class="min-w-0">
                        <p class="m-0 flex items-center truncate text-sm font-bold text-(--text)">${escapeHtml(user.name)}${youBadge}</p>
                        <p class="m-0 mt-0.5 truncate text-xs text-(--muted)">${escapeHtml(user.email)}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" data-action="edit"
                        class="cursor-pointer rounded-xl border border-(--line) bg-(--surface) px-3.5 py-1.5 text-xs font-semibold text-(--text) transition hover:border-(--accent) hover:text-(--accent)">
                        Edit
                    </button>
                    ${
                        user.is_current_user
                            ? ''
                            : `<button type="button" data-action="delete"
                        class="cursor-pointer rounded-xl border border-(--line) bg-transparent px-3.5 py-1.5 text-xs font-semibold text-(--danger) transition hover:border-(--danger)">
                        Delete
                    </button>`
                    }
                </div>
            `;

            row.querySelector('[data-action="edit"]')?.addEventListener('click', () =>
                openUserModal(user)
            );
            row.querySelector('[data-action="delete"]')?.addEventListener('click', () =>
                openDeleteModal(user)
            );
            listEl.appendChild(row);
        });
    }

    async function loadUsers(page = 1) {
        const search = searchInput?.value?.trim() || '';
        const params = new URLSearchParams({
            page: String(page),
            per_page: '15',
        });
        if (search) params.set('search', search);

        listEl.innerHTML =
            '<p class="m-0 rounded-2xl border border-(--line) bg-(--page) p-8 text-center text-sm text-(--muted)">Loading users...</p>';

        try {
            const response = await fetch(`${usersUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error('Unable to load users.');

            const payload = await response.json();
            const items = Array.isArray(payload.items) ? payload.items : [];
            const pagination = payload.pagination || {
                current_page: 1,
                last_page: 1,
                total: 0,
            };

            currentPage = pagination.current_page;
            lastPage = pagination.last_page;
            metaEl.textContent = `${pagination.total} user(s) · Page ${currentPage} of ${lastPage}`;
            prevBtn.disabled = currentPage <= 1;
            nextBtn.disabled = currentPage >= lastPage;

            renderUsers(items);
        } catch {
            listEl.innerHTML =
                '<p class="m-0 rounded-2xl border border-(--danger) bg-(--page) p-8 text-center text-sm text-(--danger)">Failed to load users.</p>';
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
                    showStatus('User avatar uploaded and saved.');
                    loadUsers(currentPage);
                    return;
                }

                if (item.status === 'failed') {
                    showStatus('User avatar upload failed.', true);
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

    userForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearFormErrors();

        const editingId = userIdInput.value;
        const isEditing = editingId !== '';
        const url = isEditing
            ? updateUrlTemplate.replace('__USER_ID__', encodeURIComponent(editingId))
            : storeUrl;

        const formData = new FormData(userForm);
        if (isEditing) {
            formData.append('_method', 'PUT');
        }

        userSubmitBtn.disabled = true;
        const originalText = userSubmitBtn.textContent;
        userSubmitBtn.textContent = isEditing ? 'Saving...' : 'Creating...';

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: formData,
            });

            const payload = await response.json().catch(() => ({}));

            if (response.status === 422) {
                showFormErrors(payload.errors || {});
                return;
            }

            if (!response.ok) {
                if (payload.persisted) {
                    closeUserModal();
                    showStatus(payload.message || 'User saved, but avatar upload failed.', true);
                    loadUsers(isEditing ? currentPage : 1);
                    return;
                }
                showFormErrors(payload.errors || {});
                showStatus(payload.message || 'Unable to save user.', true);
                return;
            }

            closeUserModal();
            showStatus(
                payload.message ||
                    (isEditing ? 'User updated successfully.' : 'User created successfully.')
            );
            loadUsers(isEditing ? currentPage : 1);

            if (payload.upload_id) {
                startUploadPolling(payload.upload_id);
            }
        } catch {
            showStatus('Something went wrong while saving the user.', true);
        } finally {
            userSubmitBtn.disabled = false;
            userSubmitBtn.textContent = originalText;
        }
    });

    confirmDeleteBtn.addEventListener('click', async () => {
        if (!pendingDeleteUser) return;

        const url = deleteUrlTemplate.replace(
            '__USER_ID__',
            encodeURIComponent(String(pendingDeleteUser.id))
        );
        confirmDeleteBtn.disabled = true;

        try {
            const response = await fetch(url, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            const payload = await response.json().catch(() => ({}));
            closeDeleteModal();

            if (!response.ok) {
                showStatus(payload.message || 'Unable to delete user.', true);
                return;
            }

            showStatus(payload.message || 'User deleted successfully.');
            loadUsers(currentPage);
        } catch {
            closeDeleteModal();
            showStatus('Something went wrong while deleting the user.', true);
        } finally {
            confirmDeleteBtn.disabled = false;
        }
    });

    userAvatarInput.addEventListener('change', () => {
        const file = userAvatarInput.files?.[0];
        if (!file) return;

        const objectUrl = URL.createObjectURL(file);
        userAvatarMediaIdInput.value = '';
        userRemoveAvatarInput.value = '0';
        setAvatarPreview(
            objectUrl,
            objectUrl,
            userNameInput.value,
            `Selected file: ${file.name}`,
            true
        );
    });

    userRemoveAvatarBtn.addEventListener('click', () => {
        userAvatarInput.value = '';
        userAvatarMediaIdInput.value = '';
        userRemoveAvatarInput.value = '1';
        setAvatarPreview('', '', userNameInput.value, 'Avatar will be removed when saved.', false);
    });

    async function loadMedia(page = 1) {
        const search = mediaSearchInput?.value?.trim() || '';
        const params = new URLSearchParams({
            page: String(page),
            per_page: '12',
        });
        if (search) params.set('search', search);

        mediaGrid.innerHTML =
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

            mediaCurrentPage = pagination.current_page;
            mediaLastPage = pagination.last_page;
            mediaMeta.textContent = `${pagination.total} item(s) · Page ${mediaCurrentPage} of ${mediaLastPage}`;
            mediaPrevBtn.disabled = mediaCurrentPage <= 1;
            mediaNextBtn.disabled = mediaCurrentPage >= mediaLastPage;

            if (items.length === 0) {
                mediaGrid.innerHTML =
                    '<p class="col-span-full m-0 py-8 text-center text-sm text-(--muted)">No media found.</p>';
                return;
            }

            mediaGrid.innerHTML = '';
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
                    userAvatarInput.value = '';
                    userRemoveAvatarInput.value = '0';
                    userAvatarMediaIdInput.value = String(item.id);
                    setAvatarPreview(
                        compressed,
                        original,
                        userNameInput.value,
                        'Selected from media library.',
                        true
                    );
                    closeMediaModal();
                });

                mediaGrid.appendChild(button);
            });
        } catch {
            mediaGrid.innerHTML =
                '<p class="col-span-full m-0 py-8 text-center text-sm text-(--danger)">Failed to load media library.</p>';
        }
    }

    function openMediaModal() {
        mediaModal.classList.remove('hidden');
        mediaModal.classList.add('grid');
        loadMedia(1);
    }

    function closeMediaModal() {
        mediaModal.classList.add('hidden');
        mediaModal.classList.remove('grid');
    }

    addUserBtn?.addEventListener('click', () => openUserModal(null));
    closeUserModalBtn?.addEventListener('click', closeUserModal);
    cancelUserModalBtn?.addEventListener('click', closeUserModal);
    userModal?.addEventListener('click', (event) => {
        if (event.target === userModal) closeUserModal();
    });

    cancelDeleteBtn?.addEventListener('click', closeDeleteModal);
    deleteModal?.addEventListener('click', (event) => {
        if (event.target === deleteModal) closeDeleteModal();
    });

    userOpenMediaBtn?.addEventListener('click', openMediaModal);
    closeMediaBtn?.addEventListener('click', closeMediaModal);
    mediaModal?.addEventListener('click', (event) => {
        if (event.target === mediaModal) closeMediaModal();
    });
    mediaPrevBtn?.addEventListener('click', () => {
        if (mediaCurrentPage > 1) loadMedia(mediaCurrentPage - 1);
    });
    mediaNextBtn?.addEventListener('click', () => {
        if (mediaCurrentPage < mediaLastPage) loadMedia(mediaCurrentPage + 1);
    });
    mediaSearchInput?.addEventListener('input', () => {
        clearTimeout(mediaSearchTimer);
        mediaSearchTimer = setTimeout(() => loadMedia(1), 250);
    });

    prevBtn?.addEventListener('click', () => {
        if (currentPage > 1) loadUsers(currentPage - 1);
    });
    nextBtn?.addEventListener('click', () => {
        if (currentPage < lastPage) loadUsers(currentPage + 1);
    });
    searchInput?.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadUsers(1), 250);
    });

    loadUsers(1);
});
