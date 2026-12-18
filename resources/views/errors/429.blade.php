@include('errors.page', [
    'code'    => 429,
    'icon'    => 'fa-hourglass-half',
    'heading' => 'Too Many Attempts',
    'text'    => 'Please wait a little while before trying again.',
])
