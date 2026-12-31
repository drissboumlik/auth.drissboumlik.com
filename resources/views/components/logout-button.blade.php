<div class="logout-btn">
    <button
        type="button"
        class="{{ $buttonClasses ?? 'flex min-h-12 w-full items-center justify-between gap-4 rounded-xl border border-(--line) bg-(--page) px-4 py-3 text-sm font-bold text-(--text) transition hover:border-(--danger) hover:text-(--danger) cursor-pointer' }}"
        title="Logout"
        onclick="window.openAuthLogoutModal()"
    >
        <span>{{ $label ?? 'Sign out' }}</span>
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" stroke-linecap="round" stroke-linejoin="round"></path>
        </svg>
    </button>
</div>

<script>
    window.openAuthLogoutModal = function () {
        const existing = document.getElementById('auth-logout-modal-wrapper');
        if (existing) {
            existing.remove();
        }

        const wrapper = document.createElement('div');
        wrapper.id = 'auth-logout-modal-wrapper';
        wrapper.className =
            'fixed inset-0 z-50 grid place-items-center bg-black/60 p-4 backdrop-blur-sm';
        wrapper.innerHTML = `
            <div class="w-full max-w-md rounded-2xl border border-(--line) bg-(--surface) p-6 shadow-[0_2rem_6rem_rgba(0,0,0,0.35)]" role="dialog" aria-modal="true" aria-labelledby="logout-modal-title">
                <div class="mb-4 flex items-center justify-between gap-4">
                    <h2 id="logout-modal-title" class="m-0 text-lg font-bold text-(--text)">Confirm Logout</h2>
                    <button type="button" id="auth-logout-close-btn" class="grid size-8 cursor-pointer place-items-center rounded-lg border-0 bg-transparent text-(--muted) hover:text-(--text)" aria-label="Close">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M18 6 6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round"></path>
                        </svg>
                    </button>
                </div>
                <label class="mb-6 flex cursor-pointer items-center gap-2.5 text-sm text-(--muted)" for="auth-logout-all-checkbox">
                    <input class="h-4 w-4 accent-(--accent)" type="checkbox" id="auth-logout-all-checkbox">
                    <span>Also log out of all connected clients</span>
                </label>
                <div class="flex items-center justify-end gap-3">
                    <button type="button" id="auth-logout-cancel-btn" class="cursor-pointer rounded-xl border border-(--line) bg-transparent px-4 py-2.5 text-sm font-semibold text-(--text) transition hover:bg-(--surface-raised)">Cancel</button>
                    <button type="button" id="auth-logout-confirm-btn" class="cursor-pointer rounded-xl border border-transparent bg-(--danger) px-4 py-2.5 text-sm font-bold text-white transition hover:brightness-110">Logout</button>
                </div>
            </div>`;

        document.body.appendChild(wrapper);

        wrapper.addEventListener('click', function (e) {
            if (
                e.target === wrapper ||
                e.target.closest('#auth-logout-close-btn') ||
                e.target.closest('#auth-logout-cancel-btn')
            ) {
                wrapper.remove();
            }
        });

        wrapper.querySelector('#auth-logout-confirm-btn').addEventListener('click', function () {
            const checked = wrapper.querySelector('#auth-logout-all-checkbox').checked;
            const csrfToken =
                document.querySelector('meta[name="csrf-token"]')?.content ||
                @json (csrf_token());

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = @json (route('logout'));
            form.className = 'hidden';

            const tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = '_token';
            tokenInput.value = csrfToken;

            const logoutAllInput = document.createElement('input');
            logoutAllInput.type = 'hidden';
            logoutAllInput.name = 'logout_all_clients';
            logoutAllInput.value = checked ? '1' : '0';

            form.appendChild(tokenInput);
            form.appendChild(logoutAllInput);
            document.body.appendChild(form);
            form.submit();
        });
    };
</script>
