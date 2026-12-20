<?php
/**
 * Parken: berichttype, regio's, gegevens en wat Google wel en niet mag zien.
 *
 * Elk park is een bericht van het type "park". De gegevens staan als JSON in de meta "_wkp_data"
 * (geplaatst door de plugin uit parken/<slug>.json in GitHub). Status "basis" = alleen naam, plaats en
 * website (niet in Google); status "volledig" = feiten nagekeken (wel in Google).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Provincies en regio's ---------- */

function wkp_provincies() {
	// slug => array( naam, kolom, rij ) voor de tegelkaart (5 kolommen, 6 rijen).
	return array(
		'waddeneilanden' => array( 'Waddeneilanden', '2 / 4', '1' ),
		'noord-holland'  => array( 'Noord-Holland', '1', '2 / 4' ),
		'friesland'      => array( 'Friesland', '2 / 4', '2' ),
		'groningen'      => array( 'Groningen', '4 / 6', '2' ),
		'flevoland'      => array( 'Flevoland', '2', '3' ),
		'drenthe'        => array( 'Drenthe', '3 / 6', '3' ),
		'utrecht'        => array( 'Utrecht', '2', '4' ),
		'overijssel'     => array( 'Overijssel', '3 / 6', '4' ),
		'zuid-holland'   => array( 'Zuid-Holland', '1', '4 / 6' ),
		'gelderland'     => array( 'Gelderland', '2 / 6', '5' ),
		'zeeland'        => array( 'Zeeland', '1', '6' ),
		'noord-brabant'  => array( 'Noord-Brabant', '2 / 5', '6' ),
		'limburg'        => array( 'Limburg', '5', '6' ),
	);
}

function wkp_provincie_naam( $slug ) {
	$p = wkp_provincies();
	return isset( $p[ $slug ] ) ? $p[ $slug ][0] : '';
}

function wkp_regio_tekst( $slug ) {
	$teksten = array(
		'drenthe'        => 'Bos, heide en fietsen. Veel parken met een subtropisch zwembad.',
		'zeeland'        => 'Strand, duinen en water. Veel parken vlak bij zee.',
		'gelderland'     => 'De Veluwe: bos, heide en wild. Veel rustige parken.',
		'noord-brabant'  => 'Bossen, vennen en de Efteling in de buurt.',
		'limburg'        => 'Heuvels, Zuid-Limburgse dorpjes en Valkenburg.',
		'overijssel'     => 'Sallandse Heuvelrug, Twente en rivieren.',
		'friesland'      => 'Meren, watersport en de Friese steden.',
		'groningen'      => 'Rust, ruimte en het Wad dichtbij.',
		'noord-holland'  => 'Duinen, strand en de Noordzeekust.',
		'zuid-holland'   => 'Strand, duinen en steden dichtbij.',
		'utrecht'        => 'De Utrechtse Heuvelrug: bos midden in het land.',
		'flevoland'      => 'Nieuw land aan het water, ruim en vlak.',
		'waddeneilanden' => 'Texel, Vlieland, Terschelling, Ameland en Schiermonnikoog.',
	);
	return isset( $teksten[ $slug ] ) ? $teksten[ $slug ] : '';
}

// "in Drenthe", maar "op de Waddeneilanden".
function wkp_regio_in( $slug ) {
	return 'waddeneilanden' === $slug ? 'op de Waddeneilanden' : 'in ' . wkp_provincie_naam( $slug );
}

function wkp_regio_link( $slug ) {
	$link = get_term_link( $slug, 'regio' );
	return is_wp_error( $link ) ? add_query_arg( 'regio', $slug, get_post_type_archive_link( 'park' ) ) : $link;
}

/* ---------- Wensen (keuzehulp en filters) ---------- */

