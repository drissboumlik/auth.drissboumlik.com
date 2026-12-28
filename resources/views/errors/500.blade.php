@extends ('auth.app', ['title' => 'Server error'])

@section ('content')
    @include ('errors.partials.page',
        [
            'icon' => 'fa-triangle-exclamation',
            'title' => 'Something went wrong',
            'message' => 'We hit an unexpected error. Please try again in a little while.'
        ])
@endsection
