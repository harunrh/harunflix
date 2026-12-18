@extends('layouts.app')

@section('title', 'Members - HarunFlix')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0"><i class="fas fa-users me-2"></i>All Members</h2>
    <span class="text-muted">{{ $users->total() }} members</span>
</div>

<div class="row g-3">
    @foreach($users as $user)
    <div class="col-md-6 col-lg-4">
        <a href="{{ route('users.show', $user->username) }}" class="text-decoration-none">
            <div class="card h-100 user-card">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="letter-avatar mx-auto"
                        style="width: 60px; height: 60px; font-size: 24px;">
                        {{ strtoupper(substr($user->username, 0, 1)) }}
                    </div>
                    <div>
                        <h6 class="mb-1">{{ $user->username }}</h6>
                        <small class="text-muted">
                            <i class="fas fa-star me-1 text-warning"></i>{{ $user->reviews_count + $user->series_reviews_count }} {{ Str::plural('review', $user->reviews_count + $user->series_reviews_count) }}
                        </small>
                    </div>
                </div>
            </div>
        </a>
    </div>
    @endforeach
</div>

<div class="mt-4 d-flex justify-content-center">
    {{ $users->links() }}
</div>
@endsection