function wkp_wensen() {
	// slug => array( label, icoon, korte tekst als het past, korte tekst als het niet past )
	return array(
		'zwembad'  => array( 'Zwembad', 'zwembad', 'Binnenzwembad', 'Geen binnenzwembad' ),
		'hond'     => array( 'Hond mee', 'hond', 'Hond welkom', 'Geen honden' ),
		'peuters'  => array( 'Peuters', 'peuters', 'Peuterbad', 'Geen peuterbad' ),
		'tieners'  => array( 'Tieners', 'tieners', 'Veel voor tieners', 'Weinig voor tieners' ),
		'bos'      => array( 'In het bos', 'bos', 'In het bos', '' ),
		'zee'      => array( 'Aan zee', 'zee', 'Bij zee', '' ),
		'wellness' => array( 'Wellness', 'wellness', 'Wellness of sauna', '' ),
		'regen'    => array( 'Ook bij regen', 'regen', 'Binnen te doen', '' ),
	);
}

/**
 * Past een park bij een wens? true, false of null (onbekend).
 */
function wkp_past( $p, $wens ) {
	$v = isset( $p['voorzieningen'] ) && is_array( $p['voorzieningen'] ) ? $p['voorzieningen'] : array();
	$w = function ( $k ) use ( $v ) {
		return array_key_exists( $k, $v ) ? $v[ $k ] : null;
	};
	switch ( $wens ) {
		case 'zwembad':
			$z = $w( 'zwembad' );
			return null === $z || 'onbekend' === $z ? null : in_array( $z, array( 'subtropisch', 'binnen' ), true );
		case 'hond':
			$h = $w( 'hond' );
			return null === $h || 'onbekend' === $h ? null : in_array( $h, array( 'ja', 'deels' ), true );
		case 'peuters':
			return $w( 'peuterbad' );
		case 'tieners':
			return $w( 'tieners' );
		case 'regen':
			$z = $w( 'zwembad' );
			if ( true === $w( 'binnenspeeltuin' ) || in_array( $z, array( 'subtropisch', 'binnen' ), true ) ) {
				return true;
			}
			return null === $w( 'binnenspeeltuin' ) ? null : false;
		default:
			return $w( $wens );
	}
}

/* ---------- Berichttype en regio ---------- */

add_action( 'init', function () {
	register_post_type( 'park', array(
		'labels'       => array(
			'name'          => 'Parken',
			'singular_name' => 'Park',
			'menu_name'     => 'Parken',
			'all_items'     => 'Alle parken',
			'edit_item'     => 'Park bewerken',
			'search_items'  => 'Parken zoeken',
		),
		'public'       => true,
		'has_archive'  => 'parken',
		'rewrite'      => array( 'slug' => 'park', 'with_front' => false ),
		'menu_icon'    => 'dashicons-palmtree',
		'supports'     => array( 'title', 'thumbnail', 'excerpt' ),
		'show_in_rest' => false,
	) );
	register_taxonomy( 'regio', 'park', array(
		'labels'            => array( 'name' => 'Regio\'s', 'singular_name' => 'Regio' ),
		'public'            => true,
		'hierarchical'      => false,
		'rewrite'           => array( 'slug' => 'vakantieparken', 'with_front' => false ),
		'show_admin_column' => true,
		'show_in_rest'      => false,
	) );
} );

/* ---------- Gegevens ---------- */

function wkp_park( $post_id ) {
	static $cache = array();
	if ( ! isset( $cache[ $post_id ] ) ) {
		$json              = get_post_meta( $post_id, '_wkp_data', true );
		$data              = $json ? json_decode( $json, true ) : null;
		$cache[ $post_id ] = is_array( $data ) ? $data : null;
	}
	return $cache[ $post_id ];
}

function wkp_park_status( $p ) {
	return ( is_array( $p ) && isset( $p['status'] ) && 'volledig' === $p['status'] && ! empty( $p['nagekeken'] ) ) ? 'volledig' : 'basis';
}

