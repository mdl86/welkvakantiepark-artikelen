<?php
/**
 * Welk vakantiepark: functies van het thema.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WKP_VERSIE', '1.2.4' );

require get_template_directory() . '/inc/parken.php';
require get_template_directory() . '/inc/inhoud.php';
require get_template_directory() . '/inc/lijsten.php';
require get_template_directory() . '/inc/partners.php';

/* ---------- Basis ---------- */

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_image_size( 'wkp-tegel', 640, 800, true );
	add_image_size( 'wkp-breed', 1280, 760, true );
	register_nav_menus( array(
		'hoofd'  => 'Hoofdmenu',
		'footer' => 'Footer: servicelinks',
	) );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'welkvakantiepark', get_stylesheet_uri(), array(), WKP_VERSIE );
	wp_enqueue_script( 'welkvakantiepark', get_template_directory_uri() . '/assets/js/site.js', array(), WKP_VERSIE, array( 'strategy' => 'defer', 'in_footer' => true ) );
} );

add_action( 'wp_head', function () {
	$map = get_template_directory_uri() . '/assets/fonts/';
	echo '<link rel="preload" href="' . esc_url( $map . 'figtree-latin-wght-normal.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	echo '<link rel="preload" href="' . esc_url( $map . 'young-serif-latin-400-normal.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
}, 1 );

// Pictogram in het tabblad (alleen als er geen eigen site-icoon is ingesteld).
add_action( 'wp_head', function () {
	if ( ! has_site_icon() ) {
		echo '<link rel="icon" href="' . esc_url( get_template_directory_uri() . '/assets/img/favicon.svg' ) . '" type="image/svg+xml">' . "\n";
		echo '<link rel="apple-touch-icon" href="' . esc_url( get_template_directory_uri() . '/assets/img/apple-touch-icon.png' ) . '">' . "\n";
	}
}, 2 );

remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );

/* ---------- Geen reacties ---------- */

add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );
add_filter( 'comments_array', '__return_empty_array', 20 );
add_action( 'admin_menu', function () {
	remove_menu_page( 'edit-comments.php' );
} );
add_action( 'init', function () {
	remove_post_type_support( 'post', 'comments' );
	remove_post_type_support( 'page', 'comments' );
	add_post_type_support( 'page', 'excerpt' );
} );
add_filter( 'excerpt_length', function () {
	return 28;
} );
add_filter( 'excerpt_more', function () {
	return '…';
} );

/* ---------- Instellingen ---------- */

function wkp_instelling( $naam ) {
	$standaard = array(
		'wkp_held_titel' => 'Welk vakantiepark past bij jullie?',
		'wkp_held_intro' => 'Zeg wat jullie belangrijk vinden. Wij leggen de parken eerlijk naast elkaar, met feiten van de parken zelf.',
		'wkp_email'      => 'info@welkvakantiepark.nl',
	);
	return get_theme_mod( $naam, isset( $standaard[ $naam ] ) ? $standaard[ $naam ] : '' );
}

add_action( 'customize_register', function ( $c ) {
	$c->add_section( 'wkp_site', array( 'title' => 'Welk vakantiepark', 'priority' => 30 ) );
	$velden = array(
		'wkp_held_titel' => array( 'Homepage: titel', 'text', 'sanitize_text_field' ),
		'wkp_held_intro' => array( 'Homepage: inleiding', 'textarea', 'sanitize_textarea_field' ),
		'wkp_email'      => array( 'Contactadres (alleen @welkvakantiepark.nl)', 'email', 'sanitize_email' ),
	);
	foreach ( $velden as $id => $veld ) {
		$c->add_setting( $id, array( 'default' => wkp_instelling( $id ), 'sanitize_callback' => $veld[2] ) );
		$c->add_control( $id, array( 'label' => $veld[0], 'section' => 'wkp_site', 'type' => $veld[1] ) );
	}
} );

/**
 * Het publieke mailadres. Valt nooit terug op het beheerdersadres: dat is privé.
 */
function wkp_email() {
	$adres = wkp_instelling( 'wkp_email' );
	if ( ! $adres || ! preg_match( '/@welkvakantiepark\\.nl$/i', $adres ) ) {
		$adres = 'info@welkvakantiepark.nl';
	}
	return $adres;
}

add_shortcode( 'wkp_email', function () {
	$adres = antispambot( wkp_email() );
	return '<a href="mailto:' . esc_attr( $adres ) . '">' . esc_html( $adres ) . '</a>';
} );

/* ---------- Iconen ---------- */

