@extends ('auth.app', ['title' => 'Unavailable'])

@section ('content')
    @include ('errors.partials.page',
        [
            'icon' => 'fa-screwdriver-wrench',
            'title' => 'We’ll be back soon',
            'message' => 'The site is temporarily unavailable while we make a few improvements.'
        ])
@endsection
