{{--
  v4 (C2): "Naše liste i recenzije" na kategoriji žanra (pillar stranica klastera). Do 8 postova koji su
  u ovoj kategoriji ili pominju njene filmove (pzfilm_category_cluster_posts). Samo prva strana; ako
  nema postova, blok se ne prikazuje. Renderuje se na serveru, obični linkovi (bez CLS-a: slike imaju
  dimenzije, blok je ispod liste filmova).
--}}
@php
  $pz_term = get_queried_object();
  $pz_paged = max(1, (int) get_query_var('paged'));
  $pz_cluster = ($pz_term instanceof WP_Term && $pz_paged === 1 && function_exists('pzfilm_category_cluster_posts'))
    ? pzfilm_category_cluster_posts($pz_term->term_id, 8)
    : [];
@endphp

@if(!empty($pz_cluster))
  <section class="sm-lists-section pz-cat-cluster" aria-labelledby="pz-cat-cluster-title">
    <div class="container sm-lists-holder">
      <h2 id="pz-cat-cluster-title">Naše liste i recenzije: {{ mb_strtolower($pz_term->name) }} filmovi</h2>
      <ul class="sm-lists-grid">
        @foreach($pz_cluster as $pid)
          @php $pc = get_the_category($pid); $pc_name = $pc ? $pc[0]->name : 'Blog'; @endphp
          <li>
            <a class="sm-lists-card" href="{{ get_permalink($pid) }}">
              @if(has_post_thumbnail($pid))
                {!! get_the_post_thumbnail($pid, 'medium', ['loading' => 'lazy', 'decoding' => 'async', 'alt' => '']) !!}
              @endif
              <span class="sm-lists-meta">{{ $pc_name }}</span>
              <span class="sm-lists-title">{{ get_the_title($pid) }}</span>
            </a>
          </li>
        @endforeach
      </ul>
    </div>
  </section>
@endif
