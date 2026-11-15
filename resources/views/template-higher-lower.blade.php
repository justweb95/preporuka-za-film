{{--
  Template Name: Vise Manje Igra Template
--}}

@extends('layouts.app')

@section('content')
  @include('pages.higher-lower.higher-lower-home')
  @include('pages.higher-lower.higher-lower-game')
  @include('pages.higher-lower.higher-lower-score-popup')
  @include('pages.games.game-about', ['game' => 'vise-manje'])
  <template id="pz-game-links-tpl">@include('partials.game-links', ['exclude' => 'vise-manje'])</template>
@endsection