function wkp_icoon( $naam, $maat = 24 ) {
	$paden = array(
		'zwembad'   => '<path d="M5 18c1.5 1.2 3 1.2 4.5 0s3-1.2 4.5 0 3 1.2 4.5 0M8 15V5a2 2 0 0 1 4 0M16 15V5a2 2 0 0 0-4 0M8 9h8"/>',
		'hond'      => '<circle cx="5" cy="10" r="1.8"/><circle cx="9" cy="6" r="1.8"/><circle cx="15" cy="6" r="1.8"/><circle cx="19" cy="10" r="1.8"/><path d="M12 11c-3 0-5.5 3.5-5.5 6 0 1.5 1 2.5 2.5 2.5 1.2 0 2-.6 3-.6s1.8.6 3 .6c1.5 0 2.5-1 2.5-2.5 0-2.5-2.5-6-5.5-6z"/>',
		'peuters'   => '<circle cx="12" cy="5" r="2.5"/><path d="M8 21l2-7h4l2 7M7 11l5-2 5 2"/>',
		'tieners'   => '<circle cx="12" cy="4.5" r="2.2"/><path d="M9 21v-7H7l2-6h6l2 6h-2v7M12 14v7"/>',
		'bos'       => '<path d="M12 3l-5 7h3l-4 6h12l-4-6h3zM12 16v5"/>',
		'zee'       => '<circle cx="16" cy="6" r="2.5"/><path d="M3 15c1.5 1.2 3 1.2 4.5 0s3-1.2 4.5 0 3 1.2 4.5 0 3-1.2 4.5 0M3 19c1.5 1.2 3 1.2 4.5 0s3-1.2 4.5 0 3 1.2 4.5 0 3-1.2 4.5 0"/>',
		'wellness'  => '<path d="M12 3c3 4 5 6.5 5 9.5a5 5 0 0 1-10 0C7 9.5 9 7 12 3z"/>',
		'regen'     => '<path d="M7 15a4 4 0 0 1-.5-8A5.5 5.5 0 0 1 17 8.5 3.5 3.5 0 0 1 17 15H7zM8 18l-1 3M12 18l-1 3M16 18l-1 3"/>',
		'zoek'      => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'hart'      => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
		'pijl'      => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'pin'       => '<path d="M12 21s-6.5-6.1-6.5-11a6.5 6.5 0 0 1 13 0c0 4.9-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/>',
		'vink'      => '<path d="M5 12l5 5 9-10"/>',
		'kruis'     => '<path d="M6 6l12 12M18 6L6 18"/>',
	);
	if ( ! isset( $paden[ $naam ] ) ) {
		$naam = 'pijl';
	}
	return '<svg aria-hidden="true" focusable="false" width="' . (int) $maat . '" height="' . (int) $maat . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $paden[ $naam ] . '</svg>';
}

/* ---------- Hulpjes ---------- */