function wkp_park_sub( $p ) {
	$delen = array( wkp_provincie_naam( $p['provincie'] ), $p['plaats'] );
	if ( ! empty( $p['ligging'] ) ) {
		$delen[] = $p['ligging'];
	}
	return implode( ' · ', array_filter( $delen ) );
}

/**
 * Alle parken (eventueel in één regio), met hun gegevens. Volledige parken eerst, dan op naam.
 */
function wkp_parken( $regio = '' ) {
	$args = array(
		'post_type'      => 'park',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	);
	if ( $regio ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'regio', 'field' => 'slug', 'terms' => $regio ) );
	}
	$uit = array();
	foreach ( get_posts( $args ) as $post ) {
		$p = wkp_park( $post->ID );
		if ( $p ) {
			$uit[] = array( 'post' => $post, 'p' => $p );
		}
	}
	usort( $uit, function ( $a, $b ) {
		$sa = 'volledig' === wkp_park_status( $a['p'] ) ? 0 : 1;
		$sb = 'volledig' === wkp_park_status( $b['p'] ) ? 0 : 1;
		return $sa === $sb ? strcasecmp( $a['p']['naam'], $b['p']['naam'] ) : $sa - $sb;
	} );
	return $uit;
}

/**
 * Tellingen per regio, voor de tegelkaart: aantal parken en aantal met binnenzwembad.
 */
function wkp_tellingen() {
	$uit = get_transient( 'wkp_tellingen' );
	if ( is_array( $uit ) ) {
		return $uit;
	}
	$uit = array();
	foreach ( array_keys( wkp_provincies() ) as $slug ) {
		$uit[ $slug ] = array( 'parken' => 0, 'zwembad' => 0, 'volledig' => 0 );
	}
	foreach ( wkp_parken() as $rij ) {
		$p       = $rij['p'];
		$regio_s = wp_get_post_terms( $rij['post']->ID, 'regio', array( 'fields' => 'slugs' ) );
		foreach ( $regio_s as $slug ) {
			if ( ! isset( $uit[ $slug ] ) ) {
				continue;
			}
			$uit[ $slug ]['parken']++;
			if ( true === wkp_past( $p, 'zwembad' ) ) {
				$uit[ $slug ]['zwembad']++;
			}
			if ( 'volledig' === wkp_park_status( $p ) ) {
				$uit[ $slug ]['volledig']++;
			}
		}
	}
	set_transient( 'wkp_tellingen', $uit, HOUR_IN_SECONDS );
	return $uit;
}

add_action( 'save_post_park', function () {
	delete_transient( 'wkp_tellingen' );
} );

/* ---------- Wat Google ziet ---------- */

// Basisparken (nog niet nagekeken) en regio's met minder dan 3 nagekeken parken: niet in Google.
add_filter( 'wp_robots', function ( $robots ) {
	$weg = false;
	if ( is_singular( 'park' ) && 'volledig' !== wkp_park_status( wkp_park( get_queried_object_id() ) ) ) {
		$weg = true;
	} elseif ( is_tax( 'regio' ) ) {
		$t   = wkp_tellingen();
		$slug = get_queried_object()->slug;
		$weg = ! isset( $t[ $slug ] ) || $t[ $slug ]['volledig'] < 3;
	} elseif ( is_post_type_archive( 'park' ) && ( isset( $_GET['wens'] ) || isset( $_GET['regio'] ) ) ) {
		$weg = true;
	} elseif ( is_search() || is_404() || is_page( 'mijn-lijstje' ) ) {
		$weg = true;
	}
	if ( $weg ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['max-image-preview'] );
	}
	return $robots;
} );

// Sitemap: alleen volledige parken, en alleen regio's met minstens 3 daarvan.
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $type ) {
	if ( 'park' === $type ) {
		$args['meta_query'] = array( array( 'key' => '_wkp_status', 'value' => 'volledig' ) );
	}
	return $args;
}, 10, 2 );

