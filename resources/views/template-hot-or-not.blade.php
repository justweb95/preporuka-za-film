{{--
  Template Name: Hot Or Not Template
--}}

@extends('layouts.app')

@section('content')
  {{-- Hot or Not Home --}}
  @include('pages.hot-or-not.hot-or-not-home')
  {{-- Add Custom Movie --}}
  @include('pages.hot-or-not.hot-or-not-add-custom')
  {{-- Hot or Not Game --}}
  @include('pages.hot-or-not.hot-or-not-game')
  {{-- Hot Or Not Pop UP --}}
  @include('pages.hot-or-not.hot-or-not-pop-up')
  {{-- Result Game --}}
  @include('partials.game-result-component', ['game_slug' => 'ili'])
  {{-- v4.9 (1, 5): okvir "Kako se igra" (samo početni ekran) i korak sa žanrom --}}
  @include('pages.games.game-about', ['game' => 'ili'])
  @include('partials.genre-step')
@endsection
