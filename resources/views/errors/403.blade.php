@extends ('auth.app', ['title' => 'Forbidden'])

@section ('content')
    @include ('errors.partials.page',
        [
            'icon' => 'fa-lock',
            'title' => 'Access denied',
            'message' => 'You may need to sign in or request access before viewing this page.'
        ])
@endsection
