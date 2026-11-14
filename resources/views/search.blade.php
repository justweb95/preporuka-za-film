@extends('layouts.app')

@section('content')

  @include('components.search-header')

  @if (! have_posts())
    @include('components.search-nothing-found')
    {{-- v4.3 (2a, pretraga_prazno) --}}
    <div class="container pz-brza-wrap">@include('components.brza-strip', ['izvor' => 'pretraga_prazno'])</div>
  @endif

  @include('components.search-list')
@endsection