function wkp_maand( $n ) {
	$maanden = array( 1 => 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december' );
	return $maanden[ (int) $n ];
}

/**
 * Datum in het Nederlands: uit een tijdstempel of een JJJJ-MM-DD-tekst.
 */
function wkp_datum( $waarde = null ) {
	if ( null === $waarde ) {
		$waarde = get_post_modified_time( 'U' );
	}
	if ( is_string( $waarde ) && preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', $waarde, $m ) ) {
		return (int) $m[3] . ' ' . wkp_maand( $m[2] ) . ' ' . $m[1];
	}
	$tijd = (int) $waarde;
	return wp_date( 'j', $tijd ) . ' ' . wkp_maand( wp_date( 'n', $tijd ) ) . ' ' . wp_date( 'Y', $tijd );
}

function wkp_hoofdcategorie( $post = null ) {
	foreach ( get_the_category( $post ? $post->ID : get_the_ID() ) as $cat ) {
		if ( (int) get_option( 'default_category' ) !== (int) $cat->term_id ) {
			return $cat;
		}
	}
	return null;
}

function wkp_menu_terugval() {
	echo '<ul>';
	echo '<li><a href="' . esc_url( get_post_type_archive_link( 'park' ) ) . '">Parken zoeken</a></li>';
	$gids = get_option( 'page_for_posts' ) ? get_permalink( get_option( 'page_for_posts' ) ) : home_url( '/gidsen/' );
	echo '<li><a href="' . esc_url( $gids ) . '">Gidsen</a></li>';
	echo '<li class="wkp-nav__vast"><a class="wkp-lijstje" href="' . esc_url( home_url( '/mijn-lijstje/' ) ) . '">' . wkp_icoon( 'hart', 18 ) . '<span class="wkp-lijstje__tekst">Mijn lijstje </span><span>(<span data-lijstje-aantal>0</span>)</span></a></li>';
	echo '</ul>';
}

function wkp_footer_terugval() {
	echo '<ul>';
	$werk = get_page_by_path( 'hoe-wij-werken' );
	if ( $werk ) {
		$url = get_permalink( $werk );
		echo '<li><a href="' . esc_url( $url ) . '">Hoe wij werken</a></li>';
		echo '<li><a href="' . esc_url( $url ) . '#geld">Hoe wij geld verdienen</a></li>';
		echo '<li><a href="' . esc_url( $url ) . '#contact">Contact</a></li>';
		echo '<li><a href="' . esc_url( $url ) . '#fout-melden">Fout melden</a></li>';
	}
	if ( get_privacy_policy_url() ) {
		echo '<li><a href="' . esc_url( get_privacy_policy_url() ) . '">Privacy en cookies</a></li>';
	}
	echo '</ul>';
}

/**
 * Inhoud met ankers op de tussenkoppen, plus de inhoudsopgave.
 */
function wkp_inhoud_met_toc( $inhoud ) {
	$koppen = array();
	$inhoud = preg_replace_callback( '/<h2([^>]*)>(.*?)<\/h2>/is', function ( $m ) use ( &$koppen ) {
		$tekst = trim( wp_strip_all_tags( $m[2] ) );
		if ( '' === $tekst ) {
			return $m[0];
		}
		if ( preg_match( '/\sid="([^"]+)"/', $m[1], $id ) ) {
			$anker = $id[1];
			$attr  = $m[1];
		} else {
			$anker = sanitize_title( $tekst );
			$attr  = $m[1] . ' id="' . esc_attr( $anker ) . '"';
		}
		$koppen[] = array( $anker, $tekst );
		return '<h2' . $attr . '>' . $m[2] . '</h2>';
	}, $inhoud );
	$toc = '';
	if ( count( $koppen ) >= 3 ) {
		$toc = '<nav class="wkp-toc" aria-label="In dit artikel"><div class="wkp-toc__kop">In dit artikel</div><ol>';
		foreach ( $koppen as $kop ) {
			$toc .= '<li><a href="#' . esc_attr( $kop[0] ) . '">' . esc_html( $kop[1] ) . '</a></li>';
		}
		$toc .= '</ol></nav>';
	}
	return array( $inhoud, $toc );
}

// Tabellen in artikelen: kolomkop bij elke cel, zodat ze op een telefoon als kaartjes leesbaar zijn.
add_filter( 'the_content', function ( $inhoud ) {
	if ( ! is_singular( 'post' ) || false === strpos( $inhoud, '<table' ) ) {
		return $inhoud;
	}
	return preg_replace_callback( '/<table\b.*?<\/table>/is', function ( $t ) {
		if ( ! preg_match( '/<thead>(.*?)<\/thead>/is', $t[0], $kop ) ) {
			return $t[0];
		}
		preg_match_all( '/<th[^>]*>(.*?)<\/th>/is', $kop[1], $namen );
		$namen = array_map( function ( $n ) {
			return esc_attr( wp_strip_all_tags( $n ) );
		}, $namen[1] );
		return preg_replace_callback( '/<tr>(.*?)<\/tr>/is', function ( $rij ) use ( $namen ) {
			$i = 0;
			return '<tr>' . preg_replace_callback( '/<td(\s[^>]*)?>/i', function ( $td ) use ( $namen, &$i ) {
				$naam = isset( $namen[ $i ] ) ? $namen[ $i ] : '';
				$i++;
				return $naam ? '<td data-kop="' . $naam . '"' . ( isset( $td[1] ) ? $td[1] : '' ) . '>' : $td[0];
			}, $rij[1] ) . '</tr>';
		}, $t[0] );
	}, $inhoud );
}, 20 );

// Koopknoppen en partnerlinks krijgen altijd rel="sponsored nofollow".
add_filter( 'the_content', function ( $inhoud ) {
	return preg_replace_callback( '/<a\b[^>]*class="[^"]*\b(ev-koop|wkp-koop)\b[^"]*"[^>]*>/i', function ( $m ) {
		$tag = preg_replace( '/\srel="[^"]*"/i', '', $m[0] );
		return substr( $tag, 0, -1 ) . ' rel="sponsored nofollow noopener">';
	}, $inhoud );
}, 9 );

function wkp_heeft_betaalde_links( $inhoud ) {
	return false !== strpos( $inhoud, 'sponsored' );
}

/* ---------- SEO-basis (alleen zonder SEO-plugin) ---------- */

// Korte, telbare omschrijving voor een provinciepagina in Google.
function wkp_regio_omschrijving( $slug ) {
	$t     = wkp_tellingen();
	$n     = isset( $t[ $slug ] ) ? (int) $t[ $slug ]['parken'] : 0;
	$tekst = wp_strip_all_tags( (string) term_description( get_term_by( 'slug', $slug, 'regio' ) ) );
	$kop   = $n > 1 ? $n . ' vakantieparken ' . wkp_regio_in( $slug ) . ' naast elkaar: zwembad, hond, kinderen en wat er bij de prijs komt.' : 'Vakantieparken ' . wkp_regio_in( $slug ) . ' naast elkaar: zwembad, hond, kinderen en wat er bij de prijs komt.';
	return trim( $kop . ' ' . $tekst );
}

// Voorvertoning bij delen (WhatsApp, Facebook, LinkedIn).
// Eigendomscontrole van Daisycon (alleen op de homepage; geen geheim).
add_action( 'wp_head', function () {
	if ( is_front_page() ) {
		echo '<meta name="144afb677d34584" content="76d51084aa4c9c94bd384eeb9d0d7c17" />' . "\n";
	}
}, 1 );

function wkp_deel_tags( $omschrijving ) {
	$beeld = get_template_directory_uri() . '/assets/img/delen.png';
	if ( is_singular() && has_post_thumbnail() ) {
		$beeld = get_the_post_thumbnail_url( null, 'large' );
	}
	$titel = wp_get_document_title();
	$url   = is_singular() ? get_permalink() : ( is_tax() ? get_term_link( get_queried_object() ) : home_url( add_query_arg( array() ) ) );
	if ( is_front_page() ) {
		$url = home_url( '/' );
	}
	$tags = array(
		'og:locale'      => 'nl_NL',
		'og:site_name'   => get_bloginfo( 'name' ),
		'og:type'        => is_singular( 'post' ) ? 'article' : 'website',
		'og:title'       => $titel,
		'og:description' => $omschrijving,
		'og:url'         => is_wp_error( $url ) ? '' : $url,
		'og:image'       => $beeld,
	);
	foreach ( $tags as $k => $v ) {
		if ( $v ) {
			echo '<meta property="' . esc_attr( $k ) . '" content="' . esc_attr( $v ) . '">' . "\n";
		}
	}
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}

function wkp_seo_plugin_actief() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' );
}

