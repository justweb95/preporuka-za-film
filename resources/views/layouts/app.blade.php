<!doctype html>
<html {!! get_language_attributes() !!}>
	<head>
		<!-- Google tag (gtag.js). v4.6: vraćeno standardno učitavanje (async u <head>, kako Google preporučuje),
		     da se kratke posete broje kao i pre v4.5 (poređenje sesija sa ranijim periodom). -->
		<script async src="https://www.googletagmanager.com/gtag/js?id=G-LVKSE9X06E"></script>
		<script>
			window.dataLayer = window.dataLayer || [];
			function gtag(){dataLayer.push(arguments);}
			gtag('js', new Date());
			gtag('config', 'G-LVKSE9X06E');
		</script>
 
		<meta charset="utf-8">
		{{-- v4.9 (7): obaveštenje koje je posetilac zatvorio se sakriva pre prikaza (bez pomeranja sadržaja) --}}
		<script>try{if(localStorage.getItem('pz_obavestenje_zatvoreno')==='{{ defined('PZFILM_OBAVESTENJE_VERZIJA') ? PZFILM_OBAVESTENJE_VERZIJA : 'v1' }}')document.documentElement.classList.add('pz-obav-zatvoreno');}catch(e){}</script>
		<meta name="viewport" content="width=device-width, initial-scale=1">
		
		<?php
			// Default vrednosti
			$default_description = 'Trazite film za veceras? Odgovorite na 6 brzih pitanja i dobijte preporuku za 1 minut.';
			$meta_description = $default_description;
			$meta_title = get_bloginfo('name') . ' - Preporuke Za Filmove';  // ✅ FIX: Default title
			$og_title = $meta_title;
			$article_published_time = '';
			$article_modified_time = '';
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
							'title' => 'Najbolji Triler Filmovi Svih Vremena - Top 50+ [2026]',
							'description' => 'Napeti trileri sa neočekivanim obrtima - od psiholoških drama do akcionih poteri, rangirano po oceni gledalaca i redovno ažurirano za 2026.',
						],
						'naucna-fantastika' => [
							'title' => 'Najbolji Naucna Fantastika Filmovi - Top SF Lista [2026]',
							'description' => 'Od svemirskih opera do distopija - najbolji SF filmovi svih vremena! Blade Runner, Matrix, Interstellar i jos stotina naslova.',
						],
						'horor' => [
							'title' => 'Najbolji Horor Filmovi Svih Vremena - Top 50+ Naslova [2026]',
							'description' => 'Od klasika kao Egzorcista i Sjaj do najnovijih hitova - kompletna lista najstrašnijih horor filmova. Psihološki horor, slešeri i natprirodno, rangirano po oceni.',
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
							'title' => 'Najbolji Ratni Filmovi Svih Vremena - Epske Bitke [2026]',
							'description' => 'Od Drugog svetskog rata do modernih sukoba - najrealističniji ratni filmovi zasnovani na istinitim pričama, sa epskim bitkama koje ostavljaju bez daha.',
						],
						'vestern' => [
							'title' => 'Najbolji Vestern Filmovi Svih Vremena - Top 50+ Naslova [2026]',
							'description' => 'Od klasika Za šaku dolara do modernih vesterna - najbolje priče o Divljem zapadu, obračunima i osveti, rangirane po oceni za 2026.',
						],
						'crtani' => [
							'title' => 'Najbolji Crtani Filmovi Svih Vremena - Top 50+ Naslova [2026]',
							'description' => 'Od Šreka i Kralja lavova do najnovijih hitova - najbolje animirane avanture za decu i odrasle, rangirane po oceni i osvežene za 2026.',
						],
						'dokumentarni' => [
							'title' => 'Najbolji Dokumentarni Filmovi Svih Vremena - Top 50+ [2026]',
							'description' => 'Od svemirskih istraživanja do velikih istorijskih događaja - najbolji dokumentarci koji otkrivaju istinite priče, rangirani po oceni za 2026.',
						],
						'fantastika' => [
							'title' => 'Najbolji Fantastični Filmovi Svih Vremena - Top 50+ [2026]',
							'description' => 'Od čarobnih svetova do epskih legendi - najbolji fantastični filmovi puni magije i avanture, rangirani po oceni za 2026.',
						],
						'istorijski' => [
							'title' => 'Najbolji Istorijski Filmovi Svih Vremena - Epohe i Događaji [2026]',
							'description' => 'Od antike do Drugog svetskog rata - najbolje istorijske drame zasnovane na stvarnim događajima, rangirane po oceni gledalaca za 2026.',
						],
						'krimi' => [
							'title' => 'Najbolji Krimi Filmovi Svih Vremena - Top 50+ Naslova [2026]',
							'description' => 'Od velikih pljački do mafijaških obračuna - najbolji krimi filmovi sa neočekivanim obrtima, rangirani po oceni za 2026.',
						],
						'ljubavni' => [
							'title' => 'Najbolji Ljubavni Filmovi Svih Vremena - Top 50+ za Gledanje [2026]',
							'description' => 'Od romantičnih komedija do dirljivih drama - najbolje ljubavne priče za veče uz film, rangirane po oceni i osvežene za 2026.',
						],
						'misterija' => [
							'title' => 'Najbolji Misteriozni Filmovi Svih Vremena - Top Liste [2026]',
							'description' => 'Filmovi sa zapletima koji vas drže budnim do poslednjeg kadra - misteriozni trileri i detektivske priče sa neočekivanim obrtima i iznenađujućim krajem.',
						],
						'muzicki' => [
							'title' => 'Najbolji Muzički Filmovi Svih Vremena - Top 50+ Naslova [2026]',
							'description' => 'Od biografija muzičkih legendi do spektakularnih mjuzikla - najbolji muzički filmovi rangirani po oceni gledalaca za 2026.',
						],
						'nepoznato' => [
							'title' => 'Ostali Filmski Naslovi - PreporukaZaFilm.com',
							'description' => 'Filmovi koji trenutno nisu svrstani u glavne žanrovske kategorije na sajtu.',
						],
						'porodicni' => [
							'title' => 'Najbolji Porodični Filmovi Svih Vremena - Top 50+ [2026]',
							'description' => 'Filmovi za celu porodicu, od najmlađih do najstarijih - zabavne i poučne priče rangirane po oceni gledalaca za 2026.',
						],
						'vesti' => [
							'title' => 'Filmske Vesti - Premijere, Najave i Streaming Info [2026]',
							'description' => 'Sve najnovije filmske vesti na jednom mestu: datumi premijera, najave nastavaka i preporuke šta gledati na striming servisima ovog meseca.',
						],
						'top-liste' => [
							'title' => 'Top Liste Filmova - Najbolji Rangirani Naslovi po Žanru [2026]',
							'description' => 'Sve naše top liste filmova na jednom mestu - najbolji akcioni, horor, komedije i drame, rangirano i redovno ažurirano svake nedelje.',
						],
						'recenzije' => [
							'title' => 'Recenzije Filmova - Iskrene Ocene Novih i Kultnih Naslova [2026]',
							'description' => 'Naše recenzije filmova - od aktuelnih bioskopskih premijera do kultnih klasika. Iskreno mišljenje, jasna ocena i preporuka da li film vredi gledanja.',
						],
						'blog' => [
							'title' => 'Blog - Top Liste i Recenzije Filmova na Jednom Mestu [2026]',
							'description' => 'Pregled celog bloga PreporukaZaFilm.com - top liste najboljih filmova po žanru i iskrene recenzije novih i kultnih naslova.',
						],
						'uncategorized' => [
							'title' => 'Ostali Filmski Članci - PreporukaZaFilm.com',
							'description' => 'Dodatni članci sa sajta PreporukaZaFilm.com o filmovima, preporukama i najavama.',
						],
					];

					if (isset($category_seo[$cat_slug])) {
						$meta_title = $category_seo[$cat_slug]['title'];
						$meta_description = $category_seo[$cat_slug]['description'];
					} else {
						// v4.6: gramatički naziv iz zajedničke mape (pzfilm_genre_best), bez "Najbolji Komedija Filmovi".
						$meta_title = pzfilm_genre_best($cat_slug, $cat_name) . ' - Top liste i preporuke 2026';
						$meta_description = pzfilm_genre_best($cat_slug, $cat_name) . ' na jednom mestu. Top liste, recenzije i preporuke za odličan filmski doživljaj.';
					}

					$og_title = $meta_title;
					// B1: /page/N/ zadržava broj strane (kao Yoast canonical), ?sort= i ostali parametri se skidaju.
					$cat_paged = max(1, (int) get_query_var('paged'));
					$meta_url = $cat_paged > 1
						? remove_query_arg(array_keys($_GET), get_pagenum_link($cat_paged, false))
						: get_category_link($category->term_id);
				}
			}
 
			if (is_singular('movie')) {
				// B2: title/description iz podataka (movie-page.php -> pzfilm_movie_seo).
				$pz_movie_seo = pzfilm_movie_seo(get_the_ID());
				$meta_title = $pz_movie_seo['meta_title'];
				$og_title = $pz_movie_seo['title'] . ($pz_movie_seo['year'] ? ' (' . $pz_movie_seo['year'] . ')' : '');
				$meta_description = $pz_movie_seo['meta_description'];
				$og_type = 'video.movie';

				$featured_image = get_the_post_thumbnail_url(get_the_ID(), 'large');
				if (!empty($featured_image)) {
					$og_image = $featured_image;
				}

				$poster_path = get_post_meta(get_the_ID(), 'poster_path', true);
				if (!empty($poster_path)) {
					$poster_path = '/' . ltrim($poster_path, '/');
					if (empty($og_image)) {
						$og_image = 'https://image.tmdb.org/t/p/w780' . $poster_path;
					}
				}
				// v4.5: LCP na filmu je pozadina hero dela (backdrop), ne poster - preload backdrop-a u veličini za ekran.
				$pz_backdrop = ltrim((string) get_post_meta(get_the_ID(), 'backdrop_path', true), '/');
				if ($pz_backdrop !== '') {
					$preload_srcset = 'https://image.tmdb.org/t/p/w780/' . $pz_backdrop . ' 780w, https://image.tmdb.org/t/p/w1280/' . $pz_backdrop . ' 1280w';
				} elseif (!empty($poster_path)) {
					$preload_image = 'https://image.tmdb.org/t/p/w300_and_h450_bestv2' . $poster_path;
				}
			} elseif (is_singular('pz_person')) {
				// B3: title/description/JSON-LD iz person-page.php (srpska transkripcija, uvodna rečenica).
				$og_type = 'profile';
				$pz_person_view = pzfilm_person_view(get_the_ID());
				$meta_title = $pz_person_view['meta_title'];
				$og_title = $meta_title;
				$meta_description = $pz_person_view['meta_description'];
				if (!empty($pz_person_view['image_large'])) {
					// Slika za deljenje 1200x630 (portret 2:3 mreže loše seku); rezerva: TMDB portret.
					$pz_og_card = function_exists('pzfilm_person_og_image_url') ? pzfilm_person_og_image_url(get_the_ID()) : '';
					$og_image = $pz_og_card ?: $pz_person_view['image_large'];
					if ($pz_og_card) { $og_image_w = 1200; $og_image_h = 630; $og_image_alt = $pz_person_view['name'] . ($pz_person_view['name_sr'] ? ' (' . $pz_person_view['name_sr'] . ')' : ''); }
					// v4.12 (1): portret ima srcset (w185/w300/h632) - preload sa istim srcset/sizes, da se ne preuzme dvaput.
					// $preload_image = $pz_person_view['image'];
					if (function_exists('pzfilm_person_photo_srcset') && pzfilm_person_photo_path(get_the_ID())) {
						$preload_person_srcset = pzfilm_person_photo_srcset(get_the_ID());
					} else {
						$preload_image = $pz_person_view['image'];
					}
					// v4.5: LCP na stranici glumca je zamućena pozadina (poster najpoznatijeg filma) - preload.
					foreach ($pz_person_view['known_for'] as $pz_kf) {
						if (!empty($pz_kf['poster_path'])) { $preload_image_2 = 'https://image.tmdb.org/t/p/w154' . $pz_kf['poster_path']; break; }
					}
				}
			} elseif (is_singular('post')) {
				$post_title = get_the_title();
				$post_excerpt = get_the_excerpt();

				if (empty($post_excerpt)) {
					$post_excerpt = wp_trim_words(wp_strip_all_tags((string) get_the_content()), 25, '...');
				}

				// v4 (C4): bez sufiksa teme (" - Kompletan Vodic", " - Recenzija Filma"). Vrednost dolazi iz
				// Yoast-a (ručno SEO polje ili Yoast šablon za postove); tema je ispisuje tačno jednom (B1).
				$seo_title = $post_title;
				$og_title = $post_title;
				if (pzfilm_yoast_active() && function_exists('YoastSEO')) {
					try {
						$pz_yoast_meta = YoastSEO()->meta->for_current_page();
						if ($pz_yoast_meta) {
							$seo_title = trim(wp_strip_all_tags(html_entity_decode((string) $pz_yoast_meta->title, ENT_QUOTES, 'UTF-8'))) ?: $post_title;
							$og_title = trim(wp_strip_all_tags(html_entity_decode((string) $pz_yoast_meta->open_graph_title, ENT_QUOTES, 'UTF-8'))) ?: $seo_title;
						}
					} catch (\Throwable $e) {
						$seo_title = $post_title;
					}
				}

				$meta_title = $seo_title;
				$meta_description = $post_excerpt;
				
				// ✅ FIX: Ensure description nije duzi od 160 karaktera
				if (strlen($meta_description) > 160) {
					$meta_description = substr($meta_description, 0, 157) . '...';
				}
				
				$og_type = 'article';
				$article_published_time = get_the_date('c');
				$article_modified_time = get_the_modified_date('c'); // v4 (C3)
				$article_author = get_author_posts_url((int) get_post_field('post_author', get_the_ID())); // v4 (C3): URL stranice autora

				$featured_image = get_the_post_thumbnail_url(get_the_ID(), 'large');
				if (!empty($featured_image)) {
					$og_image = $featured_image;
				}
			} elseif (is_author()) {
				// v4 (C3): stranica autora. Opis iz WP biografije autora ako postoji (bez izmišljanja).
				$pz_author = get_queried_object();
				if ($pz_author instanceof WP_User) {
					$meta_title = $pz_author->display_name . ' – autor na Preporuka za film';
					$og_title = $meta_title;
					$pz_author_bio = trim(wp_strip_all_tags((string) get_the_author_meta('description', $pz_author->ID)));
					$meta_description = $pz_author_bio !== ''
						? (mb_strlen($pz_author_bio) > 160 ? mb_substr($pz_author_bio, 0, 157) . '...' : $pz_author_bio)
						: 'Tekstovi autora ' . $pz_author->display_name . ' na sajtu Preporuka za film: top liste, recenzije i filmske vesti.';
					$og_type = 'profile';
				}
			} elseif (is_page('blog')) {
				// v4 (C1): /blog/ ima sopstveni title i opis (ranije: title početne i opis kviza).
				$meta_title = 'Blog o Filmovima: Top Liste, Recenzije i Vesti - Preporuka Za Film';
				$meta_description = 'Top liste filmova po žanrovima i godinama, recenzije novih i kultnih naslova i filmske vesti na srpskom. Sve na jednom mestu.';
				$og_title = $meta_title;
			} elseif (is_search()) {
				$meta_title = 'Pretraga Filmova - ' . get_bloginfo('name');
				$meta_description = 'Pretrazite filmove, glumce i tekstove na sajtu Preporuka Za Film.';
			} elseif (is_page(['vise-manje', 'ili', 'tocak-srece', 'filmski-kviz', 'pogodi-film', 'anketa'])) {
				// ✅ FIX: Svaka igra ima jedinstven title/description (ranije su sve padale na isti
				// default kao ostatak sajta, sto je verovatno spreicavalo indeksiranje/rangiranje).
				// ✅ FIX: 'anketa' (Brza preporuka, ID 11) dodata u isti mehanizam - ranije nije imala
				// sopstvenu granu i padala je na globalni fallback (linije 18-20).
				$game_seo = [
					'vise-manje' => [
						'title' => 'Više ili Manje - Pogodi Film sa Boljom Ocenom | Preporuka Za Film',
						'description' => 'Igraj besplatnu filmsku igru - pogađaj koji film ima veću ocenu i popni se na top listu najboljih igrača. Zabava za sve ljubitelje filma.',
					],
					'ili' => [
						'title' => 'Ili Ili - Biraj Bolji Film i Osvoji Preporuku | Preporuka Za Film',
						'description' => 'Uporedi dva filma u svakoj rundi i biraj favorita. Posle 5 eliminacija dobijaš savršenu preporuku za večerašnje gledanje - besplatno i za 2 minuta.',
					],
					'tocak-srece' => [
						'title' => 'Točak Sreće - Nasumična Preporuka za Film | Preporuka Za Film',
						'description' => 'Ne možeš da se odlučiš? Zavrti točak sreće i za par sekundi dobij nasumičnu preporuku filma - brzo, zabavno i potpuno besplatno.',
					],
					'filmski-kviz' => [
						'title' => 'Filmski Kviz - Testiraj Svoje Filmsko Znanje | Preporuka Za Film',
						'description' => 'Koliko dobro poznaješ filmove i glumce? Odigraj filmski kviz, osvoji bodove i popni se na top listu najboljih filmofila na sajtu.',
					],
					'pogodi-film' => [
						'title' => 'Pogodi Film Dana - Filmska Zagonetka Svaki Dan | Preporuka Za Film',
						'description' => 'Pogodi naslov filma iz zamućenog kadra pre nego što ti ponestane pokušaja. Nova zagonetka svaki dan - izazovi drugove i osvoji mesto na top listi.',
					],
					'anketa' => [
						'title' => 'Brza Preporuka za Film - Odgovori na 6 Pitanja | Preporuka Za Film',
						'description' => 'Ne znaš koji film da gledaš večeras? Odgovori na 6 brzih pitanja i za 1 minut dobij personalizovanu preporuku filma savršenog za tvoje raspoloženje.',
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
				// B2: Movie JSON-LD (aggregateRating samo iz naših ocena u komentarima).
				$page_schema = $pz_movie_seo['schema'];
			} elseif (is_singular('pz_person')) {
				$page_schema = $pz_person_view['schema'];
			}
			
			// B1: ručno uneti Yoast SEO naslov / meta opis (post, stranica, kategorija, početna) imaju prednost.
			$yoast_manual_title = pzfilm_yoast_manual_title();
			if ($yoast_manual_title !== '') {
				$meta_title = $yoast_manual_title;
				$og_title = $yoast_manual_title;
			}
			$yoast_manual_description = pzfilm_yoast_manual_description();
			if ($yoast_manual_description !== '') {
				$meta_description = $yoast_manual_description;
			}

			// B1: og:type po tipu stranice (arhive/kategorije/pretraga = website).
			if (is_category() || is_archive() || is_search() || is_home()) {
				$og_type = 'website';
			}

			// B1: kad je Yoast aktivan, Movie/Person čvor ide u Yoast graf (wpseo_schema_graph),
			// a WebSite čvor teme se ne ispisuje (Yoast već ima WebSite + Organization).
			$yoast_active = pzfilm_yoast_active();
			$GLOBALS['pzfilm_page_schema'] = $page_schema;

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
		<?php if (!$yoast_active) : ?>
		<meta name="robots" content="index,follow,max-snippet:-1,max-image-preview:large,max-video-preview:-1">
		<?php endif; ?>

		<!-- Open Graph Tags for Social Media -->
		<meta property="og:locale" content="sr_RS">
		<meta property="og:site_name" content="<?php echo esc_attr(get_bloginfo('name')); ?>">
		<meta property="og:title" content="<?php echo esc_attr($og_title); ?>">
		<meta property="og:description" content="<?php echo esc_attr($meta_description); ?>">
		<meta property="og:url" content="<?php echo esc_url($meta_url); ?>">
		<meta property="og:type" content="<?php echo esc_attr($og_type); ?>">
		<meta property="og:image" content="<?php echo esc_url($og_image); ?>">
		<?php if (!empty($og_image_w)) : ?>
			<meta property="og:image:width" content="<?php echo (int) $og_image_w; ?>">
			<meta property="og:image:height" content="<?php echo (int) $og_image_h; ?>">
			<meta property="og:image:type" content="image/jpeg">
			<meta property="og:image:alt" content="<?php echo esc_attr($og_image_alt); ?>">
		<?php endif; ?>
		<?php if (!empty($article_published_time)) : ?>
			<meta property="article:published_time" content="<?php echo esc_attr($article_published_time); ?>">
		<?php endif; ?>
		<?php if (!empty($article_modified_time)) : ?>
			<meta property="article:modified_time" content="<?php echo esc_attr($article_modified_time); ?>">
			<meta property="og:updated_time" content="<?php echo esc_attr($article_modified_time); ?>">
		<?php endif; ?>
		<?php if (!empty($article_author)) : ?>
			<meta property="article:author" content="<?php echo esc_attr($article_author); ?>">
		<?php endif; ?>
 
		<!-- Twitter Card Tags -->
		<meta name="twitter:card" content="<?php echo esc_attr($twitter_card); ?>">
		<meta name="twitter:title" content="<?php echo esc_attr($og_title); ?>">
		<meta name="twitter:description" content="<?php echo esc_attr($meta_description); ?>">
		<meta name="twitter:image" content="<?php echo esc_url($og_image); ?>">
 
		<?php if (!$yoast_active) : ?>
		<!-- Canonical URL (kad je Yoast aktivan, canonical ispisuje samo Yoast) -->
		<link rel="canonical" href="<?php echo esc_url($meta_url); ?>">

		<!-- Schema.org Structured Data (kad je Yoast aktivan, Movie/Person ide u Yoast graf) -->
		<script type="application/ld+json"><?php echo wp_json_encode($schema, $json_flags); ?></script>
		<?php if (!empty($page_schema)) : ?>
			<script type="application/ld+json"><?php echo wp_json_encode($page_schema, $json_flags); ?></script>
		<?php endif; ?>
		<?php endif; ?>
 
		<!-- Other Links -->
		<link rel="alternate" type="text/plain" href="<?php echo esc_url(home_url('/llms.txt')); ?>" title="LLMs.txt">
		<?php // v4.5: TMDb slike direktno sa image.tmdb.org (media.themoviedb.org je preusmeravao); bez crossorigin - <img> ne koristi CORS vezu ?>
		<link rel="preconnect" href="https://image.tmdb.org">
		<link rel="dns-prefetch" href="//image.tmdb.org">
		
		<?php if (!empty($preload_srcset)) : ?>
			<link rel="preload" as="image" imagesrcset="<?php echo esc_attr($preload_srcset); ?>" imagesizes="100vw" fetchpriority="high">
		<?php endif; ?>
		<?php if (!empty($preload_image_2)) : ?>
			<link rel="preload" as="image" href="<?php echo esc_url($preload_image_2); ?>" fetchpriority="high">
		<?php endif; ?>
		<?php if (!empty($preload_person_srcset)) : ?>
			<link rel="preload" as="image" imagesrcset="<?php echo esc_attr($preload_person_srcset); ?>" imagesizes="(max-width: 720px) 180px, 280px" fetchpriority="high">
		<?php endif; ?>
		<?php if (!empty($preload_image)) : ?>
			<link rel="preload" as="image" href="<?php echo esc_url($preload_image); ?>" fetchpriority="high">
		<?php endif; ?>
 
		<link rel="icon" href="<?php echo esc_url(asset('images/partials/favicon.svg')); ?>" type="image/svg+xml">
		{{-- v4.6: Unbounded (naslovi, iznad pregiba na svim stranicama) - samo latinični podskup; ćirilica se ne preload-uje --}}
		<link rel="preload" href="<?php echo esc_url(asset('fonts/Unbounded/Unbounded-latin.woff2')); ?>" as="font" type="font/woff2" crossorigin>
		<link rel="preload" href="<?php echo esc_url(asset('images/home/hero-background.webp')); ?>" as="image">
 
		<?php do_action('get_header'); ?>
		<?php wp_head(); ?>
	</head>
	<body <?php body_class(); ?>>
		<?php wp_body_open(); ?>
		<div id="app">
			{{-- Header --}}
			{{-- Do not show header on my-profile page --}}
			@include('partials.obavestenje')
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