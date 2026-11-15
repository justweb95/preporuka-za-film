{{--
  Template Name: Pogodi Film Igra Template
--}}

@extends('layouts.app')

@section('content')
  @include('pages.pogodi-film.pogodi-film-home')
  @include('pages.pogodi-film.pogodi-film-game')
  @include('pages.pogodi-film.pogodi-film-score-popup')
  @include('pages.games.game-about', ['game' => 'pogodi-film'])
  <template id="pz-game-links-tpl">@include('partials.game-links', ['exclude' => 'pogodi-film'])</template>
@endsection
