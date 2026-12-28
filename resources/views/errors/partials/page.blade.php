<div class="flex min-h-screen flex-1 flex-col">
    <section
        class="flex flex-1 items-center justify-center px-5 py-[clamp(3rem,8vw,6rem)]"
        aria-labelledby="error-title"
    >
        <div class="w-full max-w-xl text-center">
            <span
                class="mx-auto mb-7 flex h-16 w-16 items-center justify-center rounded-2xl border border-[color-mix(in_srgb,var(--accent)_22%,transparent)] bg-[color-mix(in_srgb,var(--accent)_10%,transparent)] text-2xl text-(--accent)"
                aria-hidden="true"
            >
                @switch ($icon)
                    @case ('fa-lock')
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="5" y="11" width="14" height="10" rx="2"></rect>
                            <path d="M8 11V8a4 4 0 0 1 8 0v3"></path>
                        </svg>
                        @break
                    @case ('fa-triangle-exclamation')
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"></path>
                            <path d="M12 9v4"></path>
                            <path d="M12 17h.01"></path>
                        </svg>
                        @break
                    @case ('fa-screwdriver-wrench')
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76Z"></path>
                        </svg>
                        @break
                    @default
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"></circle>
                            <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"></polygon>
                        </svg>
                @endswitch
            </span>
            <h1
                class="m-0 text-[clamp(2rem,5vw,3rem)] leading-[1.15] font-bold tracking-[-0.055em] text-(--text)"
                id="error-title"
            >
                {{ $title }}
            </h1>
            <p class="mx-auto mt-4 max-w-lg text-base leading-[1.75] text-(--muted)">{{ $message }}</p>
            <a
                href="{{ route('home') }}"
                class="mt-8 inline-flex min-h-[2.9rem] items-center justify-center gap-2 rounded-[0.7rem] border border-transparent bg-(--accent) px-[1.15rem] py-[0.7rem] text-[0.92rem] font-bold text-(--accent-ink) transition hover:-translate-y-0.5"
            >
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M19 12H5M11 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
                <span>Back to home</span>
            </a>
        </div>
    </section>
</div>
