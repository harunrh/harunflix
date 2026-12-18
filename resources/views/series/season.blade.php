@extends('layouts.app')

@section('title', ($series['name'] ?? 'Series') . ' - ' . ($season['name'] ?? 'Season') . ' - HarunFlix')

@section('content')

@php
    $firstAirYear = (!empty($series['first_air_date'])) ? substr($series['first_air_date'], 0, 4) : null;
@endphp

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('series.show', $series['id']) }}" class="text-decoration-none">{{ $series['name'] }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $season['name'] }}</li>
    </ol>
</nav>

<!-- Season Header -->
<div class="card mb-4">
    <div class="card-body p-0">
        <div class="row g-0">
            <div class="col-md-4 col-lg-3 text-center p-3">
                <img src="https://image.tmdb.org/t/p/w500{{ $season['poster_path'] ?? $series['poster_path'] ?? '' }}"
                     alt="{{ $season['name'] }}"
                     class="img-fluid rounded shadow"
                     style="max-height: 450px;"
                     onerror="this.onerror=null;this.src='{{ asset('images/no-poster.jpg') }}'">
            </div>
            <div class="col-md-8 col-lg-9 p-4">
                <h1 class="h3 mb-1">{{ $series['name'] }}</h1>
                <h2 class="h5 text-muted mb-3">{{ $season['name'] }}</h2>

                <div class="d-flex align-items-center flex-wrap mb-3">
                    @if($seasonCount > 0)
                    <span class="badge bg-primary me-2 mb-1">
                        <i class="fas fa-star"></i> {{ number_format($seasonAverage, 1) }}/10 HarunFlix ({{ $seasonCount }} {{ Str::plural('review', $seasonCount) }})
                    </span>
                    @endif

                    @if(!empty($season['air_date']))
                    <span class="text-light me-3 mb-1">{{ $season['air_date'] }}</span>
                    @endif

                    @if(isset($season['episodes']))
                    <span class="text-light mb-1">{{ count($season['episodes']) }} episodes</span>
                    @endif
                </div>

                <p class="mb-4">{{ $season['overview'] ?: 'No overview available for this season.' }}</p>

                <div class="d-flex gap-2 flex-wrap">
                    @auth
                        <button class="btn {{ $userReview ? 'btn-outline-primary' : 'btn-primary' }}" data-bs-toggle="modal" data-bs-target="#seasonReviewModal">
                            <i class="fas fa-star me-1"></i>{{ $userReview ? 'Edit Your Season Review' : 'Review This Season' }}
                        </button>
                        <form action="{{ $seasonWatched
                                ? route('series.season.unwatched', ['id' => $series['id'], 'season_number' => $seasonNumber])
                                : route('series.season.watched', ['id' => $series['id'], 'season_number' => $seasonNumber]) }}" method="POST">
                            @csrf
                            @if($seasonWatched)
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-success"><i class="fas fa-check me-1"></i>Watched</button>
                            @else
                                <input type="hidden" name="series_name" value="{{ $series['name'] }}">
                                <input type="hidden" name="poster_path" value="{{ $season['poster_path'] ?? $series['poster_path'] ?? '' }}">
                                <input type="hidden" name="season_name" value="{{ $season['name'] }}">
                                <button type="submit" class="btn btn-outline-primary"><i class="fas fa-eye me-1"></i>Mark as Watched</button>
                            @endif
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt me-1"></i>Login to Review
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Season Reviews -->
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-comments me-2"></i>Season Reviews</h5>
            </div>
            <div class="card-body p-0">
                @if($reviews->count() > 0)
                <div class="list-group list-group-flush">
                    @foreach($reviews as $review)
                    <div class="list-group-item p-3">
                        <div class="d-flex">
                            <div class="letter-avatar me-3" style="width: 50px; height: 50px; font-size: 20px;">
                                {{ strtoupper(substr($review->user->username ?? '?', 0, 1)) }}
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between mb-2 flex-wrap">
                                    <div>
                                        <strong>{{ $review->user->username ?? 'Unknown' }}</strong>
                                        <span class="badge bg-primary ms-2">{{ number_format($review->rating, 1) }}/10</span>
                                        @if(auth()->check() && auth()->id() === $review->user_id)
                                        <span class="badge bg-success ms-1">Your Review</span>
                                        @endif
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <small class="text-muted">{{ $review->created_at->format('M d, Y') }}</small>
                                        @if(auth()->check() && auth()->id() === $review->user_id)
                                        <form action="{{ route('series-review.destroy', $review->id) }}" method="POST" onsubmit="return confirm('Delete this review?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                        </form>
                                        @endif
                                    </div>
                                </div>
                                <p class="mb-0 text-light">{{ $review->review_text ?: 'No written review' }}</p>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="text-center py-5">
                    <i class="fas fa-comment-slash fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No reviews for this season yet. Be the first!</p>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Episodes -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list-ol me-2"></i>Episodes</h5>
            </div>
            <div class="list-group list-group-flush" style="max-height: 500px; overflow-y: auto;">
                @if(isset($season['episodes']) && count($season['episodes']) > 0)
                    @foreach($season['episodes'] as $episode)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div style="min-width:0;">
                                <div class="fw-bold" style="font-size:0.9rem;">
                                    {{ $episode['episode_number'] }}. {{ $episode['name'] }}
                                </div>
                                @if(!empty($episode['air_date']))
                                <small class="text-muted">{{ $episode['air_date'] }}</small>
                                @endif
                            </div>
                            @if(isset($episode['vote_average']) && $episode['vote_average'] > 0)
                            <span class="badge bg-warning text-dark flex-shrink-0">
                                <i class="fas fa-star"></i> {{ number_format($episode['vote_average'], 1) }}
                            </span>
                            @endif
                        </div>
                    </div>
                    @endforeach
                @else
                    <div class="list-group-item text-muted text-center py-4">No episode data available.</div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Season Review Modal -->
