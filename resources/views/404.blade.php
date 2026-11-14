@extends('layouts.app')

@section('content')
  <section class="page-not-found">
    <div class="page-not-found-holder container">
      <h1 class="pz-visually-hidden">Stranica nije pronađena (404)</h1>
      <img src="@asset('images/partials/404-not-found.webp')" alt="404 page not found">
      <p>Molimo vas, vratite se nazad ili isprobajte naš AI sistem za preporuku filmova!</p>
      <span class="btn-holder">
        <a class="pocetna" href="{{ home_url() }}/">Početna</a>
      </span>
    </div>
    {{-- v4.3 (2a, 404): Brza preporuka ispod poruke (zamenjuje dugme "Anketa" - jedan poziv po mestu) --}}
    <div class="container pz-brza-wrap">@include('components.brza-strip', ['izvor' => '404'])</div>
  </section>
@endsection
