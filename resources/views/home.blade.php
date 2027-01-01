@extends ('auth.app', ['title' => 'Account'])

@section ('content')
    @php
        $user = auth()->user();
        $avatarCompressed = $user->avatar?->compressed ?? ($user->avatar?->original ?? null);
        $avatarOriginal = $user->avatar?->original ?? ($user->avatar?->compressed ?? null);
        $initials = collect(explode(' ', trim($user->name)))
            ->filter()
            ->take(2)
            ->map(fn(string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    @endphp
    <main
        class="relative grid min-h-screen place-items-center overflow-hidden bg-[radial-gradient(ellipse_at_18%_18%,color-mix(in_srgb,var(--accent)_12%,transparent),transparent_28rem),var(--page)] px-4 py-8 before:absolute before:-top-52 before:-right-36 before:z-0 before:aspect-square before:w-88 before:rounded-full before:border before:border-[color-mix(in_srgb,var(--accent)_15%,transparent)] before:content-[''] after:absolute after:-right-12 after:-bottom-64 after:z-0 after:aspect-square after:w-120 after:rounded-full after:border after:border-[color-mix(in_srgb,var(--accent)_15%,transparent)] after:content-['']"
    >
        <section
            class="relative z-10 grid min-h-144 w-full max-w-232 grid-cols-[minmax(0,0.85fr)_minmax(0,1fr)] overflow-hidden rounded-3xl border border-(--line) bg-(--surface) shadow-[0_2rem_6rem_rgba(0,0,0,0.2)] max-[700px]:min-h-0 max-[700px]:max-w-120 max-[700px]:grid-cols-1"
            aria-labelledby="account-title"
        >
            <div
                class="relative flex min-h-full items-end overflow-hidden bg-[radial-gradient(ellipse_at_50%_40%,color-mix(in_srgb,var(--accent)_22%,transparent),transparent_50%),linear-gradient(145deg,var(--surface-raised),var(--page))] p-10 before:absolute before:top-1/2 before:left-1/2 before:aspect-square before:w-76 before:-translate-x-1/2 before:-translate-y-1/2 before:rounded-full before:border before:border-[color-mix(in_srgb,var(--accent)_28%,transparent)] before:content-[''] after:absolute after:top-1/2 after:left-1/2 after:aspect-square after:w-52 after:-translate-x-1/2 after:-translate-y-1/2 after:rounded-full after:border after:border-[color-mix(in_srgb,var(--accent)_42%,transparent)] after:content-[''] max-[700px]:hidden"
                aria-hidden="true"
            >
                <span
                    class="absolute top-1/2 left-1/2 aspect-square w-20 -translate-x-1/2 -translate-y-1/2 rounded-full bg-(--accent) shadow-[0_0_5rem_color-mix(in_srgb,var(--accent)_55%,transparent)]"
                ></span>
            </div>
            <div class="self-center p-[clamp(2rem,5vw,4rem)] max-[700px]:p-8">
                <div class="mb-6 flex items-center gap-4">
                    @if ($avatarCompressed)
                        <img
                            src="{{ $avatarCompressed }}"
                            data-src="{{ $avatarOriginal }}"
                            alt="{{ $user->name }}"
                            loading="lazy"
                            class="lazyload size-16 shrink-0 rounded-full border border-(--line) object-cover shadow-[0_0.5rem_1.5rem_rgba(0,0,0,0.2)]"
                        />
                    @else
                        <div
                            class="grid size-16 shrink-0 place-items-center rounded-full border border-[color-mix(in_srgb,var(--accent)_35%,var(--line))] bg-[color-mix(in_srgb,var(--accent)_14%,var(--surface-raised))] text-lg font-bold text-(--accent)"
                        >
                            {{ $initials ?: 'U' }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <p class="mb-1 font-mono text-xs font-bold tracking-[0.12em] text-(--accent) uppercase">Authenticated</p>
                        <h1
                            class="m-0 truncate text-[clamp(1.6rem,3vw,2.2rem)] leading-[1.08] font-bold tracking-[-0.045em] text-(--text)"
                            id="account-title"
                        >
                            {{ $user->name }}
                        </h1>
                        <p class="m-0 mt-1 truncate text-[0.92rem] text-(--muted)">{{ $user->email }}</p>
                    </div>
                </div>

                @if (session('status'))
                    <div
                        class="mb-6 rounded-xl border border-[color-mix(in_srgb,var(--accent)_30%,var(--line))] bg-[color-mix(in_srgb,var(--accent)_8%,var(--surface))] p-3 text-sm text-(--text)"
                        role="status"
                    >
                        {{ session('status') }}
                    </div>
                @endif

                <div class="grid gap-3">
                    <a
                        href="{{ route('profile') }}"
                        class="flex min-h-12 w-full items-center justify-between gap-4 rounded-xl border border-transparent bg-(--accent) px-4 py-3 text-sm font-bold text-(--accent-ink) transition hover:-translate-y-px hover:brightness-105"
                    >
                        <span>Edit profile</span>
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"></path>
                        </svg>
                    </a>

                    <a
                        href="{{ route('users') }}"
                        class="flex min-h-12 w-full items-center justify-between gap-4 rounded-xl border border-(--line) bg-(--page) px-4 py-3 text-sm font-semibold text-(--text) transition hover:border-(--accent) hover:text-(--accent)"
                    >
                        <span>Manage users</span>
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" stroke-linecap="round" stroke-linejoin="round"></path>
                        </svg>
                    </a>

                    <a
                        href="{{ route('environment') }}"
                        class="flex min-h-12 w-full items-center justify-between gap-4 rounded-xl border border-(--line) bg-(--page) px-4 py-3 text-sm font-semibold text-(--text) transition hover:border-(--accent) hover:text-(--accent)"
                    >
                        <span>Environment variables</span>
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round" stroke-linejoin="round"></path>
                            <circle cx="9" cy="7" r="2" fill="var(--page)"></circle>
                            <circle cx="15" cy="12" r="2" fill="var(--page)"></circle>
                            <circle cx="11" cy="17" r="2" fill="var(--page)"></circle>
                        </svg>
                    </a>

                    @include ('components.logout-button')
                </div>
            </div>
        </section>
    </main>
@endsection
