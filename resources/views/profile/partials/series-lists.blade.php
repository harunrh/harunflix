{{-- series watchlist and watched seasons, shared by /profile and /users/{username} --}}
            <h6 class="text-muted mb-3"><i class="fas fa-bookmark me-1"></i>Series Watchlist ({{ $seriesWatchlist->count() }})</h6>
            @if($seriesWatchlist->count() > 0)
                <div class="row g-3 mb-4">
                    @foreach($seriesWatchlist as $item)
                    <div class="col-4 col-md-3 col-lg-2">
                        <a href="{{ route('series.show', $item->tmdb_series_id) }}" class="text-decoration-none">
                            <img src="https://image.tmdb.org/t/p/w342{{ $item->poster_path }}"
                                 alt="{{ $item->series_name }}"
                                 class="img-fluid rounded mb-1"
                                 onerror="this.onerror=null;this.src='{{ asset('images/no-poster.jpg') }}'">
                            <div class="small text-light text-truncate">{{ $item->series_name }}</div>
                        </a>
                    </div>
                    @endforeach
                </div>
            @else
                <p class="text-muted small mb-4">{{ $own ? 'No series on your watchlist yet.' : 'No series on their watchlist yet.' }}</p>
            @endif

            <h6 class="text-muted mb-3"><i class="fas fa-check me-1"></i>Watched Seasons ({{ $watchedSeasons->flatten()->count() }})</h6>
            @if($watchedSeasons->count() > 0)
                <div class="list-group mb-4">
                    @foreach($watchedSeasons as $seriesId => $seasons)
                    <div class="list-group-item d-flex align-items-center gap-3">
                        <img src="https://image.tmdb.org/t/p/w92{{ $seasons->first()->poster_path }}"
                             alt="{{ $seasons->first()->series_name }}"
                             class="rounded flex-shrink-0" style="width: 40px; height: 60px; object-fit: cover;"
                             onerror="this.onerror=null;this.src='{{ asset('images/no-poster.jpg') }}'">
                        <div style="min-width:0;">
                            <a href="{{ route('series.show', $seriesId) }}" class="fw-bold text-decoration-none">{{ $seasons->first()->series_name }}</a>
                            <div class="mt-1">
                                @foreach($seasons as $season)
                                <a href="{{ route('series.season', ['id' => $seriesId, 'season_number' => $season->season_number]) }}"
                                   class="badge bg-success text-decoration-none me-1 mb-1">{{ $season->season_name ?: 'Season ' . $season->season_number }}</a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <p class="text-muted small mb-4">No seasons marked as watched yet.</p>
            @endif