add_filter( 'wp_sitemaps_taxonomies_query_args', function ( $args, $taxonomy ) {
	if ( 'regio' === $taxonomy ) {
		$goed = array();
		foreach ( wkp_tellingen() as $slug => $t ) {
			if ( $t['volledig'] >= 3 ) {
				$goed[] = $slug;
			}
		}
		$args['slug'] = $goed ? $goed : array( '-geen-' );
	}
	return $args;
}, 10, 2 );

add_filter( 'wp_sitemaps_taxonomies', function ( $taxonomies ) {
	unset( $taxonomies['post_tag'], $taxonomies['post_format'] );
	return $taxonomies;
} );

// Alle parken per regio op één pagina (de lijst filtert in de browser).
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && ( $q->is_tax( 'regio' ) || $q->is_post_type_archive( 'park' ) ) ) {
		$q->set( 'posts_per_page', -1 );
		$q->set( 'no_found_rows', true );
	}
} );

/* ---------- Gegevens voor de lijst in de browser ---------- */

/**
 * Compacte gegevens per park voor filters en sorteren (data-attributen).
 */
function wkp_park_kenmerken( $p ) {
	$uit = array();
	foreach ( array_keys( wkp_wensen() ) as $wens ) {
		$past = wkp_past( $p, $wens );
		$uit[ $wens ] = true === $past ? 1 : ( false === $past ? 0 : -1 );
	}
	return $uit;
}

/* ---------- Kleine regelingen ---------- */

// Zoeken vanaf de homepage met een regio: naar de nette regio-pagina, met de wensen erbij.
add_action( 'template_redirect', function () {
	if ( is_post_type_archive( 'park' ) && ! empty( $_GET['regio'] ) ) {
		$slug = sanitize_title( wp_unslash( $_GET['regio'] ) );
		if ( isset( wkp_provincies()[ $slug ] ) && term_exists( $slug, 'regio' ) ) {
			$doel = get_term_link( $slug, 'regio' );
			$wens = isset( $_GET['wens'] ) ? preg_replace( '/[^a-z,]/', '', strtolower( wp_unslash( $_GET['wens'] ) ) ) : '';
			wp_safe_redirect( $wens ? add_query_arg( 'wens', $wens, $doel ) : $doel, 302 );
			exit;
		}
	}
} );

add_filter( 'body_class', function ( $klassen ) {
	if ( is_singular( 'park' ) ) {
		$p = wkp_park( get_queried_object_id() );
		if ( $p && 'volledig' === wkp_park_status( $p ) && ( ! empty( $p['website'] ) || ( function_exists( 'wkp_laagste_prijs' ) && wkp_laagste_prijs( $p ) ) ) ) {
			$klassen[] = 'wkp-heeft-boekbalk';
		}
	}
	return $klassen;
} );

// Titel van de regio-pagina in het tabblad.
add_filter( 'document_title_parts', function ( $delen ) {
	if ( is_tax( 'regio' ) ) {
		$slug           = get_queried_object()->slug;
		$t              = wkp_tellingen();
		$n              = isset( $t[ $slug ] ) ? (int) $t[ $slug ]['parken'] : 0;
		$delen['title'] = 'Vakantieparken ' . wkp_regio_in( $slug ) . ( $n > 1 ? ': ' . $n . ' parken vergeleken' : '' );
	} elseif ( is_post_type_archive( 'park' ) ) {
		$delen['title'] = 'Alle vakantieparken in Nederland';
	} elseif ( is_singular( 'park' ) ) {
		$p = wkp_park( get_queried_object_id() );
		if ( $p ) {
			$delen['title'] = $p['naam'] . ( $p['plaats'] ? ' (' . $p['plaats'] . ')' : '' ) . ( 'volledig' === wkp_park_status( $p ) ? ': feiten, zwembad en kosten' : '' );
		}
	}
	return $delen;
} );

/* ---------- Sfeerbeelden (Pexels, in de mediabibliotheek als wkp-sfeer-<slug>) ---------- */

