@extends('layouts.app')

@section('title', 'Search: ' . e($query) . ' - HarunFlix')

@section('content')
@php
    // open the Series tab first when only series matched
    $showSeriesFirst = $movieTotal == 0 && $seriesTotal > 0;
@endphp
<div class="content-row">
    <h2 class="h3 mb-4">
        <i class="fas fa-search me-2"></i>Search Results for "{{ $query }}"
    </h2>

    @if($movieTotal + $seriesTotal > 0)
        <ul class="nav nav-tabs mb-4" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $showSeriesFirst ? '' : 'active' }}" data-bs-toggle="tab" data-bs-target="#movies-results" type="button" role="tab">
                    <i class="fas fa-film me-1"></i>Movies ({{ $movieTotal }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $showSeriesFirst ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#series-results" type="button" role="tab">
                    <i class="fas fa-tv me-1"></i>Series ({{ $seriesTotal }})
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- Movies -->
            <div class="tab-pane fade {{ $showSeriesFirst ? '' : 'show active' }}" id="movies-results" role="tabpanel">
                @if(count($movies) > 0)
                <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3 mb-4">
                    @foreach($movies as $movie)
                        <div class="col">
                            <a href="{{ route('movie.show', $movie['id']) }}" class="text-decoration-none">
                                <div class="movie-card">
                                    <img src="https://image.tmdb.org/t/p/w500{{ $movie['poster_path'] ?? '' }}"
                                         alt="{{ $movie['title'] }}"
                                         onerror="this.onerror=null;this.src='{{ asset('images/no-poster.jpg') }}'">
                                    <div class="movie-rating">@tmdbRating($movie)</div>
                                    <div class="card-body">
                                        <div class="movie-title">{{ $movie['title'] }}</div>
                                        <div class="movie-year">{{ !empty($movie['release_date']) ? substr($movie['release_date'], 0, 4) : 'N/A' }}</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
                @else
                <p class="text-muted text-center py-4">No movies match "{{ $query }}".</p>
                @endif
            </div>

            <!-- Series -->
            <div class="tab-pane fade {{ $showSeriesFirst ? 'show active' : '' }}" id="series-results" role="tabpanel">
                @if(count($series) > 0)
                <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3 mb-4">
                    @foreach($series as $show)
                        <div class="col">
                            <a href="{{ route('series.show', $show['id']) }}" class="text-decoration-none">
                                <div class="movie-card">
                                    <img src="https://image.tmdb.org/t/p/w500{{ $show['poster_path'] ?? '' }}"
                                         alt="{{ $show['name'] ?? 'Series' }}"
                                         onerror="this.onerror=null;this.src='{{ asset('images/no-poster.jpg') }}'">
                                    <div class="movie-rating">@tmdbRating($show)</div>
                                    <div class="card-body">
                                        <div class="movie-title">{{ $show['name'] ?? 'Untitled' }}</div>
                                        <div class="movie-year">{{ !empty($show['first_air_date']) ? substr($show['first_air_date'], 0, 4) : 'N/A' }}</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
                @else
                <p class="text-muted text-center py-4">No series match "{{ $query }}".</p>
                @endif
            </div>
        </div>
    @else
        <div class="card mb-4">
            <div class="card-body text-center py-5">
                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                <h4>No Results Found</h4>
                <p class="text-muted">We couldn't find any movies or series matching "{{ $query }}"</p>
                <a href="{{ route('home') }}" class="btn btn-primary mt-2">Back to Home</a>
            </div>
        </div>
    @endif
</div>
@endsection
