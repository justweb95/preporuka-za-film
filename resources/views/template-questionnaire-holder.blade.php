{{--
  Template Name: Questionnaire Template
--}}
@extends('layouts.app')

@section('content')
  {{-- This will be holder question --}}
  <section class="questionnaire-holder">
    {{-- v4 (C4): jedan H1 = naslov stranice (pitanja su H2). Vizuelno skriven da izgled kviza ostane isti. --}}
    <h1 class="pz-visually-hidden">Brza preporuka za film</h1>
    {{-- v4.3: dozvoljene vrednosti parametara (p1 se proverava u JS-u prema 1. pitanju). slicno važi samo za film sa sajta. --}}
    @php $pz_sl = isset($_GET['slicno']) ? pzfilm_anketa_slicno($_GET['slicno']) : null; @endphp
    <div id="pz-anketa-ctx" hidden
      data-genre-map="{{ wp_json_encode(pzfilm_anketa_genre_map()) }}"
      data-izvori="{{ wp_json_encode(PZFILM_CTA_PLACEMENTS) }}"
      data-slicno="{{ $pz_sl ? $pz_sl['title'] . ($pz_sl['year'] ? ' (' . $pz_sl['year'] . ')' : '') : '' }}"></div>

    {{-- Mobilni slot iznad pitanja. Van .questionnaire-holder-container jer je
         to flex red — unutra bi kao flex stavka pravio horizontalni scroll. --}}
    <div class="ad-mobile-slot container">
      @include('placements.mobile-inline')
    </div>

    <div class="questionnaire-holder-container container">
      @include('placements/vertical-600-300', ['ad_slot' => 'anketa-sidebar'])
  
      <div class="questionnaire-holder-content">
        {{-- Progress Bar --}}
        @include('pages/questions/progress-component')
        
        {{-- Questions --}}
        @include('pages/questions/first-question')
        @include('pages/questions/second-question')
        @include('pages/questions/third-question')
        @include('pages/questions/fourth-question')
        @include('pages/questions/fifth-question')
        @include('pages/questions/six-question')
        @include('pages/questions/loader')
        @include('pages/questions/results')
  
        {{-- Trailer pop up component --}}      
        @include('pages/questions/video-popup', ['video_url' => ''])
      </div>
  
      @include('placements/vertical-600-300', ['ad_slot' => 'anketa-sidebar'])
    </div>
    {{-- Banner --}}
    {{-- @include('pages.single-blog.single-blog-banner')     --}}
  </section>
  @include('pages.games.game-about', ['game' => 'anketa'])
@endsection