function wkp_sfeer_alt() {
	return array(
		'drenthe'        => 'Sfeerbeeld Drenthe: heide en dennenbos',
		'gelderland'     => 'Sfeerbeeld Gelderland: edelherten in het bos',
		'waddeneilanden' => 'Sfeerbeeld Waddeneilanden: rode vuurtoren in de duinen van Texel',
		'noord-holland'  => 'Sfeerbeeld Noord-Holland: groene molen aan het water',
		'friesland'      => 'Sfeerbeeld Friesland: boten aan het water',
		'groningen'      => 'Sfeerbeeld Groningen: oude molen',
		'flevoland'      => 'Sfeerbeeld Flevoland: dijk, weiland en water',
		'utrecht'        => 'Sfeerbeeld Utrecht: bospad in de herfst',
		'overijssel'     => 'Sfeerbeeld Overijssel: rietgedekte huizen aan het water in Giethoorn',
		'zuid-holland'   => 'Sfeerbeeld Zuid-Holland: molens van Kinderdijk',
		'noord-brabant'  => 'Sfeerbeeld Noord-Brabant: heide en bos',
		'limburg'        => 'Sfeerbeeld Limburg: heuvels met een dorp in de verte',
		'zeeland'        => 'Sfeerbeeld Zeeland: strandhuisjes in de duinen',
		'zwembad'        => 'Sfeerbeeld: glijbanen in een zwemparadijs',
	);
}

/** Alle sfeerbeelden in de mediabibliotheek: sleutel (deel na 'wkp-sfeer-') => bijlage-ID. */
function wkp_sfeer_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = get_transient( 'wkp_sfeer2' );
		if ( ! is_array( $ids ) ) {
			global $wpdb;
			$ids  = array();
			$rijen = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_name FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_name LIKE %s ORDER BY post_name", $wpdb->esc_like( 'wkp-sfeer-' ) . '%' ) );
			foreach ( $rijen as $r ) {
				$ids[ substr( $r->post_name, 10 ) ] = (int) $r->ID;
			}
			set_transient( 'wkp_sfeer2', $ids, 6 * HOUR_IN_SECONDS );
		}
	}
	return $ids;
}

/** Adres van een sfeerbeeld, of '' als het er (nog) niet is. */
function wkp_sfeerfoto( $slug, $maat = 'large' ) {
	$ids = wkp_sfeer_ids();
	if ( empty( $ids[ $slug ] ) ) {
		return '';
	}
	$url = wp_get_attachment_image_url( $ids[ $slug ], $maat );
	return $url ? $url : '';
}

/** Houdt per pagina bij welke sfeerbeelden al getoond zijn. */
function &wkp_sfeer_gebruikt() {
	static $g = array();
	return $g;
}

function wkp_sfeer_img( $slug, $maat = 'large', $laden = 'lazy' ) {
	$url = wkp_sfeerfoto( $slug, $maat );
	if ( ! $url ) {
		return '';
	}
	$g          = &wkp_sfeer_gebruikt();
	$g[ $slug ] = isset( $g[ $slug ] ) ? $g[ $slug ] + 1 : 1;
	$alt        = wkp_sfeer_alttekst( $slug );
	return '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="' . esc_attr( $laden ) . '" decoding="async">';
}

/** Beschrijving (alt-tekst) van een sfeerbeeld; daarin staat wat er op de foto te zien is. */
function wkp_sfeer_alttekst( $slug ) {
	static $alts = array();
	if ( ! isset( $alts[ $slug ] ) ) {
		$ids           = wkp_sfeer_ids();
		$alt           = isset( $ids[ $slug ] ) ? (string) get_post_meta( $ids[ $slug ], '_wp_attachment_image_alt', true ) : '';
		$vast          = wkp_sfeer_alt();
		$alts[ $slug ] = '' !== $alt ? $alt : ( isset( $vast[ $slug ] ) ? $vast[ $slug ] : '' );
	}
	return $alts[ $slug ];
}

