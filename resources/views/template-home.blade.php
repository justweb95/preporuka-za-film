{{--
  Template Name: Home Page Template
--}}

@extends('layouts.app')

@section('content')
  @include('pages.home.home-hero')
  {{-- v4.14.1: plaćena kampanja (TV red) na mestu 2, ispod hero dela; ništa se ne ispisuje van perioda kampanje --}}
  @include('pages.home.home-tv-kampanja')
  {{-- v4.13: Filmske premijere (sekcija se ne ispisuje kad nema filmova) --}}
  @include('pages.home.home-premijere')
  @include('pages.home.home-sub-hero-categories')
  @include('pages.home.home-why-us')
  @include('pages.home.home-pros')
  @include('pages.home.home-system')
@endsection
