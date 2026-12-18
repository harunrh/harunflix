@extends('layouts.app')

@section('title', ($series['name'] ?? 'Series') . ' - HarunFlix')

@section('content')

@php
    $firstAirYear = (!empty($series['first_air_date'])) ? substr($series['first_air_date'], 0, 4) : null;
@endphp

<!-- Series Header -->
<div class="card mb-4 series-header">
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

                    @if($seriesScore !== null)
                    <span class="badge bg-primary me-2 mb-1" title="Average of the HarunFlix season ratings">
                        <i class="fas fa-star"></i> {{ number_format($seriesScore, 1) }}/10 HarunFlix ({{ $reviewCount }} season review{{ $reviewCount == 1 ? '' : 's' }})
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

                <!-- Reviews are per season: pick one to open its review form -->
                <div class="d-flex gap-2 flex-wrap">
                    @auth
                        @if(count($seasons) > 0)
                        <div class="dropdown">
                            <button class="btn btn-primary dropdown-toggle" type="button" id="seasonPickerBtn" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-star me-1"></i>Review a Season
                            </button>
                            <ul class="dropdown-menu hf-menu season-picker" id="seasonPicker">
                                @foreach($seasons as $season)
                                <li>
                                    <a class="dropdown-item d-flex justify-content-between gap-3"
                                       href="{{ route('series.season', ['id' => $series['id'], 'season_number' => $season['season_number']]) }}?review=1">
                                        <span>{{ $season['name'] }}</span>
                                        @if(in_array($season['season_number'], $userSeasons))
                                        <span class="badge bg-success">Reviewed</span>
                                        @endif
                                    </a>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif

                        <form action="{{ $inWatchlist ? route('series.watchlist.remove', $series['id']) : route('series.watchlist.add', $series['id']) }}" method="POST">
                            @csrf
                            @if($inWatchlist)
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-success"><i class="fas fa-check me-1"></i>In Watchlist</button>
                            @else
                                <input type="hidden" name="series_name" value="{{ $series['name'] }}">
                                <input type="hidden" name="poster_path" value="{{ $series['poster_path'] ?? '' }}">
                                <button type="submit" class="btn btn-outline-primary"><i class="fas fa-bookmark me-1"></i>Add to Watchlist</button>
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
    <!-- Latest Season Reviews -->
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-comments me-2"></i>Latest Season Reviews</h5>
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
                                        <a href="{{ $review->url }}" class="badge bg-secondary ms-2 text-decoration-none">{{ $review->season_label }}</a>
                                        <span class="badge bg-primary ms-1">{{ number_format($review->rating, 1) }}/10</span>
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
                    <p class="text-muted">No season reviews yet. Pick a season to be the first to review it!</p>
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
                    <div class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                    <a href="{{ route('series.season', ['id' => $series['id'], 'season_number' => $sn]) }}"
                       class="d-flex align-items-center gap-3 flex-grow-1 text-reset text-decoration-none" style="min-width:0;">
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
                        @if(isset($seasonStats[$sn]))
                        <span class="badge bg-primary flex-shrink-0" title="HarunFlix average for this season">
                            <i class="fas fa-star"></i> {{ number_format($seasonStats[$sn]->avg_rating, 1) }}
                        </span>
                        @endif
                    </a>
                    @auth
                    @php $watched = in_array($sn, $watchedSeasons); @endphp
                    <form action="{{ $watched
                            ? route('series.season.unwatched', ['id' => $series['id'], 'season_number' => $sn])
                            : route('series.season.watched', ['id' => $series['id'], 'season_number' => $sn]) }}"
                          method="POST" class="flex-shrink-0">
                        @csrf
                        @if($watched)
                            @method('DELETE')
                        @else
                            <input type="hidden" name="series_name" value="{{ $series['name'] }}">
                            <input type="hidden" name="poster_path" value="{{ $season['poster_path'] ?? $series['poster_path'] ?? '' }}">
                            <input type="hidden" name="season_name" value="{{ $season['name'] }}">
                        @endif
                        <button type="submit" class="btn btn-sm {{ $watched ? 'btn-success' : 'btn-outline-secondary' }}"
                                title="{{ $watched ? 'Watched - click to unmark' : 'Mark as watched' }}">
                            <i class="fas {{ $watched ? 'fa-check' : 'fa-eye' }}"></i>
                        </button>
                    </form>
                    @endauth
                    </div>
                @empty
                    <div class="list-group-item text-muted text-center py-4">No season data available.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@auth
<script>
    // Keep the "Review a Season" menu fully on screen at any window size. Each time it
    // opens, it gets as tall as the space allows: below the button if the whole list
    // fits there, otherwise on whichever side has more room (Popper then flips it up
    // if that's the side), scrolling inside if the list is still longer.
    document.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('seasonPickerBtn');
        const menu = document.getElementById('seasonPicker');
        if (!btn || !menu) return;

        const gap = 8;
        // the fixed navbar at the top and, on phones, the fixed bottom nav bar
        const topEdge = () => {
            const nav = document.querySelector('.navbar');
            return nav && getComputedStyle(nav).position === 'fixed' ? nav.getBoundingClientRect().bottom : 0;
        };
        const bottomEdge = () => {
            const bar = document.querySelector('.mobile-bottom-nav');
            return bar && getComputedStyle(bar).display !== 'none' ? bar.getBoundingClientRect().top : window.innerHeight;
        };
        const padding = () => ({ top: topEdge() + gap, bottom: window.innerHeight - bottomEdge() + gap });

        const dropdown = bootstrap.Dropdown.getOrCreateInstance(btn, {
            popperConfig: (config) => ({
                ...config,
                modifiers: [
                    ...config.modifiers,
                    { name: 'flip', options: { padding: padding(), fallbackPlacements: ['top-start', 'bottom-start'] } },
                    { name: 'preventOverflow', options: { padding: padding() } },
                ],
            }),
        });

        const fit = () => {
            if (!menu.classList.contains('show')) return;
            const r = btn.getBoundingClientRect();
            const below = bottomEdge() - r.bottom - gap * 2;
            const above = r.top - topEdge() - gap * 2;

            menu.style.maxHeight = '';
            // full list height including the menu's border, capped so long lists scroll
            const natural = Math.min(menu.scrollHeight + menu.offsetHeight - menu.clientHeight, 360);
            const room = natural <= below ? below : Math.max(below, above);
            menu.style.maxHeight = Math.max(120, Math.min(natural, room)) + 'px';
            dropdown.update();
        };

        // refit when it opens, and if the page scrolls or the window resizes while open
        btn.addEventListener('shown.bs.dropdown', fit);
        window.addEventListener('scroll', fit, { passive: true });
        window.addEventListener('resize', fit);
    });
</script>
@endauth

@endsection
