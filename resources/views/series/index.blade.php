@extends('layouts.app')

@section('title', 'TV Series - HarunFlix')

@section('content')

<!-- Header + Search -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h2 class="mb-0"><i class="fas fa-tv me-2"></i>TV Series</h2>
    <form action="{{ route('series.search') }}" method="GET" style="max-width: 320px; width: 100%;">
        <div class="input-group">
            <input type="text" class="form-control" name="query" placeholder="Search series..." autocomplete="off" required>
            <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
        </div>
    </form>
</div>

<!-- Trending This Week -->
@if(count($trending) > 0)
<div class="content-row">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4"><i class="fas fa-chart-line me-2 text-success"></i>Trending This Week</h2>
    </div>
    <div class="position-relative">
        <button class="card-slider-control-prev" aria-label="Previous"><i class="fas fa-chevron-left"></i></button>
        <div class="card-slider">
            @foreach($trending as $item)
            <div class="movie-card-container">
                <a href="{{ route('series.show', $item['id']) }}" class="text-decoration-none">
                    <div class="movie-card">
                        <img src="https://image.tmdb.org/t/p/w500{{ $item['poster_path'] }}"
                             alt="{{ $item['name'] ?? 'Series' }}"
                             onerror="this.onerror=null;this.src='{{ asset('images/no-poster.jpg') }}'">
                        <div class="movie-rating">{{ number_format($item['vote_average'] ?? 0, 1) }}</div>
                        <div class="card-body">
                            <div class="movie-title">{{ $item['name'] ?? 'Untitled' }}</div>
                            <div class="movie-year">{{ isset($item['first_air_date']) && $item['first_air_date'] ? date('Y', strtotime($item['first_air_date'])) : 'N/A' }}</div>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
        <button class="card-slider-control-next" aria-label="Next"><i class="fas fa-chevron-right"></i></button>
    </div>
</div>
@endif

<!-- Popular -->
@if(count($popular) > 0)
<div class="content-row">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4"><i class="fas fa-fire me-2 text-danger"></i>Popular Series</h2>
    </div>
    <div class="position-relative">
        <button class="card-slider-control-prev" aria-label="Previous"><i class="fas fa-chevron-left"></i></button>
        <div class="card-slider">
            @foreach($popular as $item)
            <div class="movie-card-container">
                <a href="{{ route('series.show', $item['id']) }}" class="text-decoration-none">
                    <div class="movie-card">
                        <img src="https://image.tmdb.org/t/p/w500{{ $item['poster_path'] }}"
                             alt="{{ $item['name'] ?? 'Series' }}"
                             onerror="this.onerror=null;this.src='{{ asset('images/no-poster.jpg') }}'">
                        <div class="movie-rating">{{ number_format($item['vote_average'] ?? 0, 1) }}</div>
                        <div class="card-body">
                            <div class="movie-title">{{ $item['name'] ?? 'Untitled' }}</div>
                            <div class="movie-year">{{ isset($item['first_air_date']) && $item['first_air_date'] ? date('Y', strtotime($item['first_air_date'])) : 'N/A' }}</div>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
        <button class="card-slider-control-next" aria-label="Next"><i class="fas fa-chevron-right"></i></button>
    </div>
</div>
@endif

<!-- Top Rated on HarunFlix (series) -->
@if($topRatedOnHarunflix->count() > 0)
<div class="content-row">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4"><i class="fas fa-star me-2 text-warning"></i>Top Rated on HarunFlix</h2>
    </div>
    <div class="position-relative">
        <button class="card-slider-control-prev" aria-label="Previous"><i class="fas fa-chevron-left"></i></button>
        <div class="card-slider">
            @foreach($topRatedOnHarunflix as $item)
            <div class="movie-card-container">
                <a href="{{ route('series.show', $item->tmdb_series_id) }}" class="text-decoration-none">
                    <div class="movie-card">
                        @if($item->poster_path)
                        <img src="https://image.tmdb.org/t/p/w500{{ $item->poster_path }}"
                             alt="{{ $item->series_name }}"
                             onerror="this.onerror=null;this.src='{{ asset('images/no-poster.jpg') }}'">
                        @else
                        <div class="bg-secondary d-flex align-items-center justify-content-center" style="height: 270px;">
                            <i class="fas fa-tv fa-3x text-muted"></i>
                        </div>
                        @endif
                        <div class="movie-rating">{{ number_format($item->avg_rating, 1) }}</div>
                        <div class="card-body">
                            <div class="movie-title">{{ $item->series_name }}</div>
                            <div class="movie-year">{{ $item->review_count }} reviews</div>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
        <button class="card-slider-control-next" aria-label="Next"><i class="fas fa-chevron-right"></i></button>
    </div>
</div>
@endif

<!-- Top Rated (TMDB) -->
@if(count($topRated) > 0)
<div class="content-row">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4"><i class="fas fa-trophy me-2"></i>Top Rated Series</h2>
    </div>
    <div class="position-relative">
        <button class="card-slider-control-prev" aria-label="Previous"><i class="fas fa-chevron-left"></i></button>
        <div class="card-slider">
            @foreach($topRated as $item)
            <div class="movie-card-container">
                <a href="{{ route('series.show', $item['id']) }}" class="text-decoration-none">
                    <div class="movie-card">
                        <img src="https://image.tmdb.org/t/p/w500{{ $item['poster_path'] }}"
                             alt="{{ $item['name'] ?? 'Series' }}"
                             onerror="this.onerror=null;this.src='{{ asset('images/no-poster.jpg') }}'">
                        <div class="movie-rating">{{ number_format($item['vote_average'] ?? 0, 1) }}</div>
                        <div class="card-body">
                            <div class="movie-title">{{ $item['name'] ?? 'Untitled' }}</div>
                            <div class="movie-year">{{ isset($item['first_air_date']) && $item['first_air_date'] ? date('Y', strtotime($item['first_air_date'])) : 'N/A' }}</div>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
        <button class="card-slider-control-next" aria-label="Next"><i class="fas fa-chevron-right"></i></button>
    </div>
</div>
@endif

<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.card-slider-control-prev').forEach(button => {
            button.addEventListener('click', () => {
                button.closest('.position-relative').querySelector('.card-slider')
                    .scrollBy({ left: -600, behavior: 'smooth' });
            });
        });
        document.querySelectorAll('.card-slider-control-next').forEach(button => {
            button.addEventListener('click', () => {
                button.closest('.position-relative').querySelector('.card-slider')
                    .scrollBy({ left: 600, behavior: 'smooth' });
            });
        });
    });
</script>

@endsection