/**
 * Kiest voor een provincie een sfeerbeeld dat op deze pagina nog niet staat; daarna algemene beelden.
 * Met $park erbij krijgt een park aan zee liefst een kustfoto en een park in het bos een bosfoto,
 * en een park aan zee nooit eerst een molen of een stadsgezicht.
 */
function wkp_sfeer_wissel( $prov, $park = null ) {
	$ids  = array_keys( wkp_sfeer_ids() );
	$eigen = array_values( array_filter( $ids, function ( $k ) use ( $prov ) {
		return (bool) preg_match( '/^' . preg_quote( $prov, '/' ) . '(-[0-9]+)?$/', $k );
	} ) );
	$alg  = array_values( array_filter( $ids, function ( $k ) {
		return 0 === strpos( $k, 'algemeen-' );
	} ) );
	$alle = array_merge( $eigen, $alg );
	if ( ! $alle ) {
		return '';
	}
	$v      = is_array( $park ) && isset( $park['voorzieningen'] ) ? (array) $park['voorzieningen'] : array();
	$patroon = '';
	if ( ! empty( $v['zee'] ) ) {
		$patroon = '/strand|zee\b|kust|duin|pier|branding|vuurtoren|golven/i';
	} elseif ( ! empty( $v['bos'] ) ) {
		$patroon = '/bos|heide|bomen|ven\b|woud|veluwe/i';
	}
	$g     = &wkp_sfeer_gebruikt();
	$score = array();
	foreach ( $alle as $i => $k ) {
		$past        = $patroon && preg_match( $patroon, wkp_sfeer_alttekst( $k ) ) ? 1 : 0;
		$keer        = isset( $g[ $k ] ) ? $g[ $k ] : 0;
		// Eerst wat past en nog niet getoond is, dan de rest die nog niet getoond is, dan wat het minst getoond is.
		$score[ $k ] = array( $keer - $past, $keer, $i );
	}
	usort( $alle, function ( $a, $b ) use ( $score ) {
		return $score[ $a ] <=> $score[ $b ];
	} );
	return $alle[0];
}

/**
 * Sfeerbeeld plus label voor een park in een lijst of tegel. $park is het park (array) of alleen de provincie.
 * Parken op een Waddeneiland krijgen een beeld van de eilanden, ook als ze bij Friesland of Noord-Holland horen.
 */
function wkp_sfeer_park_html( $park, $maat = 'medium_large' ) {
	$prov = is_array( $park ) ? ( isset( $park['provincie'] ) ? $park['provincie'] : '' ) : (string) $park;
	if ( is_array( $park ) && ! empty( $park['eiland'] ) && wkp_sfeerfoto( 'waddeneilanden' ) ) {
		$prov = 'waddeneilanden';
	}
	$k = wkp_sfeer_wissel( $prov, is_array( $park ) ? $park : null );
	if ( ! $k ) {
		return '';
	}
	$label = 0 === strpos( $k, 'algemeen-' ) ? 'Sfeerbeeld' : 'Sfeerbeeld ' . wkp_provincie_naam( $prov );
	return wkp_sfeer_img( $k, $maat ) . '<span class="wkp-sfeerlabel">' . esc_html( $label ) . '</span>';
}

add_action( 'add_attachment', function () {
	delete_transient( 'wkp_sfeer2' );
} );
add_action( 'attachment_updated', function () {
	delete_transient( 'wkp_sfeer2' );
} );

/** Sfeerbeeld voor een artikel zonder eigen foto, gekozen op de categorie. */
function wkp_artikel_sfeer( $cat ) {
	$bij = array(
		'zwembad'        => 'zwembad',
		'vakanties'      => 'zeeland',
		'met-kinderen'   => 'gelderland',
		'met-de-hond'    => 'utrecht',
		'geld-en-boeken' => 'overijssel',
	);
	$slug = ( $cat && isset( $bij[ $cat->slug ] ) ) ? $bij[ $cat->slug ] : 'drenthe';
	return wkp_sfeerfoto( $slug ) ? $slug : '';
}