@auth
<div class="modal fade" id="seasonReviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Review {{ $series['name'] }} — {{ $season['name'] }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('series-review.store') }}" method="POST">
                @csrf
                <input type="hidden" name="tmdb_series_id" value="{{ $series['id'] }}">
                <input type="hidden" name="series_name" value="{{ $series['name'] }}">
                <input type="hidden" name="poster_path" value="{{ $series['poster_path'] ?? '' }}">
                <input type="hidden" name="first_air_year" value="{{ $firstAirYear }}">
                <input type="hidden" name="season_number" value="{{ $seasonNumber }}">
                <input type="hidden" name="season_name" value="{{ $season['name'] }}">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="season_rating" class="form-label">Your Rating (0-10):</label>
                        <div class="rating-input-container">
                            <input type="number" class="form-control rating-input" id="season_rating" name="rating"
                                   min="0" max="10" step="0.5" value="{{ $userReview->rating ?? 8.0 }}" required>
                            <span class="rating-suffix">/10</span>
                        </div>
                        <small class="text-muted">Ratings can be from 0 to 10 in steps of 0.5</small>
                    </div>
                    <div class="mb-3">
                        <label for="season_review_text" class="form-label">Your Review:</label>
                        <textarea class="form-control" id="season_review_text" name="review_text" rows="4"
                                  placeholder="Write your thoughts about this season...">{{ $userReview->review_text ?? '' }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">{{ $userReview ? 'Update Review' : 'Save Review' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // the series page's season picker links here with ?review=1 to open the form
    document.addEventListener('DOMContentLoaded', () => {
        const url = new URL(window.location.href);
        if (url.searchParams.get('review') === '1') {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('seasonReviewModal')).show();
            // drop the flag so going "back" here after saving doesn't reopen the form
            url.searchParams.delete('review');
            history.replaceState(null, '', url.pathname + url.search + url.hash);
        }
    });
</script>
@endauth

@endsection
