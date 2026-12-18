{{-- shared body for the error pages (404, 429, 500), inside the normal site layout --}}
@extends('layouts.app')

@section('title', $heading . ' - HarunFlix')

@section('content')
<div class="row justify-content-center my-5">
    <div class="col-md-8 col-lg-6 text-center">
        <div class="card">
            <div class="card-body p-5">
                <i class="fas {{ $icon }} fa-4x text-muted mb-4"></i>
                <h1 class="display-4 fw-bold mb-2">{{ $code }}</h1>
                <h2 class="h4 mb-3">{{ $heading }}</h2>
                <p class="text-muted mb-4">{{ $text }}</p>
                <a href="{{ url('/') }}" class="btn btn-primary">
                    <i class="fas fa-home me-1"></i>Back to Home
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
