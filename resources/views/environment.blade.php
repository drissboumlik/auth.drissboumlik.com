@extends ('auth.app', ['title' => 'Environment'])

@section ('post-header-assets')
    @vite (['resources/js/pages/environment.js'])
@endsection

@section ('content')
    <main
        class="relative grid min-h-screen place-items-center overflow-hidden bg-[radial-gradient(ellipse_at_18%_18%,color-mix(in_srgb,var(--accent)_12%,transparent),transparent_28rem),var(--page)] px-4 py-10 before:absolute before:-top-52 before:-right-36 before:z-0 before:aspect-square before:w-88 before:rounded-full before:border before:border-[color-mix(in_srgb,var(--accent)_15%,transparent)] before:content-[''] after:absolute after:-right-12 after:-bottom-64 after:z-0 after:aspect-square after:w-120 after:rounded-full after:border after:border-[color-mix(in_srgb,var(--accent)_15%,transparent)] after:content-['']"
    >
        <section
            class="relative z-10 w-full max-w-5xl overflow-hidden rounded-3xl border border-(--line) bg-(--surface) p-[clamp(1.5rem,4vw,2.75rem)] shadow-[0_2rem_6rem_rgba(0,0,0,0.2)]"
            aria-labelledby="environment-title"
        >
            <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="mb-2 font-mono text-xs font-bold tracking-[0.12em] text-(--accent) uppercase">Configuration</p>
                    <h1
                        class="m-0 text-[clamp(1.8rem,4vw,2.4rem)] leading-[1.08] font-bold tracking-[-0.055em] text-(--text)"
                        id="environment-title"
                    >
                        Environment
                    </h1>
                    <p class="mt-2 mb-0 text-[0.92rem] text-(--muted)">Manage application environment variables and clear cached config on save.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('profile') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-(--line) bg-(--page) px-3.5 py-2 text-xs font-semibold text-(--text) transition hover:border-(--accent) hover:text-(--accent)"
                    >
                        Profile
                    </a>
                    <a
                        href="{{ route('users') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-(--line) bg-(--page) px-3.5 py-2 text-xs font-semibold text-(--text) transition hover:border-(--accent) hover:text-(--accent)"
                    >
                        Users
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
                id="env-status-banner"
                class="mb-6 hidden rounded-xl border border-[color-mix(in_srgb,var(--accent)_30%,var(--line))] bg-[color-mix(in_srgb,var(--accent)_8%,var(--surface))] p-3.5 text-sm text-(--text)"
                role="status"
            ></div>

            <form
                id="env-form"
                class="grid gap-5"
                method="POST"
                action="{{ route('api.environment.update') }}"
            >
                @csrf

                @foreach ($envGroups as $group => $vars)
                    <div class="overflow-hidden rounded-2xl border border-(--line) bg-(--page)">
                        <div
                            class="flex flex-wrap items-center justify-between gap-3 border-b border-(--line) bg-(--surface-raised) px-5 py-3.5"
                        >
                            <h2
                                class="m-0 font-mono text-xs font-bold tracking-[0.1em] text-(--text) uppercase"
                            >
                                {{ $group }}
                            </h2>
                            <button
                                type="submit"
                                form="env-form"
                                data-env-save-btn
                                class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-transparent bg-(--accent) px-4 py-1.5 text-xs font-bold text-(--accent-ink) transition hover:brightness-105 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <span>Save</span>
                            </button>
                        </div>

                        <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($vars as $key => $value)
                                <div class="grid min-w-0 gap-1.5">
                                    <label
                                        class="block truncate font-mono text-xs font-semibold text-(--muted)"
                                        for="{{ $key }}"
                                        title="{{ $key }}"
                                    >
                                        {{ $key }}
                                    </label>
                                    <input
                                        type="text"
                                        class="min-h-10 w-full rounded-xl border border-(--line) bg-(--surface) px-3 py-2 text-sm text-(--text) transition outline-none placeholder:text-(--muted)/70 focus:border-(--accent) focus:shadow-[0_0_0_3px_color-mix(in_srgb,var(--accent)_15%,transparent)]"
                                        id="{{ $key }}"
                                        name="{{ $key }}"
                                        placeholder="Env variable"
                                        value="{{ $value }}"
                                    />
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </form>
        </section>
    </main>
@endsection
