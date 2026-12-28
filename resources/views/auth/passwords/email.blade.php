@extends ('auth.app', ['title' => 'Password Request'])

@section ('content')
    <main
        class="relative grid min-h-screen place-items-center overflow-hidden bg-[radial-gradient(ellipse_at_18%_18%,color-mix(in_srgb,var(--accent)_12%,transparent),transparent_28rem),var(--page)] px-4 py-8 before:absolute before:-top-52 before:-right-36 before:z-0 before:aspect-square before:w-88 before:rounded-full before:border before:border-[color-mix(in_srgb,var(--accent)_15%,transparent)] before:content-[''] after:absolute after:-right-12 after:-bottom-64 after:z-0 after:aspect-square after:w-120 after:rounded-full after:border after:border-[color-mix(in_srgb,var(--accent)_15%,transparent)] after:content-['']"
    >
        <section
            class="relative z-10 grid min-h-144 w-full max-w-232 grid-cols-[minmax(0,0.85fr)_minmax(0,1fr)] overflow-hidden rounded-3xl border border-(--line) bg-(--surface) shadow-[0_2rem_6rem_rgba(0,0,0,0.2)] max-[700px]:max-w-120 max-[700px]:grid-cols-1"
            aria-labelledby="auth-title"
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
                <p class="mb-[0.65rem] font-mono text-xs font-bold tracking-[0.12em] text-(--accent) uppercase">Account recovery</p>
                <h1
                    class="m-0 text-[clamp(2rem,4vw,2.8rem)] leading-[1.05] font-bold tracking-[-0.065em] text-(--text)"
                    id="auth-title"
                >
                    Forgot your password?
                </h1>
                <p class="mt-[0.9rem] mb-8 text-[0.92rem] text-(--muted)">Enter your email and we’ll send you a link to reset your password.</p>

                @if (session('status'))
                    <div
                        class="mb-5 rounded-xl border border-[color-mix(in_srgb,var(--accent)_30%,var(--line))] bg-[color-mix(in_srgb,var(--accent)_8%,var(--surface))] p-3 text-sm text-(--text)"
                        role="status"
                    >
                        {{ session('status') }}
                    </div>
                @endif

                <form
                    class="grid gap-5"
                    method="POST"
                    action="{{ route('password.email') }}"
                >
                    @csrf
                    <div class="grid gap-2">
                        <label
                            class="text-[0.82rem] font-semibold text-(--text)"
                            for="email"
                            >Email address</label
                        >
                        <input
                            type="email"
                            id="email"
                            class="min-h-[3.1rem] w-full rounded-[0.7rem] border border-(--line) bg-(--page)
                            px-[0.9rem] py-3 text-(--text) outline-none transition placeholder:text-(--muted)
                            placeholder:opacity-70 focus:border-(--accent)
                            focus:shadow-[0_0_0_3px_color-mix(in_srgb,var(--accent)_15%,transparent)]
                            @error('email') border-(--danger) @enderror"
                            placeholder="you@example.com"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autocomplete="email"
                            autofocus
                        />
                        @error ('email')
                            <span
                                class="text-xs text-(--danger)"
                                role="alert"
                                >{{ $message }}</span
                            >
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="flex min-h-12 cursor-pointer items-center justify-between gap-4 rounded-xl border border-transparent bg-(--accent) px-4 py-3 text-sm font-bold text-(--accent-ink) transition hover:-translate-y-px hover:brightness-105"
                    >
                        <span>Send Password Reset Link</span>
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"></path>
                        </svg>
                    </button>
                </form>

                <a
                    class="mt-6 inline-block text-xs font-semibold text-(--accent) hover:underline hover:underline-offset-4"
                    href="{{ route('login') }}"
                    >← Back to sign in</a
                >
            </div>
        </section>
    </main>
@endsection
