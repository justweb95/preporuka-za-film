{{--
  Template Name: Wheel of Fortune Template
--}}

@extends('layouts.app')

@section('content')
  {{-- Wheel of Fortune Home --}}
  @include('pages.wheel-of-fortune.wheel-of-fortune-home')

  {{-- Add Custom Movie Pop Up --}}
  @include('pages.wheel-of-fortune.wheel-of-fortune-pop-up')
  
  {{-- Game Result --}}
  @include('partials.game-result-component', ['game_slug' => 'tocak-srece'])
  {{-- v4.9 (1, 5): okvir "Kako se igra" (dok se točak ne zavrti) i korak sa žanrom --}}
  @include('pages.games.game-about', ['game' => 'tocak-srece'])
  @include('partials.genre-step')
@endsection