add_action( 'wp_head', function () {
	if ( wkp_seo_plugin_actief() ) {
		return;
	}
	$omschrijving = '';
	if ( is_front_page() ) {
		$omschrijving = wkp_instelling( 'wkp_held_intro' );
	} elseif ( is_singular( 'park' ) ) {
		$p            = wkp_park( get_the_ID() );
		$omschrijving = $p && ! empty( $p['samenvatting'] ) ? $p['samenvatting'] : '';
	} elseif ( is_singular() ) {
		$omschrijving = get_the_excerpt();
	} elseif ( is_tax( 'regio' ) ) {
		$omschrijving = wkp_regio_omschrijving( get_queried_object()->slug );
	}
	if ( function_exists( 'wkp_route' ) && wkp_route() ) {
		$omschrijving = wkp_route()['omschrijving'];
	}
	$omschrijving = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $omschrijving ) ) );
	if ( $omschrijving ) {
		echo '<meta name="description" content="' . esc_attr( $omschrijving ) . '">' . "\n";
	}
	wkp_deel_tags( $omschrijving );
	if ( is_front_page() ) {
		$gegevens = array(
			'@context' => 'https://schema.org',
			'@graph'   => array(
				array( '@type' => 'WebSite', '@id' => home_url( '/#site' ), 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ), 'inLanguage' => 'nl-NL', 'publisher' => array( '@id' => home_url( '/#redactie' ) ) ),
				array( '@type' => 'Organization', '@id' => home_url( '/#redactie' ), 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ), 'logo' => get_template_directory_uri() . '/assets/img/logo.png' ),
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $gegevens, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	}
	if ( is_singular( 'post' ) ) {
		$gegevens = array(
			'@context'         => 'https://schema.org',
			'@type'            => 'Article',
			'headline'         => get_the_title(),
			'datePublished'    => get_the_date( 'c' ),
			'dateModified'     => get_the_modified_date( 'c' ),
			'mainEntityOfPage' => get_permalink(),
			'author'           => array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ) ),
			'publisher'        => array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ) ),
		);
		if ( has_post_thumbnail() ) {
			$gegevens['image'] = get_the_post_thumbnail_url( null, 'full' );
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $gegevens, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	}
	if ( is_singular( 'park' ) ) {
		$p = wkp_park( get_the_ID() );
		if ( $p && 'volledig' === wkp_park_status( $p ) ) {
			$gegevens = array(
				'@context' => 'https://schema.org',
				'@type'    => 'LodgingBusiness',
				'name'     => $p['naam'],
				'address'  => array( '@type' => 'PostalAddress', 'addressLocality' => $p['plaats'], 'addressRegion' => wkp_provincie_naam( $p['provincie'] ), 'addressCountry' => 'NL' ),
				'url'      => get_permalink(),
			);
			if ( isset( $p['lat'], $p['lon'] ) ) {
				$gegevens['geo'] = array( '@type' => 'GeoCoordinates', 'latitude' => (float) $p['lat'], 'longitude' => (float) $p['lon'] );
			}
			echo '<script type="application/ld+json">' . wp_json_encode( $gegevens, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
		}
	}
}, 5 );
