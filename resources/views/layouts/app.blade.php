<!doctype html>
<html {!! get_language_attributes() !!}>
	<head>
		<!-- Google tag (gtag.js) - LOADED IMMEDIATELY -->
		<script async src="https://www.googletagmanager.com/gtag/js?id=G-LVKSE9X06E"></script>
		<script>
			window.dataLayer = window.dataLayer || [];
			function gtag(){dataLayer.push(arguments);}
			gtag('js', new Date());
			gtag('config', 'G-LVKSE9X06E');
		</script>
 
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		
		<?php
			// Default vrednosti
			$default_description = 'Trazite film za veceras? Odgovorite na 6 brzih pitanja i dobijte preporuku za 1 minut.';
			$meta_description = $default_description;
			$meta_title = get_bloginfo('name') . ' - Preporuke Za Filmove';  // ✅ FIX: Default title
			$og_title = $meta_title;
			$article_published_time = '';
			$article_author = '';
 
			if (is_singular()) {
				$meta_url = get_permalink(get_the_ID());
			} else {
				$meta_url = home_url($_SERVER['REQUEST_URI'] ?? '/');
			}
 
			if (function_exists('wp_get_canonical_url')) {
				$canonical = wp_get_canonical_url();
				if (!empty($canonical)) {
					$meta_url = $canonical;
				}
			}
 
			$og_type = 'website';
			$og_image = '';
			$twitter_card = 'summary_large_image';
			$preload_image = '';

			// ✅ FIX: Homepage meta tagovi
			if (is_front_page() || is_home()) {
				$meta_title = 'Najbolje Preporuke za Filmove 2026 - Top Liste i Recenzije';
				$meta_description = 'Otkrijte najbolje filmove za gledanje! Top liste akcionih, trilera, drama i komedija. Recenzije, ocene i personalizovane preporuke za svaki ukus.';
				$og_title = $meta_title;
			}

			if (is_category()) {
				$category = get_queried_object();
				if ($category instanceof WP_Term) {
					$cat_name = $category->name;
					$cat_slug = $category->slug;

					// ✅ FIX: Ukloni emojije iz descriptions
					$category_seo = [
						'akcioni' => [
							'title' => 'Najbolji Akcioni Filmovi Svih Vremena - Top 100+ Naslova [2026]',
							'description' => 'Kompletna lista najboljih akcionih filmova ikada snimljenih! Od klasika do najnovijih hitova - eksplozije, borbe, jurnjave i čista adrenalinska akcija.',
						],
						'avanturisticki' => [
							'title' => 'Najbolji Avanturistički Filmovi - Top Lista Pustolovina [2026]',
							'description' => 'Epske pustolovine, blago, dzungla i ekspedicije! Kompletna lista najboljih avanturistickih filmova svih vremena. Od Indiana Jones-a do novih naslova.',
						],
						'triler' => [
							'title' => 'Najbolji Triler Filmovi - Napetost i Misterija [2026]',
							'description' => 'Najpetljaviji trileri koji ce vas drzati budnima! Misterije, napetost i neocekivani obrti. Sve najbolje sto triler zanr nudi.',
						],
						'naucna-fantastika' => [
							'title' => 'Najbolji Naucna Fantastika Filmovi - Top SF Lista [2026]',
							'description' => 'Od svemirskih opera do distopija - najbolji SF filmovi svih vremena! Blade Runner, Matrix, Interstellar i jos stotina naslova.',
						],
						'horor' => [
							'title' => 'Najbolji Horor Filmovi - Najstrasniji Naslovi Svih Vremena',
							'description' => 'Klasicni i moderni horor koji ce vas naterati da ne spavate! Psiholoski horor, slaseri i nadnaravno - sve najstrasnije sto kino nudi.',
						],
						'drama' => [
							'title' => 'Najbolji Dramski Filmovi - Emocionalne Price Koje Ostavljaju Trag',
							'description' => 'Najjaci dramski filmovi svih vremena. Price koje diraju dusu, sjajne glume i nezaboravne emocije.',
						],
						'komedija' => [
							'title' => 'Najbolje Komedije - Filmovi Koji ce Vas Nasmejati Do Suza',
							'description' => 'Od kultnih klasika do novih hitova - najsmesniji filmovi svih vremena! Garantovano dobro raspolozenje i smeh.',
						],
						'ratni' => [
							'title' => 'Najbolji Ratni Filmovi - Epske Price Sa Bojista',
							'description' => 'Najrealisticniji i najdirljiviji ratni filmovi. Istinite price i epske bitke koje se pamte.',
						],
						'vestern' => [
							'title' => 'Najbolji Vestern Filmovi - Legende Divljeg Zapada [2026]',
							'description' => 'Klasicni i moderni vestern filmovi! Od Sergio Leone-a do savremenih ostvarenja - sve najbolje iz zanra vesterna.',
						],
						'crtani' => [
							'title' => 'Najbolji Crtani Filmovi - Porodicni Hitovi i Klasici [2026]',
							'description' => 'Carobni svetovi animacije! Od Disneya do Pixara - fantasticni crtani filmovi za sve uzraste.',
						],
						'dokumentarni' => [
							'title' => 'Najbolji Dokumentarni Filmovi - Istinite Price Svih Vremena [2026]',
							'description' => 'Fascinantni dokumentarni filmovi koji donose istinu i spoznaju. Svemirske eksploracije, istorija i cuda prirode.',
						],
						'fantastika' => [
							'title' => 'Najbolji Fantasticni Filmovi - Magija i Cuda na Ekranu [2026]',
							'description' => 'Filmovi puna fantazije, magije i cudesa! Od klasicnih bajki do modernih fantasticnih ostvarenja.',
						],
						'istorijski' => [
							'title' => 'Najbolji Istorijski Filmovi - Velike Price Iz Proslosti [2026]',
							'description' => 'Epske istorijske drame! Filmovi koji prenose velike dogadjaje i vazne momente iz svetske istorije.',
						],
						'krimi' => [
							'title' => 'Najbolji Krimi Filmovi - Misteriozne Istrage i Zlocini [2026]',
							'description' => 'Uzbudljivi krimi filmovi! Detektivske istrage, slucajevi i napete situacije koje drze paznju.',
						],
						'ljubavni' => [
							'title' => 'Najbolji Ljubavni Filmovi - Romanticne Price Svih Vremena [2026]',
							'description' => 'Romanticni filmovi koji toplo greju srce! Lepe ljubavne price, strast i emocije do suza.',
						],
						'misterija' => [
							'title' => 'Najbolji Misteriozni Filmovi - Zagonetke i Tajne [2026]',
							'description' => 'Filmovi puni zagonetki i tajni! Zastrasujuci mystery filmovi sa neocekivanim zavrsecima.',
						],
						'muzicki' => [
							'title' => 'Najbolji Muzicki Filmovi - Zvuk i Ritam [2026]',
							'description' => 'Filmovi ispunjeni muzikom i ritmom! Biografije zvezdica i ostvarenja koja slave moc muzike.',
						],
						'nepoznato' => [
							'title' => 'Filmovi Nepoznatog Zanra - Raznolike Preporuke [2026]',
							'description' => 'Raznovrsni filmovi razlicitih zanrova. Otkrijte nesto novo i neocekivano!',
						],
						'porodicni' => [
							'title' => 'Najbolji Porodicni Filmovi - Zabava Za Celu Porodicu [2026]',
							'description' => 'Porodicni filmovi za sve uzraste! Zabavni i poucan sadrzaj koji cela porodica moze gledati zajedno.',
						],
					];

					if (isset($category_seo[$cat_slug])) {
						$meta_title = $category_seo[$cat_slug]['title'];
						$meta_description = $category_seo[$cat_slug]['description'];
					} else {
						$meta_title = 'Najbolji ' . $cat_name . ' Filmovi - Top Liste i Preporuke 2026';
						$meta_description = 'Pogledajte najbolje ' . $cat_name . ' filmove. Top liste, recenzije i preporuke za odlican filmski dozivljaj.';
					}

					$og_title = $meta_title;
					$meta_url = get_category_link($category->term_id);
				}
			}
 
			if (is_singular('movie')) {
				$movie_title = get_the_title();
				$movie_excerpt = get_the_excerpt();
				if (empty($movie_excerpt)) {
					$movie_excerpt = wp_trim_words(wp_strip_all_tags((string) get_the_content()), 25, '...');
				}

				$meta_title = $movie_title . ' - Recenzija, Opis i Gde Gledati';
				$og_title = $movie_title;
				$meta_description = trim($movie_excerpt . ' Pogledajte recenziju, ocenu i saznajte gde mozete pogledati film ' . $movie_title . '.');
				
				// ✅ FIX: Ensure meta_description nije duzi od 160 karaktera
				if (strlen($meta_description) > 160) {
					$meta_description = substr($meta_description, 0, 157) . '...';
				}
				
				$og_type = 'video.movie';

				$featured_image = get_the_post_thumbnail_url(get_the_ID(), 'large');
				if (!empty($featured_image)) {
					$og_image = $featured_image;
				}

				$poster_path = get_post_meta(get_the_ID(), 'poster_path', true);
				if (!empty($poster_path)) {
					if (empty($og_image)) {
						$og_image = 'https://media.themoviedb.org/t/p/w780' . $poster_path;
					}
					$preload_image = 'https://media.themoviedb.org/t/p/w300_and_h450_bestv2' . $poster_path;
				}
			} elseif (is_singular('pz_person')) {
				$og_type = 'profile';
				$cache = get_post_meta(get_the_ID(), 'tmdb_person_cache', true);
				$bio = is_array($cache) ? (($cache['details']['biography'] ?? '') ?: '') : '';
				$bio = trim(wp_strip_all_tags((string) $bio));
				
				// ✅ FIX: Bolje handling bio teksta
				if (!empty($bio)) {
					$meta_description = wp_trim_words($bio, 25, '...');
					if (strlen($meta_description) > 160) {
						$meta_description = substr($meta_description, 0, 157) . '...';
					}
				} else {
					$meta_description = 'Biografija i filmografija: ' . (get_the_title() ?: '');
				}

				$profile_path = is_array($cache) ? ($cache['details']['profile_path'] ?? '') : '';
				if (empty($profile_path)) {
					$profile_path = get_post_meta(get_the_ID(), 'profile_path', true);
				}
				if (!empty($profile_path)) {
					$og_image = 'https://media.themoviedb.org/t/p/w780' . $profile_path;
					$preload_image = 'https://media.themoviedb.org/t/p/w300_and_h450_bestv2' . $profile_path;
				}
			} elseif (is_singular('post')) {
				$post_title = get_the_title();
				$post_excerpt = get_the_excerpt();

				if (empty($post_excerpt)) {
					$post_excerpt = wp_trim_words(wp_strip_all_tags((string) get_the_content()), 25, '...');
				}

				$seo_title = $post_title;
				$categories = get_the_category();
				if (!empty($categories)) {
					$cat_name = $categories[0]->name;
					if ($cat_name === 'Recenzije') {
						$seo_title .= ' - Recenzija Filma';
					} elseif ($cat_name === 'Top Liste') {
						$seo_title .= ' - Kompletan Vodic';
					}
				}

				$meta_title = $seo_title;
				$og_title = $post_title;
				$meta_description = $post_excerpt;
				
				// ✅ FIX: Ensure description nije duzi od 160 karaktera
				if (strlen($meta_description) > 160) {
					$meta_description = substr($meta_description, 0, 157) . '...';
				}
				
				$og_type = 'article';
				$article_published_time = get_the_date('c');
				$article_author = 'Preporuka Za Film';

				$featured_image = get_the_post_thumbnail_url(get_the_ID(), 'large');
				if (!empty($featured_image)) {
					$og_image = $featured_image;
				}
			} elseif (is_search()) {
				$meta_title = 'Pretraga Filmova - ' . get_bloginfo('name');
				$meta_description = 'Pretrazite filmove, glumce i tekstove na sajtu Preporuka Za Film.';
			} elseif (is_page(['vise-manje', 'ili', 'tocak-srece', 'filmski-kviz', 'pogodi-film'])) {
				// ✅ FIX: Svaka igra ima jedinstven title/description (ranije su sve padale na isti
				// default kao ostatak sajta, sto je verovatno spreicavalo indeksiranje/rangiranje).
				$game_seo = [
					'vise-manje' => [
						'title' => 'Više ili Manje – Pogodi Koji Film Ima Bolju Ocenu | Preporuka Za Film',
						'description' => 'Igraj besplatnu filmsku igru Više ili manje – pogađaj koji film ima veću ocenu i popni se na top listu. Zabava za sve ljubitelje filma!',
					],
					'ili' => [
						'title' => 'Ili Ili – Biraj Bolji Film i Pronađi Savršenu Preporuku | Preporuka Za Film',
						'description' => 'Uporedi dva filma i biraj favorita u svakoj rundi. Nakon 5 eliminacija dobijaš savršenu preporuku za večerašnje gledanje – potpuno besplatno.',
					],
					'tocak-srece' => [
						'title' => 'Točak Sreće – Nasumična Preporuka za Film u Sekundi | Preporuka Za Film',
						'description' => 'Ne možeš da se odlučiš? Zavrti Točak sreće i prepusti izbor filma slučaju – brzo, zabavno i besplatno na Preporuka Za Film.',
					],
					'filmski-kviz' => [
						'title' => 'Filmski Kviz – Testiraj Svoje Filmsko Znanje | Preporuka Za Film',
						'description' => 'Koliko dobro poznaješ filmove i glumce? Odigraj filmski kviz, osvoji bodove i popni se na top listu najboljih filmofila.',
					],
					'pogodi-film' => [
						'title' => 'Pogodi Film Dana – Nova Filmska Zagonetka Svaki Dan | Preporuka Za Film',
						'description' => 'Pogodi naslov filma iz zamućenog kadra pre nego što ti ponestane pokušaja. Nova zagonetka svaki dan – izazovi prijatelje i osvoji mesto na top listi.',
					],
				];

				$current_page_object = get_queried_object();
				$current_page_slug = ($current_page_object instanceof WP_Post) ? $current_page_object->post_name : '';

				if (isset($game_seo[$current_page_slug])) {
					$meta_title = $game_seo[$current_page_slug]['title'];
					$meta_description = $game_seo[$current_page_slug]['description'];
					$og_title = $meta_title;
				}
			}

			if (empty($og_image)) {
				$og_image = asset('images/home/hero-background.webp');
			}
 
			$schema = [
				'@context' => 'https://schema.org',
				'@type' => 'WebSite',
				'name' => get_bloginfo('name'),
				'url' => home_url('/'),
				'potentialAction' => [
					'@type' => 'SearchAction',
					'target' => home_url('/?s={search_term_string}'),
					'query-input' => 'required name=search_term_string',
				],
			];
 
			$page_schema = null;
			if (is_singular('movie')) {
				$poster_path = get_post_meta(get_the_ID(), 'poster_path', true);
				$image = !empty($poster_path) ? ('https://media.themoviedb.org/t/p/w780' . $poster_path) : $og_image;
				$release_date = get_post_meta(get_the_ID(), 'release_date', true);
				$movie_rating = get_post_meta(get_the_ID(), 'movie_rating', true);
				$imdb_rating = get_post_meta(get_the_ID(), 'imdb_rating', true);
				$vote_average = get_post_meta(get_the_ID(), 'vote_average', true);
				$vote_count = get_post_meta(get_the_ID(), 'vote_count', true);
				$rating_value = '';
				$best_rating = 10;
				$rating_count = (int) get_comments_number(get_the_ID());

				if ($movie_rating !== '') {
					$rating_value = $movie_rating;
					$best_rating = 5;
				} elseif ($imdb_rating !== '') {
					$rating_value = $imdb_rating;
					$best_rating = 10;
				} elseif ($vote_average !== '') {
					$rating_value = $vote_average;
					$best_rating = 10;
				}

				if ($rating_count <= 0) {
					$rating_count = (int) $vote_count;
				}
 
				$page_schema = [
					'@context' => 'https://schema.org',
					'@type' => 'Movie',
					'name' => get_the_title() ?: '',
					'description' => $meta_description,
					'url' => $meta_url,
					'image' => $image,
				];
 
				if (!empty($release_date)) {
					$page_schema['datePublished'] = $release_date;
				}
 
				if ($rating_value !== '' && $rating_count > 0) {
					$rating = (float) $rating_value;
					$count = (int) $rating_count;
					
					if ($rating >= 0 && $rating <= $best_rating && $count > 0) {
						$page_schema['aggregateRating'] = [
							'@type' => 'AggregateRating',
							'ratingValue' => $rating,
							'ratingCount' => $count,
							'bestRating' => $best_rating,
							'worstRating' => 0,
						];
					}
				}
			} elseif (is_singular('pz_person')) {
				$cache = get_post_meta(get_the_ID(), 'tmdb_person_cache', true);
				$details = is_array($cache) ? ($cache['details'] ?? []) : [];
 
				$profile_path = $details['profile_path'] ?? '';
				if (empty($profile_path)) {
					$profile_path = get_post_meta(get_the_ID(), 'profile_path', true);
				}
				$image = !empty($profile_path) ? ('https://media.themoviedb.org/t/p/w780' . $profile_path) : $og_image;
 
				$tmdb_id = $details['tmdb_id'] ?? get_post_meta(get_the_ID(), 'tmdb_person_id', true);
				$same_as = [];
				if (!empty($tmdb_id)) {
					$same_as[] = 'https://www.themoviedb.org/person/' . (int) $tmdb_id;
				}
				if (!empty($details['imdb_id'])) {
					$same_as[] = 'https://www.imdb.com/name/' . $details['imdb_id'];
				}
 
				$page_schema = [
					'@context' => 'https://schema.org',
					'@type' => 'Person',
					'name' => get_the_title() ?: '',
					'url' => $meta_url,
					'image' => $image,
					'description' => $meta_description,
				];
 
				if (!empty($details['birthday'])) {
					$page_schema['birthDate'] = $details['birthday'];
				}
				if (!empty($details['place_of_birth'])) {
					$page_schema['birthPlace'] = [
						'@type' => 'Place',
						'name' => $details['place_of_birth'],
					];
				}
				if (!empty($same_as)) {
					$page_schema['sameAs'] = $same_as;
				}
			}
			
			// ✅ JSON flags za schema
			$json_flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
			if (defined('WP_DEBUG') && WP_DEBUG) {
				$json_flags |= JSON_PRETTY_PRINT;
			}
		?>
 
		<!-- ✅ FIX: TITLE TAG MORA BITI OVDE! -->
		<title><?php echo esc_html($meta_title); ?></title>
		
		<!-- Meta Tags -->
		<meta name="description" content="<?php echo esc_attr($meta_description); ?>">
		<meta name="robots" content="index,follow,max-snippet:-1,max-image-preview:large,max-video-preview:-1">
		
		<!-- Open Graph Tags for Social Media -->
		<meta property="og:site_name" content="<?php echo esc_attr(get_bloginfo('name')); ?>">
		<meta property="og:title" content="<?php echo esc_attr($og_title); ?>">
		<meta property="og:description" content="<?php echo esc_attr($meta_description); ?>">
		<meta property="og:url" content="<?php echo esc_url($meta_url); ?>">
		<meta property="og:type" content="<?php echo esc_attr($og_type); ?>">
		<meta property="og:image" content="<?php echo esc_url($og_image); ?>">
		<?php if (!empty($article_published_time)) : ?>
			<meta property="article:published_time" content="<?php echo esc_attr($article_published_time); ?>">
		<?php endif; ?>
		<?php if (!empty($article_author)) : ?>
			<meta property="article:author" content="<?php echo esc_attr($article_author); ?>">
		<?php endif; ?>
 
		<!-- Twitter Card Tags -->
		<meta name="twitter:card" content="<?php echo esc_attr($twitter_card); ?>">
		<meta name="twitter:title" content="<?php echo esc_attr($og_title); ?>">
		<meta name="twitter:description" content="<?php echo esc_attr($meta_description); ?>">
		<meta name="twitter:image" content="<?php echo esc_url($og_image); ?>">
 
		<!-- Canonical URL -->
		<link rel="canonical" href="<?php echo esc_url($meta_url); ?>">
 
		<!-- Schema.org Structured Data -->
		<script type="application/ld+json"><?php echo wp_json_encode($schema, $json_flags); ?></script>
		<?php if (!empty($page_schema)) : ?>
			<script type="application/ld+json"><?php echo wp_json_encode($page_schema, $json_flags); ?></script>
		<?php endif; ?>
 
		<!-- Other Links -->
		<link rel="alternate" type="text/plain" href="<?php echo esc_url(home_url('/llms.txt')); ?>" title="LLMs.txt">
		<link rel="preconnect" href="https://media.themoviedb.org" crossorigin>
		<link rel="dns-prefetch" href="//media.themoviedb.org">
		
		<?php if (!empty($preload_image)) : ?>
			<link rel="preload" as="image" href="<?php echo esc_url($preload_image); ?>" fetchpriority="high">
		<?php endif; ?>
 
		<link rel="icon" href="<?php echo esc_url(asset('images/partials/favicon.svg')); ?>" type="image/svg+xml">
		<link rel="preload" href="<?php echo esc_url(asset('images/home/hero-background.webp')); ?>" as="image">
 
		<?php do_action('get_header'); ?>
		<?php wp_head(); ?>
	</head>
	<body <?php body_class(); ?>>
		<?php wp_body_open(); ?>
		<div id="app">
			{{-- Header --}}
			{{-- Do not show header on my-profile page --}}
			@if (!is_page('moj-profil'))
				@include('partials.header')
			@endif
 
			{{-- Main Content --}}
			<main id="main" <?php echo is_page('moj-profil') ? 'class="main profile-page"' : 'class="main"'; ?>>
				@yield('content')
			</main>
			
			{{-- Main footer --}}
			{{-- Do not show footer on anketa and my-profile page --}}
			@if (!is_page('anketa') && !is_page('moj-profil'))
				@include('partials.footer')
			@endif
		</div>
 
		<?php do_action('get_footer'); ?>
		<?php wp_footer(); ?>
	</body>
</html>