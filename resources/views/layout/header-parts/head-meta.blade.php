<meta charset="utf-8" />
<meta
    name="viewport"
    content="width=device-width, initial-scale=1"
/>
<meta
    name="description"
    content="Sign in to Driss Boumlik services."
/>
<meta
    name="author"
    content="{{ config('ui.author.name') }}"
/>
<meta
    name="robots"
    content="noindex, nofollow"
/>
<meta
    name="csrf-token"
    content="{{ csrf_token() }}"
/>

@if (config('properties.assets.url'))
    <link
        rel="shortcut icon"
        href="{{ config('properties.assets.url') . '/img/me/circle-256.ico' }}"
    />
    <link
        rel="icon"
        type="image/x-icon"
        sizes="192x192"
        href="{{ config('properties.assets.url') . '/img/me/circle-256.ico' }}"
    />
    <link
        rel="apple-touch-icon"
        sizes="180x180"
        href="{{ config('properties.assets.url') . '/img/me/circle-256.ico' }}"
    />
@endif
