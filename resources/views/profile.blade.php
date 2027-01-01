@extends ('auth.app', ['title' => 'Profile'])

@section ('post-header-assets')
    @vite (['resources/js/pages/profile.js'])
@endsection

@section ('content')
    @php
        $avatarCompressed = $user->avatar?->compressed ?? ($user->avatar?->original ?? null);
        $avatarOriginal = $user->avatar?->original ?? ($user->avatar?->compressed ?? null);
        $initials = collect(explode(' ', trim($user->name)))
            ->filter()
            ->take(2)
            ->map(fn(string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    @endphp
    <main
        class="relative grid min-h-screen place-items-center overflow-hidden bg-[radial-gradient(ellipse_at_18%_18%,color-mix(in_srgb,var(--accent)_12%,transparent),transparent_28rem),var(--page)] px-4 py-10 before:absolute before:-top-52 before:-right-36 before:z-0 before:aspect-square before:w-88 before:rounded-full before:border before:border-[color-mix(in_srgb,var(--accent)_15%,transparent)] before:content-[''] after:absolute after:-right-12 after:-bottom-64 after:z-0 after:aspect-square after:w-120 after:rounded-full after:border after:border-[color-mix(in_srgb,var(--accent)_15%,transparent)] after:content-['']"
    >
        <section
            class="relative z-10 w-full max-w-2xl overflow-hidden rounded-3xl border border-(--line) bg-(--surface) p-[clamp(1.75rem,4vw,3rem)] shadow-[0_2rem_6rem_rgba(0,0,0,0.2)]"
            aria-labelledby="profile-title"
            data-media-url="{{ route('api.media.index') }}"
            data-upload-status-url="{{ route('api.uploads.status', ['uploadId' => '__UPLOAD_ID__']) }}"
            data-remove-avatar-url="{{ route('api.profile.avatar.destroy') }}"
            data-has-avatar="{{ $avatarCompressed ? '1' : '0' }}"
            data-upload-id="{{ session('upload_id') }}"
        >
            <div class="mb-8 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="mb-2 font-mono text-xs font-bold tracking-[0.12em] text-(--accent) uppercase">Account settings</p>
                    <h1
                        class="m-0 text-[clamp(1.8rem,4vw,2.4rem)] leading-[1.08] font-bold tracking-[-0.055em] text-(--text)"
                        id="profile-title"
                    >
                        Edit profile
                    </h1>
                    <p class="mt-2 mb-0 text-[0.92rem] text-(--muted)">Update your personal details, avatar, and password.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('users') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-(--line) bg-(--page) px-3.5 py-2 text-xs font-semibold text-(--text) transition hover:border-(--accent) hover:text-(--accent)"
                    >
                        Users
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
                </div>
            </div>

            <div
                id="profile-status-banner"
                class="mb-6 {{ session('status') ? '' : 'hidden' }} rounded-xl border border-[color-mix(in_srgb,var(--accent)_30%,var(--line))]
                bg-[color-mix(in_srgb,var(--accent)_8%,var(--surface))] p-3.5 text-sm text-(--text)"
                role="status"
            >
                {{ session('status') }}
            </div>

            <form
                id="profile-form"
                class="grid gap-6"
                method="POST"
                action="{{ route('api.profile.update') }}"
                enctype="multipart/form-data"
            >
                @csrf
                <input
                    type="hidden"
                    name="avatar_media_id"
                    id="avatar-media-id"
                    value="{{ old('avatar_media_id') }}"
                />
                <input
                    type="hidden"
                    name="remove_avatar"
                    id="remove-avatar-input"
                    value="0"
                />

                <div class="rounded-2xl border border-(--line) bg-(--page) p-5">
                    <div class="flex flex-wrap items-center gap-5">
                        <div class="relative shrink-0">
                            <img
                                id="avatar-preview-img"
                                src="{{ $avatarCompressed ?? '' }}"
                                @if ($avatarOriginal) data-src="{{ $avatarOriginal }}" @endif
                                alt="{{ $user->name }}"
                                loading="lazy"
                                class="lazyload size-20 rounded-full border border-(--line) object-cover {{ $avatarCompressed ? '' : 'hidden' }}"
                            />
                            <div
                                id="avatar-preview-fallback"
                                class="grid size-20 place-items-center rounded-full border border-[color-mix(in_srgb,var(--accent)_35%,var(--line))]
                                bg-[color-mix(in_srgb,var(--accent)_14%,var(--surface-raised))] text-xl font-bold text-(--accent) {{ $avatarCompressed ? 'hidden' : '' }}"
                            >
                                {{ $initials ?: 'U' }}
                            </div>
                        </div>

                        <div class="grid min-w-0 flex-1 gap-3">
                            <div>
                                <p class="m-0 text-sm font-semibold text-(--text)">Profile avatar</p>
                                <p class="m-0 mt-0.5 text-xs text-(--muted)">Uploaded images are sent to WS and saved in the media library (max 5 MB).</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <label
                                    for="avatar"
                                    class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-transparent bg-(--accent) px-3.5 py-2 text-xs font-bold text-(--accent-ink) transition hover:brightness-105"
                                >
                                    <span>Upload image</span>
                                    <input
                                        type="file"
                                        id="avatar"
                                        name="avatar"
                                        accept="image/*"
                                        class="sr-only"
                                    />
                                </label>
                                <button
                                    type="button"
                                    id="open-media-library-btn"
                                    class="cursor-pointer rounded-xl border border-(--line) bg-(--surface) px-3.5 py-2 text-xs font-semibold text-(--text) transition hover:border-(--accent) hover:text-(--accent)"
                                >
                                    Choose from library
                                </button>
                                <button
                                    type="button"
                                    id="remove-avatar-btn"
                                    class="{{ $avatarCompressed ? '' : 'hidden' }} cursor-pointer rounded-xl border border-(--line) bg-transparent px-3.5 py-2
                                    text-xs font-semibold text-(--danger) transition hover:border-(--danger)"
                                >
                                    Remove
                                </button>
                            </div>
                            <p id="avatar-selection-label" class="m-0 hidden text-xs text-(--accent)"></p>
                            <span
                                data-error-for="avatar"
                                class="text-xs text-(--danger) @error('avatar') @else hidden @enderror"
                                role="alert"
                            >
                                @error ('avatar') {{ $message }}@enderror
                            </span>
                            <span
                                data-error-for="avatar_media_id"
                                class="text-xs text-(--danger) @error('avatar_media_id') @else hidden @enderror"
                                role="alert"
                            >
                                @error ('avatar_media_id') {{ $message }}@enderror
                            </span>
                        </div>
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <label
                            class="text-[0.82rem] font-semibold text-(--text)"
                            for="name"
                            >Name</label
                        >
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name', $user->name) }}"
                            class="min-h-[3.1rem] w-full rounded-[0.7rem] border border-(--line) bg-(--page)
                            px-[0.9rem] py-3 text-(--text) outline-none transition placeholder:text-(--muted)
                            placeholder:opacity-70 focus:border-(--accent)
                            focus:shadow-[0_0_0_3px_color-mix(in_srgb,var(--accent)_15%,transparent)]
                            @error('name') border-(--danger) @enderror"
                            required
                            maxlength="100"
                            autocomplete="name"
                        />
                        <span
                            data-error-for="name"
                            class="text-xs text-(--danger) @error('name') @else hidden @enderror"
                            role="alert"
                        >
                            @error ('name') {{ $message }}@enderror
                        </span>
                    </div>

                    <div class="grid gap-2">
                        <label
                            class="text-[0.82rem] font-semibold text-(--text)"
                            for="email"
                            >Email address</label
                        >
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            class="min-h-[3.1rem] w-full rounded-[0.7rem] border border-(--line) bg-(--page)
                            px-[0.9rem] py-3 text-(--text) outline-none transition placeholder:text-(--muted)
                            placeholder:opacity-70 focus:border-(--accent)
                            focus:shadow-[0_0_0_3px_color-mix(in_srgb,var(--accent)_15%,transparent)]
                            @error('email') border-(--danger) @enderror"
                            required
                            autocomplete="email"
                        />
                        <span
                            data-error-for="email"
                            class="text-xs text-(--danger) @error('email') @else hidden @enderror"
                            role="alert"
                        >
                            @error ('email') {{ $message }}@enderror
                        </span>
                    </div>
                </div>

                <div class="grid gap-5 border-t border-(--line) pt-6">
                    <div>
                        <h2 class="m-0 text-sm font-bold text-(--text)">Change password</h2>
                        <p class="m-0 mt-1 text-xs text-(--muted)">Leave these blank if you want to keep your current password.</p>
                    </div>

                    <div class="grid gap-2">
                        <label
                            class="text-[0.82rem] font-semibold text-(--text)"
                            for="current_password"
                            >Current password</label
                        >
                        <div class="password-form-input relative">
                            <input
                                type="password"
                                id="current_password"
                                name="current_password"
                                class="min-h-[3.1rem] w-full rounded-[0.7rem] border border-(--line) bg-(--page)
                                px-[0.9rem] py-3 pr-12 text-(--text) outline-none transition placeholder:text-(--muted)
                                placeholder:opacity-70 focus:border-(--accent)
                                focus:shadow-[0_0_0_3px_color-mix(in_srgb,var(--accent)_15%,transparent)]
                                @error('current_password') border-(--danger) @enderror"
                                placeholder="Enter current password"
                                autocomplete="current-password"
                            />
                            <button
                                class="show-password absolute top-1/2 right-3 grid h-8 w-8 -translate-y-1/2 cursor-pointer place-items-center rounded-lg border-0 bg-transparent text-(--muted) hover:text-(--accent)"
                                type="button"
                                aria-label="Show password"
                            >
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        <span
                            data-error-for="current_password"
                            class="text-xs text-(--danger) @error('current_password') @else hidden @enderror"
                            role="alert"
                        >
                            @error ('current_password') {{ $message }}@enderror
                        </span>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <label
                                class="text-[0.82rem] font-semibold text-(--text)"
                                for="password"
                                >New password</label
                            >
                            <div class="password-form-input relative">
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="min-h-[3.1rem] w-full rounded-[0.7rem] border border-(--line) bg-(--page)
                                    px-[0.9rem] py-3 pr-12 text-(--text) outline-none transition placeholder:text-(--muted)
                                    placeholder:opacity-70 focus:border-(--accent)
                                    focus:shadow-[0_0_0_3px_color-mix(in_srgb,var(--accent)_15%,transparent)]
                                    @error('password') border-(--danger) @enderror"
                                    placeholder="New password"
                                    autocomplete="new-password"
                                />
                                <button
                                    class="show-password absolute top-1/2 right-3 grid h-8 w-8 -translate-y-1/2 cursor-pointer place-items-center rounded-lg border-0 bg-transparent text-(--muted) hover:text-(--accent)"
                                    type="button"
                                    aria-label="Show password"
                                >
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                            <span
                                data-error-for="password"
                                class="text-xs text-(--danger) @error('password') @else hidden @enderror"
                                role="alert"
                            >
                                @error ('password') {{ $message }}@enderror
                            </span>
                        </div>

                        <div class="grid gap-2">
                            <label
                                class="text-[0.82rem] font-semibold text-(--text)"
                                for="password_confirmation"
                                >Confirm password</label
                            >
                            <div class="password-form-input relative">
                                <input
                                    type="password"
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    class="min-h-[3.1rem] w-full rounded-[0.7rem] border border-(--line) bg-(--page) px-[0.9rem] py-3 pr-12 text-(--text) transition outline-none placeholder:text-(--muted) placeholder:opacity-70 focus:border-(--accent) focus:shadow-[0_0_0_3px_color-mix(in_srgb,var(--accent)_15%,transparent)]"
                                    placeholder="Confirm password"
                                    autocomplete="new-password"
                                />
                                <button
                                    class="show-password absolute top-1/2 right-3 grid h-8 w-8 -translate-y-1/2 cursor-pointer place-items-center rounded-lg border-0 bg-transparent text-(--muted) hover:text-(--accent)"
                                    type="button"
                                    aria-label="Show password"
                                >
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <div
                class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-(--line) pt-6"
            >
                <button
                    type="submit"
                    id="profile-submit-btn"
                    form="profile-form"
                    class="flex min-h-12 min-w-44 cursor-pointer items-center justify-between gap-4 rounded-xl border border-transparent bg-(--accent) px-5 py-3 text-sm font-bold text-(--accent-ink) transition hover:-translate-y-px hover:brightness-105 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span id="profile-submit-label">Save changes</span>
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                </button>

                @include ('components.logout-button',
                    [
                        'buttonClasses' =>
                            'flex min-h-12 items-center gap-2 rounded-xl border border-(--line) bg-(--page) px-4 py-3 text-sm font-semibold text-(--text) transition hover:border-(--danger) hover:text-(--danger) cursor-pointer'
                    ])
            </div>
        </section>
    </main>

    <div
        id="media-library-modal"
        class="fixed inset-0 z-50 hidden place-items-center bg-black/60 p-4 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
        aria-labelledby="media-library-title"
    >
        <div
            class="flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-(--line) bg-(--surface) shadow-[0_2rem_6rem_rgba(0,0,0,0.35)]"
        >
            <div class="flex items-center justify-between gap-4 border-b border-(--line) px-6 py-4">
                <h2
                    id="media-library-title"
                    class="m-0 text-lg font-bold text-(--text)"
                >
                    Media library
                </h2>
                <button
                    type="button"
                    id="close-media-library-btn"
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
                    id="media-library-search"
                    class="min-h-10 w-full rounded-xl border border-(--line) bg-(--page) px-3.5 py-2 text-sm text-(--text) outline-none placeholder:text-(--muted)/70 focus:border-(--accent)"
                    placeholder="Search media by URL..."
                />
            </div>
            <div
                id="media-library-grid"
                class="grid flex-1 grid-cols-2 gap-3 overflow-y-auto p-6 sm:grid-cols-4"
            ></div>
            <div
                class="flex items-center justify-between gap-4 border-t border-(--line) px-6 py-3 text-xs text-(--muted)"
            >
                <span id="media-library-meta"></span>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        id="media-prev-btn"
                        class="cursor-pointer rounded-lg border border-(--line) px-3 py-1.5 font-semibold text-(--text) disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        Prev
                    </button>
                    <button
                        type="button"
                        id="media-next-btn"
                        class="cursor-pointer rounded-lg border border-(--line) px-3 py-1.5 font-semibold text-(--text) disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        Next
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
