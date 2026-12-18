@extends('layouts.app')

@section('title', ($series['name'] ?? 'Series') . ' - HarunFlix')

@section('content')

@php
    $firstAirYear = (!empty($series['first_air_date'])) ? substr($series['first_air_date'], 0, 4) : null;
@endphp

<!-- Series Header -->
<div class="card mb-4">
    <div class="card-body p-0">
        <div class="row g-0">
            <div class="col-md-4 col-lg-3 text-center p-3">
                <img src="https://image.tmdb.org/t/p/w500{{ $series['poster_path'] ?? '' }}"
                     alt="{{ $series['name'] }}"
                     class="img-fluid rounded shadow"
                     style="max-height: 450px;"
                     onerror="this.onerror=null;this.src='{{ asset('images/no-poster.jpg') }}'">
            </div>
            <div class="col-md-8 col-lg-9 p-4">
                <h1 class="h2 mb-2">{{ $series['name'] }}</h1>

                <div class="d-flex align-items-center flex-wrap mb-3">
                    <span class="badge bg-warning text-dark me-2 mb-1">
                        <i class="fas fa-star"></i>
                        @if(\App\Support\TmdbRating::hasVotes($series))
                            {{ number_format($series['vote_average'], 1) }}/10 TMDB
                        @else
                            New on TMDB
                        @endif
                    </span>

                    @if($overallCount > 0)
                    <span class="badge bg-primary me-2 mb-1">
                        <i class="fas fa-star"></i> {{ number_format($overallAverage, 1) }}/10 HarunFlix ({{ $overallCount }} reviews)
                    </span>
                    @endif

                    <span class="text-light me-3 mb-1">{{ $series['first_air_date'] ?? 'N/A' }}</span>

                    @if(isset($series['number_of_seasons']))
                    <span class="text-light mb-1">{{ $series['number_of_seasons'] }} season{{ $series['number_of_seasons'] == 1 ? '' : 's' }}</span>
                    @endif
                </div>

                <p class="mb-4">{{ $series['overview'] ?: 'No overview available.' }}</p>

                @if(isset($series['genres']) && !empty($series['genres']))
                <div class="mb-3">
                    @foreach($series['genres'] as $genre)
                    <span class="badge bg-secondary me-1 mb-1">{{ $genre['name'] }}</span>
                    @endforeach
                </div>
                @endif

                <!-- Overall review action -->
                <div class="d-flex gap-2 flex-wrap">
                    @auth
                        <button class="btn {{ $userReview ? 'btn-outline-primary' : 'btn-primary' }}" data-bs-toggle="modal" data-bs-target="#seriesReviewModal">
                            <i class="fas fa-star me-1"></i>{{ $userReview ? 'Edit Your Overall Review' : 'Write an Overall Review' }}
                        </button>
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
    <!-- Overall Reviews -->
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-comments me-2"></i>Overall Series Reviews</h5>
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
                    <p class="text-muted">No overall reviews yet. Be the first to review this series!</p>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Seasons List -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-layer-group me-2"></i>Seasons</h5>
            </div>
            <div class="list-group list-group-flush">
                @forelse($seasons as $season)
                    @php $sn = $season['season_number']; @endphp
                    <a href="{{ route('series.season', ['id' => $series['id'], 'season_number' => $sn]) }}"
                       class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                        @if(!empty($season['poster_path']))
                        <img src="https://image.tmdb.org/t/p/w92{{ $season['poster_path'] }}"
                             alt="{{ $season['name'] }}"
                             style="width: 45px; height: 68px; object-fit: cover; border-radius: 4px;"
                             onerror="this.onerror=null;this.src='{{ asset('images/no-poster.jpg') }}'">
                        @else
                        <div class="bg-secondary d-flex align-items-center justify-content-center flex-shrink-0" style="width:45px;height:68px;border-radius:4px;">
                            <i class="fas fa-tv text-muted"></i>
                        </div>
                        @endif
                        <div class="flex-grow-1" style="min-width:0;">
                            <div class="fw-bold">{{ $season['name'] }}</div>
                            <small class="text-muted">
                                {{ $season['episode_count'] ?? 0 }} episodes
                                @if(isset($seasonStats[$sn]))
                                    &bull; {{ $seasonStats[$sn]->cnt }} review{{ $seasonStats[$sn]->cnt == 1 ? '' : 's' }}
                                @endif
                            </small>
                        </div>
                        <i class="fas fa-chevron-right text-muted"></i>
                    </a>
                @empty
                    <div class="list-group-item text-muted text-center py-4">No season data available.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Overall Review Modal -->
@auth
<div class="modal fade" id="seriesReviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Overall review of {{ $series['name'] }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('series-review.store') }}" method="POST">
                @csrf
                <input type="hidden" name="tmdb_series_id" value="{{ $series['id'] }}">
                <input type="hidden" name="series_name" value="{{ $series['name'] }}">
                <input type="hidden" name="poster_path" value="{{ $series['poster_path'] ?? '' }}">
                <input type="hidden" name="first_air_year" value="{{ $firstAirYear }}">
                <input type="hidden" name="season_number" value="0">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="series_rating" class="form-label">Your Rating (0-10):</label>
                        <div class="rating-input-container">
                            <input type="number" class="form-control rating-input" id="series_rating" name="rating"
                                   min="0" max="10" step="0.5" value="{{ $userReview->rating ?? 8.0 }}" required>
                            <span class="rating-suffix">/10</span>
                        </div>
                        <small class="text-muted">Ratings can be from 0 to 10 in steps of 0.5</small>
                    </div>
                    <div class="mb-3">
                        <label for="series_review_text" class="form-label">Your Review:</label>
                        <textarea class="form-control" id="series_review_text" name="review_text" rows="4"
                                  placeholder="Write your thoughts about the series...">{{ $userReview->review_text ?? '' }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Review</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endauth

@endsection
