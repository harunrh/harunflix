@extends('layouts.app')

@section('title', 'My Reviews - HarunFlix')

@section('content')

<!-- Flash Messages -->
@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2 mb-0">
        <i class="fas fa-star text-warning me-2"></i>My Reviews
    </h1>
    <a href="{{ route('home') }}" class="btn btn-primary">
        <i class="fas fa-edit me-2"></i>Write a Review
    </a>
</div>

<!-- Tabs: Movies / Series -->
<ul class="nav nav-tabs mb-3" id="myReviewsTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="movie-reviews-tab" data-bs-toggle="tab" data-bs-target="#movie-reviews" type="button">
            <i class="fas fa-film me-1"></i>Movie Reviews ({{ $reviews->count() }})
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="series-reviews-tab" data-bs-toggle="tab" data-bs-target="#series-reviews" type="button">
            <i class="fas fa-tv me-1"></i>Series Reviews ({{ $seriesReviews->count() }})
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- Movie Reviews -->
    <div class="tab-pane fade show active" id="movie-reviews" role="tabpanel">
        @if($reviews->count() > 0)
            @foreach($reviews as $review)
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row">
                        <div class="col-auto">
                            <a href="{{ route('movie.show', $review->movie_id) }}">
                                <img src="https://image.tmdb.org/t/p/w92{{ $review->poster_path ?? '' }}"
                                    alt="{{ $review->movie_title }}"
                                    class="rounded shadow-sm"
                                    style="width: 70px; height: 105px; object-fit: cover;"
                                     onerror="this.onerror=null;this.src='{{ asset('images/no-poster.jpg') }}'">
                            </a>
                        </div>

                        <div class="col">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h5 class="mb-1">
                                        <a href="{{ route('movie.show', $review->movie_id) }}" class="text-decoration-none">
                                            {{ $review->movie_title }}
                                        </a>
                                    </h5>
                                    @if($review->release_year)
                                    <small class="text-muted">{{ $review->release_year }}</small>
                                    @endif
                                </div>
                                <span class="badge bg-primary" style="font-size: 0.9rem;">
                                    {{ number_format($review->rating, 1) }}/10
                                </span>
                            </div>

                            <p class="mb-2 fst-italic text-light">
                                {{ $review->review_text ?: 'No written review' }}
                            </p>

                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    Reviewed on {{ $review->created_at->format('M d, Y') }}
                                </small>
                                <div class="d-flex gap-2">
                                <a href="{{ route('movie.show', $review->movie_id) }}?review=1" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit me-1"></i>Edit
                                </a>
                                <form action="{{ route('review.destroy', $review->review_id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this review?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-trash me-1"></i>Delete
                                    </button>
                                </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        @else
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-star fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">No Movie Reviews Yet</h4>
                    <p class="text-muted mb-4">Start reviewing movies to see them here!</p>
                    <a href="{{ route('movies.index') }}" class="btn btn-primary">
                        <i class="fas fa-film me-2"></i>Browse Movies
                    </a>
                </div>
            </div>
        @endif
    </div>

    <!-- Series Reviews -->
    <div class="tab-pane fade" id="series-reviews" role="tabpanel">
        @if($seriesReviews->count() > 0)
            @foreach($seriesReviews as $sr)
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row">
                        <div class="col-auto">
                            <a href="{{ $sr->url }}">
                                <img src="https://image.tmdb.org/t/p/w92{{ $sr->poster_path ?? '' }}"
                                    alt="{{ $sr->series_name }}"
                                    class="rounded shadow-sm"
                                    style="width: 70px; height: 105px; object-fit: cover;"
                                     onerror="this.onerror=null;this.src='{{ asset('images/no-poster.jpg') }}'">
                            </a>
                        </div>

                        <div class="col">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h5 class="mb-1">
                                        <a href="{{ $sr->url }}" class="text-decoration-none">{{ $sr->series_name }}</a>
                                    </h5>
                                    <span class="badge bg-secondary">
                                        {{ $sr->season_label }}
                                    </span>
                                </div>
                                <span class="badge bg-primary" style="font-size: 0.9rem;">
                                    {{ number_format($sr->rating, 1) }}/10
                                </span>
                            </div>

                            <p class="mb-2 fst-italic text-light">
                                {{ $sr->review_text ?: 'No written review' }}
                            </p>

                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    Reviewed on {{ $sr->created_at->format('M d, Y') }}
                                </small>
                                <div class="d-flex gap-2">
                                <a href="{{ $sr->url }}?review=1" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit me-1"></i>Edit
                                </a>
                                <form action="{{ route('series-review.destroy', $sr->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this review?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-trash me-1"></i>Delete
                                    </button>
                                </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        @else
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-tv fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">No Series Reviews Yet</h4>
                    <p class="text-muted mb-4">Start reviewing TV series to see them here!</p>
                    <a href="{{ route('series.index') }}" class="btn btn-primary">
                        <i class="fas fa-tv me-2"></i>Browse Series
                    </a>
                </div>
            </div>
        @endif
    </div>
</div>

@endsection