/** Gidsen die bij een park passen: eerst op wat het park heeft (hond, zwembad, kinderen), daarna geld en vakanties. */
function wkp_gidsen_bij_park( $p, $max = 3 ) {
	$v     = isset( $p['voorzieningen'] ) && is_array( $p['voorzieningen'] ) ? $p['voorzieningen'] : array();
	$volg  = array();
	if ( isset( $v['hond'] ) && in_array( $v['hond'], array( 'ja', 'deels' ), true ) ) {
		$volg[] = 'met-de-hond';
	}
	if ( ! empty( $v['zwembad'] ) && 'geen' !== $v['zwembad'] ) {
		$volg[] = 'zwembad';
	}
	if ( ! empty( $v['peuterbad'] ) || ! empty( $v['binnenspeeltuin'] ) ) {
		$volg[] = 'met-kinderen';
	}
	$volg = array_merge( $volg, array( 'geld-en-boeken', 'vakanties' ) );
	$uit  = array();
	foreach ( $volg as $cat ) {
		foreach ( get_posts( array( 'category_name' => $cat, 'numberposts' => 2, 'post_status' => 'publish', 'fields' => 'ids', 'orderby' => 'date', 'order' => 'DESC' ) ) as $id ) {
			if ( ! in_array( $id, $uit, true ) ) {
				$uit[] = $id;
			}
			if ( count( $uit ) >= $max ) {
				return $uit;
			}
		}
	}
	return $uit;
}

/** Nagekeken parken die passen bij het onderwerp van een gids (voor onderaan een artikel). */
function wkp_parken_bij_gids( $cat, $max = 4 ) {
	$slug = $cat ? $cat->slug : '';
	$uit  = array();
	foreach ( wkp_parken() as $r ) {
		$p = $r['p'];
		if ( 'volledig' !== wkp_park_status( $p ) ) {
			continue;
		}
		$v  = isset( $p['voorzieningen'] ) && is_array( $p['voorzieningen'] ) ? $p['voorzieningen'] : array();
		$ok = true;
		if ( 'zwembad' === $slug ) {
			$ok = ! empty( $v['zwembad'] ) && in_array( $v['zwembad'], array( 'subtropisch', 'binnen' ), true ) && ! empty( $v['peuterbad'] );
		} elseif ( 'met-de-hond' === $slug ) {
			$ok = isset( $v['hond'] ) && in_array( $v['hond'], array( 'ja', 'deels' ), true );
		} elseif ( 'met-kinderen' === $slug ) {
			$ok = ! empty( $v['peuterbad'] ) || ! empty( $v['binnenspeeltuin'] );
		}
		if ( $ok ) {
			$uit[] = $r;
		}
	}
	usort( $uit, function ( $a, $b ) {
		return strcmp( (string) $b['p']['nagekeken'], (string) $a['p']['nagekeken'] );
	} );
	return array_slice( $uit, 0, $max );
}

