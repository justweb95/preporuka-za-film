@extends('layouts.app')

@section('content')

  {{-- @include('partials.page-header') --}}
  @php
    $category = get_queried_object();
    $isBlog = $category instanceof WP_Term && $category->parent === 0;
  @endphp

  @if (is_author())
    @include('pages.author.author-archive')
  @elseif ($isBlog)
    @include('pages.category.category-hero')
    @include('pages.category.category-list')
    @include('pages.category.category-clusters')
    {{-- v4.3: blok "Filmske igre" (v4.2 B4) uklonjen - na kategoriji je jedini poziv traka u hero delu --}}
  @else
    @include('pages.blog.blog-hero')
    @include('pages.blog.blog-list')
  @endif


  {{-- @if (! have_posts())
    <x-alert type="warning">
      {!! __('Sorry, no results were found.', 'sage') !!}
    </x-alert>

    {!! get_search_form(false) !!}
  @endif --}}

  {{-- @while(have_posts()) @php(the_post())
    @includeFirst(['partials.content-' . get_post_type(), 'partials.content'])
  @endwhile --}}

  {{-- {!! get_the_posts_navigation() !!} --}}
@endsection
{{-- 
@section('sidebar')
  @include('sections.sidebar')
@endsection --}}
