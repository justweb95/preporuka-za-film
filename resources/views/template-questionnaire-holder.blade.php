{{--
  Template Name: Questionnaire Template
--}}
@extends('layouts.app')

@section('content')
  {{-- This will be holder question --}}
  <section class="questionnaire-holder">
    {{-- v4 (C4): jedan H1 = naslov stranice (pitanja su H2). Vizuelno skriven da izgled kviza ostane isti. --}}
    <h1 class="pz-visually-hidden">Brza preporuka za film</h1>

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