/** Korte inleiding per provincie (algemene ligging en natuur; geen prijzen of cijfers). */
function wkp_regio_intro( $slug ) {
	$t = array(
		'drenthe'        => 'Drenthe is de provincie van bos, heide en hunebedden. Veel parken liggen in of vlak bij het bos, bijvoorbeeld op de Hondsrug (een UNESCO Geopark) of rond Nationaal Park Dwingelderveld. Je fietst en wandelt hier vanaf je huisje, en voor regenachtige dagen hebben verschillende grote parken een overdekt zwembad.',
		'gelderland'     => 'In Gelderland ligt de Veluwe, een van de grootste natuurgebieden van Nederland, met bos, heide en zandverstuivingen. De meeste parken liggen daar, maar ook in de Achterhoek en langs de grote rivieren vind je parken. Fijn voor wie wil wandelen, fietsen of wild wil zien.',
		'waddeneilanden' => 'Op de Waddeneilanden (Texel, Vlieland, Terschelling, Ameland en Schiermonnikoog) heb je strand, duinen en de Waddenzee. Je gaat er met de boot heen; Vlieland en Schiermonnikoog zijn grotendeels autovrij voor bezoekers. Reken bij je planning dus ook de overtocht mee.',
		'noord-holland'  => 'Noord-Holland heeft een lange Noordzeekust met brede stranden en duinen, van Zandvoort tot Callantsoog en verder naar het noorden. Daarnaast liggen er parken aan het IJsselmeer en Markermeer. Handig als je strand wilt combineren met een dagje Amsterdam.',
		'friesland'      => 'Friesland is waterland: meren, kanalen en de Elfsteden. Veel parken liggen aan of vlak bij het water, ideaal voor zeilen, suppen en varen. In het oosten vind je ook bos en heide, en in het noorden de Waddenkust.',
		'groningen'      => 'Groningen staat voor rust en ruimte, met wierdedorpen, weidse polders en de Waddenkust. Rond het Lauwersmeer (een nationaal park op de grens met Friesland) liggen parken in een waterrijke natuur. De stad Groningen is vanuit de meeste parken goed te bereiken.',
		'flevoland'      => 'Flevoland is de jongste provincie van Nederland, gewonnen op het water. Parken liggen vaak aan het Veluwemeer, Gooimeer of IJsselmeer, met strandjes en watersport. Walibi Holland bij Biddinghuizen is een bekend uitje in de buurt.',
		'utrecht'        => 'In de provincie Utrecht liggen de meeste parken op de Utrechtse Heuvelrug, een nationaal park met bos, heide en landgoederen. Je wandelt en fietst er langs kastelen en buitenplaatsen. De stad Utrecht en Amersfoort liggen dichtbij.',
		'overijssel'     => 'Overijssel heeft veel gezichten: het Vechtdal, de Sallandse Heuvelrug (een nationaal park), Twente en het waterdorp Giethoorn. Parken liggen hier vaak in een groene, glooiende omgeving met fietsroutes en riviertjes.',
		'zuid-holland'   => 'Zuid-Holland combineert duinen en strand aan de Noordzee met de bollenstreek en grote steden. Parken liggen onder meer bij Noordwijk en Katwijk en op de Zuid-Hollandse eilanden, zoals Voorne. In het voorjaar kleuren de bollenvelden het landschap.',
		'noord-brabant'  => 'Noord-Brabant heeft veel bos en heide, zoals in de Kempen en bij de Loonse en Drunense Duinen (een nationaal park). Hier liggen ook populaire uitjes als de Efteling en Safaripark Beekse Bergen, met eigen vakantieparken. Een provincie voor gezinnen.',
		'limburg'        => 'Limburg heeft twee kanten: het heuvelland van Zuid-Limburg met Valkenburg en kleine dorpjes, en in het noorden de Maas met Nationaal Park De Maasduinen. Parken liggen vaak in het bos of tussen de heuvels. Maastricht en de grens met België en Duitsland zijn dichtbij.',
		'zeeland'        => 'Zeeland is de provincie van zee, strand en dijken. Parken liggen aan de Noordzeekust, aan het Veerse Meer of de Grevelingen, of bij de Oosterschelde, een nationaal park. Veel parken liggen op loop- of fietsafstand van het strand.',
	);
	if ( ! isset( $t[ $slug ] ) ) {
		return '';
	}
	$gids = get_page_by_path( 'schoolvakanties-2027', OBJECT, 'post' );
	$link = $gids && 'publish' === $gids->post_status ? ' Wanneer jouw regio vakantie heeft, staat in <a href="' . esc_url( get_permalink( $gids ) ) . '">Schoolvakanties 2027</a>.' : '';
	return '<p>' . esc_html( $t[ $slug ] ) . $link . '</p>';
}
