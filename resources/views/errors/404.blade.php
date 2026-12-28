@extends ('auth.app', ['title' => 'Page Not Found'])

@section ('content')
    @include ('errors.partials.page',
        [
            'icon' => 'fa-compass',
            'title' => 'Page Not Found',
            'message' =>
                'The link may be outdated, or the page may have moved. Let’s get you back on track.'
        ])
@endsection
