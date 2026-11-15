{{--
  Template Name: Filmski Kviz Template
--}}

@extends('layouts.app')

@section('content')
  @include('pages.movie-quiz.movie-quiz-home')
  @include('pages.movie-quiz.movie-quiz-game')
  @include('pages.movie-quiz.movie-quiz-score-popup')
  @include('pages.games.game-about', ['game' => 'filmski-kviz'])
  <template id="pz-game-links-tpl">@include('partials.game-links', ['exclude' => 'filmski-kviz'])</template>
@endsection
