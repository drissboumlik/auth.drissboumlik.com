@extends ('auth.app', ['title' => 'Users'])

@section ('post-header-assets')
    @vite (['resources/js/pages/users.js'])
@endsection

@section ('content')
    <main
        class="relative grid min-h-screen place-items-center overflow-hidden bg-[radial-gradient(ellipse_at_18%_18%,color-mix(in_srgb,var(--accent)_12%,transparent),transparent_28rem),var(--page)] px-4 py-10 before:absolute before:-top-52 before:-right-36 before:z-0 before:aspect-square before:w-88 before:rounded-full before:border before:border-[color-mix(in_srgb,var(--accent)_15%,transparent)] before:content-[''] after:absolute after:-right-12 after:-bottom-64 after:z-0 after:aspect-square after:w-120 after:rounded-full after:border after:border-[color-mix(in_srgb,var(--accent)_15%,transparent)] after:content-['']"
    >
        <section
            class="relative z-10 w-full max-w-4xl overflow-hidden rounded-3xl border border-(--line) bg-(--surface) p-[clamp(1.5rem,4vw,2.75rem)] shadow-[0_2rem_6rem_rgba(0,0,0,0.2)]"
            aria-labelledby="users-title"
            data-users-url="{{ route('api.users.index') }}"
            data-store-url="{{ route('api.users.store') }}"
            data-update-url="{{ route('api.users.update', ['user' => '__USER_ID__']) }}"
            data-delete-url="{{ route('api.users.destroy', ['user' => '__USER_ID__']) }}"
            data-media-url="{{ route('api.media.index') }}"
            data-upload-status-url="{{ route('api.uploads.status', ['uploadId' => '__UPLOAD_ID__']) }}"
        >
            <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="mb-2 font-mono text-xs font-bold tracking-[0.12em] text-(--accent) uppercase">Access control</p>
                    <h1
                        class="m-0 text-[clamp(1.8rem,4vw,2.4rem)] leading-[1.08] font-bold tracking-[-0.055em] text-(--text)"
                        id="users-title"
                    >
                        Users
                    </h1>
                    <p class="mt-2 mb-0 text-[0.92rem] text-(--muted)">Create, edit, and manage user accounts without reloading.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('profile') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-(--line) bg-(--page) px-3.5 py-2 text-xs font-semibold text-(--text) transition hover:border-(--accent) hover:text-(--accent)"
                    >
                        Profile
                    </a>
                    <a
                        href="{{ route('environment') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-(--line) bg-(--page) px-3.5 py-2 text-xs font-semibold text-(--text) transition hover:border-(--accent) hover:text-(--accent)"
                    >
                        Environment
                    </a>
                    <a
                        href="{{ route('home') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-(--line) bg-(--page) px-3.5 py-2 text-xs font-semibold text-(--text) transition hover:border-(--accent) hover:text-(--accent)"
                    >
                        ← Account
                    </a>
                    <button
                        type="button"
                        id="add-user-btn"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-transparent bg-(--accent) px-4 py-2 text-xs font-bold text-(--accent-ink) transition hover:brightness-105"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="M12 5v14M5 12h14" stroke-linecap="round"></path>
                        </svg>
                        <span>Add user</span>
                    </button>
                </div>
            </div>

            <div
                id="users-status-banner"
                class="mb-5 hidden rounded-xl border border-[color-mix(in_srgb,var(--accent)_30%,var(--line))] bg-[color-mix(in_srgb,var(--accent)_8%,var(--surface))] p-3.5 text-sm text-(--text)"
                role="status"
            ></div>

            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <input
                    type="search"
                    id="users-search"
                    class="min-h-11 w-full max-w-sm rounded-xl border border-(--line) bg-(--page) px-3.5 py-2 text-sm text-(--text) outline-none placeholder:text-(--muted)/70 focus:border-(--accent) focus:shadow-[0_0_0_3px_color-mix(in_srgb,var(--accent)_15%,transparent)]"
                    placeholder="Search users by name or email..."
                />
                <span
                    id="users-meta"
                    class="text-xs text-(--muted)"
                ></span>
            </div>

            <div
                id="users-list"
                class="grid gap-3"
            ></div>

            <div class="mt-6 flex items-center justify-end gap-2 border-t border-(--line) pt-4">
                <button
                    type="button"
                    id="users-prev-btn"
                    class="cursor-pointer rounded-lg border border-(--line) bg-(--page) px-3.5 py-1.5 text-xs font-semibold text-(--text) disabled:cursor-not-allowed disabled:opacity-40"
                >
                    Prev
                </button>
                <button
                    type="button"
                    id="users-next-btn"
                    class="cursor-pointer rounded-lg border border-(--line) bg-(--page) px-3.5 py-1.5 text-xs font-semibold text-(--text) disabled:cursor-not-allowed disabled:opacity-40"
                >
                    Next
                </button>
            </div>
        </section>
    </main>

    <div
        id="user-modal"
        class="fixed inset-0 z-50 hidden place-items-center bg-black/60 p-4 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
        aria-labelledby="user-modal-title"
    >
        <div
            class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-(--line) bg-(--surface) p-6 shadow-[0_2rem_6rem_rgba(0,0,0,0.35)]"
        >
            <div class="mb-5 flex items-center justify-between gap-4">
                <h2
                    id="user-modal-title"
                    class="m-0 text-lg font-bold text-(--text)"
                >
                    Add user
                </h2>
                <button
                    type="button"
                    id="close-user-modal-btn"
                    class="grid size-8 cursor-pointer place-items-center rounded-lg border-0 bg-transparent text-(--muted) hover:text-(--text)"
                    aria-label="Close"
                >
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                </button>
            </div>

            <form
                id="user-form"
                class="grid gap-4"
                enctype="multipart/form-data"
            >
                <input
                    type="hidden"
                    id="user-id"
                    value=""
                />
                <input
                    type="hidden"
                    name="avatar_media_id"
                    id="user-avatar-media-id"
                    value=""
                />
                <input
                    type="hidden"
                    name="remove_avatar"
                    id="user-remove-avatar"
                    value="0"
                />

                <div
                    class="flex flex-wrap items-center gap-4 rounded-xl border border-(--line) bg-(--page) p-4"
                >
                    <img
                        id="user-avatar-preview"
                        src=""
                        alt="Avatar preview"
                        class="hidden size-14 shrink-0 rounded-full border border-(--line) object-cover"
                    />
                    <div
                        id="user-avatar-fallback"
                        class="grid size-14 shrink-0 place-items-center rounded-full border border-[color-mix(in_srgb,var(--accent)_35%,var(--line))] bg-[color-mix(in_srgb,var(--accent)_14%,var(--surface-raised))] text-base font-bold text-(--accent)"
                    >
                        U
                    </div>
                    <div class="grid min-w-0 flex-1 gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <label
                                for="user-avatar"
                                class="inline-flex cursor-pointer items-center rounded-lg border border-transparent bg-(--accent) px-3 py-1.5 text-xs font-bold text-(--accent-ink) transition hover:brightness-105"
                            >
                                Upload
                                <input
                                    type="file"
                                    id="user-avatar"
                                    name="avatar"
                                    accept="image/*"
                                    class="sr-only"
                                />
                            </label>
                            <button
                                type="button"
                                id="user-open-media-btn"
                                class="cursor-pointer rounded-lg border border-(--line) bg-(--surface) px-3 py-1.5 text-xs font-semibold text-(--text) transition hover:border-(--accent) hover:text-(--accent)"
                            >
                                Library
                            </button>
                            <button
                                type="button"
                                id="user-remove-avatar-btn"
                                class="hidden cursor-pointer rounded-lg border border-(--line) bg-transparent px-3 py-1.5 text-xs font-semibold text-(--danger) transition hover:border-(--danger)"
                            >
                                Remove
                            </button>
                        </div>
                        <p id="user-avatar-note" class="m-0 hidden text-xs text-(--accent)"></p>
                        <span
                            data-error-for="avatar"
                            class="hidden text-xs text-(--danger)"
                            role="alert"
                        ></span>
                        <span
                            data-error-for="avatar_media_id"
                            class="hidden text-xs text-(--danger)"
                            role="alert"
                        ></span>
                    </div>
                </div>

                <div class="grid gap-1.5">
                    <label
                        class="text-[0.82rem] font-semibold text-(--text)"
                        for="user-name"
                        >Name</label
                    >
                    <input
                        type="text"
                        id="user-name"
                        name="name"
                        required
                        maxlength="100"
                        class="min-h-11 w-full rounded-xl border border-(--line) bg-(--page) px-3.5 py-2.5 text-sm text-(--text) transition outline-none focus:border-(--accent) focus:shadow-[0_0_0_3px_color-mix(in_srgb,var(--accent)_15%,transparent)]"
                    />
                    <span
                        data-error-for="name"
                        class="hidden text-xs text-(--danger)"
                        role="alert"
                    ></span>
                </div>

                <div class="grid gap-1.5">
                    <label
                        class="text-[0.82rem] font-semibold text-(--text)"
                        for="user-email"
                        >Email address</label
                    >
                    <input
                        type="email"
                        id="user-email"
                        name="email"
                        required
                        class="min-h-11 w-full rounded-xl border border-(--line) bg-(--page) px-3.5 py-2.5 text-sm text-(--text) transition outline-none focus:border-(--accent) focus:shadow-[0_0_0_3px_color-mix(in_srgb,var(--accent)_15%,transparent)]"
                    />
                    <span
                        data-error-for="email"
                        class="hidden text-xs text-(--danger)"
                        role="alert"
                    ></span>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <label
                            class="text-[0.82rem] font-semibold text-(--text)"
                            for="user-password"
                        >
                            Password
                            <span
                                id="user-password-hint"
                                class="font-normal text-(--muted)"
                            ></span>
                        </label>
                        <div class="password-form-input relative">
                            <input
                                type="password"
                                id="user-password"
                                name="password"
                                autocomplete="new-password"
                                class="min-h-11 w-full rounded-xl border border-(--line) bg-(--page) px-3.5 py-2.5 pr-11 text-sm text-(--text) transition outline-none focus:border-(--accent) focus:shadow-[0_0_0_3px_color-mix(in_srgb,var(--accent)_15%,transparent)]"
                            />
                            <button
                                class="show-password absolute top-1/2 right-2.5 grid size-7 -translate-y-1/2 cursor-pointer place-items-center rounded-lg border-0 bg-transparent text-(--muted) hover:text-(--accent)"
                                type="button"
                                aria-label="Show password"
                            >
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        <span
                            data-error-for="password"
                            class="hidden text-xs text-(--danger)"
                            role="alert"
                        ></span>
                    </div>

                    <div class="grid gap-1.5">
                        <label
                            class="text-[0.82rem] font-semibold text-(--text)"
                            for="user-password-confirmation"
                            >Confirm password</label
                        >
                        <div class="password-form-input relative">
                            <input
                                type="password"
                                id="user-password-confirmation"
                                name="password_confirmation"
                                autocomplete="new-password"
                                class="min-h-11 w-full rounded-xl border border-(--line) bg-(--page) px-3.5 py-2.5 pr-11 text-sm text-(--text) transition outline-none focus:border-(--accent) focus:shadow-[0_0_0_3px_color-mix(in_srgb,var(--accent)_15%,transparent)]"
                            />
                            <button
                                class="show-password absolute top-1/2 right-2.5 grid size-7 -translate-y-1/2 cursor-pointer place-items-center rounded-lg border-0 bg-transparent text-(--muted) hover:text-(--accent)"
                                type="button"
                                aria-label="Show password"
                            >
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-2 flex items-center justify-end gap-3 border-t border-(--line) pt-4">
                    <button
                        type="button"
                        id="cancel-user-modal-btn"
                        class="cursor-pointer rounded-xl border border-(--line) bg-transparent px-4 py-2.5 text-sm font-semibold text-(--text) transition hover:bg-(--surface-raised)"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        id="user-submit-btn"
                        class="cursor-pointer rounded-xl border border-transparent bg-(--accent) px-5 py-2.5 text-sm font-bold text-(--accent-ink) transition hover:brightness-105 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        Save
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div
        id="delete-user-modal"
        class="fixed inset-0 z-50 hidden place-items-center bg-black/60 p-4 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
        aria-labelledby="delete-user-modal-title"
    >
        <div
            class="w-full max-w-md rounded-2xl border border-(--line) bg-(--surface) p-6 shadow-[0_2rem_6rem_rgba(0,0,0,0.35)]"
        >
            <h2
                id="delete-user-modal-title"
                class="m-0 mb-2 text-lg font-bold text-(--text)"
            >
                Delete user
            </h2>
            <p id="delete-user-modal-text" class="m-0 mb-6 text-sm text-(--muted)"></p>
            <div class="flex items-center justify-end gap-3">
                <button
                    type="button"
                    id="cancel-delete-user-btn"
                    class="cursor-pointer rounded-xl border border-(--line) bg-transparent px-4 py-2.5 text-sm font-semibold text-(--text) transition hover:bg-(--surface-raised)"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    id="confirm-delete-user-btn"
                    class="cursor-pointer rounded-xl border border-transparent bg-(--danger) px-4 py-2.5 text-sm font-bold text-white transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    Delete
                </button>
            </div>
        </div>
    </div>

    <div
        id="users-media-modal"
        class="fixed inset-0 z-[60] hidden place-items-center bg-black/60 p-4 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
        aria-labelledby="users-media-title"
    >
        <div
            class="flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-(--line) bg-(--surface) shadow-[0_2rem_6rem_rgba(0,0,0,0.35)]"
        >
            <div class="flex items-center justify-between gap-4 border-b border-(--line) px-6 py-4">
                <h2
                    id="users-media-title"
                    class="m-0 text-lg font-bold text-(--text)"
                >
                    Media library
                </h2>
                <button
                    type="button"
                    id="close-users-media-btn"
                    class="grid size-8 cursor-pointer place-items-center rounded-lg border-0 bg-transparent text-(--muted) hover:text-(--text)"
                    aria-label="Close"
                >
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                </button>
            </div>
            <div class="border-b border-(--line) px-6 py-3">
                <input
                    type="search"
                    id="users-media-search"
                    class="min-h-10 w-full rounded-xl border border-(--line) bg-(--page) px-3.5 py-2 text-sm text-(--text) outline-none placeholder:text-(--muted)/70 focus:border-(--accent)"
                    placeholder="Search media by URL..."
                />
            </div>
            <div
                id="users-media-grid"
                class="grid flex-1 grid-cols-2 gap-3 overflow-y-auto p-6 sm:grid-cols-4"
            ></div>
            <div
                class="flex items-center justify-between gap-4 border-t border-(--line) px-6 py-3 text-xs text-(--muted)"
            >
                <span id="users-media-meta"></span>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        id="users-media-prev-btn"
                        class="cursor-pointer rounded-lg border border-(--line) px-3 py-1.5 font-semibold text-(--text) disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        Prev
                    </button>
                    <button
                        type="button"
                        id="users-media-next-btn"
                        class="cursor-pointer rounded-lg border border-(--line) px-3 py-1.5 font-semibold text-(--text) disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        Next
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
