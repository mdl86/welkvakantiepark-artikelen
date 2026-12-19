<?php
/**
 * Toplijsten (vakantieparken met een bepaalde voorziening, landelijk en per provincie)
 * en vergelijkingen tussen ketens. Alles komt uit de nagekeken parken; er staat niets in
 * dat niet ook op de parkpagina's staat.
 */

/* ---------- Definities ---------- */

/**
 * Lijsten: achtervoegsel => wens, kop, korte uitleg wat "past" betekent.
 * Landelijk adres: /vakantieparken-<achtervoegsel>/, per provincie: /vakantieparken/<provincie>/<achtervoegsel>/.
 */
function wkp_lijst_defs() {
	return array(
		'met-subtropisch-zwembad' => array( 'zwembad', 'Vakantieparken met subtropisch zwembad', 'met een subtropisch of overdekt zwembad', 'Een park staat op deze lijst als de eigen site van het park een subtropisch zwembad of een binnenzwembad noemt. Een buitenbad alleen telt niet mee.' ),
		'met-hond'                => array( 'hond', 'Vakantieparken waar je hond mee mag', 'waar je hond mee mag', 'Een park staat op deze lijst als honden er volgens het park welkom zijn, in alle of in een deel van de huisjes. Kijk bij het park voor het aantal honden en de kosten per nacht.' ),
		'met-peuterbad'           => array( 'peuters', 'Vakantieparken met peuterbad', 'met een peuterbad', 'Een park staat op deze lijst als het park een peuterbad of kinderbad noemt, binnen of buiten.' ),
		'in-het-bos'              => array( 'bos', 'Vakantieparken in het bos', 'in het bos', 'Een park staat op deze lijst als het volgens de eigen site in of direct aan het bos ligt.' ),
		'aan-zee'                 => array( 'zee', 'Vakantieparken aan zee', 'aan zee', 'Een park staat op deze lijst als het volgens de eigen site aan of vlak bij zee of strand ligt.' ),
		'met-wellness'            => array( 'wellness', 'Vakantieparken met wellness of sauna', 'met wellness of sauna', 'Een park staat op deze lijst als er volgens het park een wellness, spa of sauna op het park is. Een sauna alleen in sommige huisjes telt niet mee.' ),
		'met-veel-binnen'         => array( 'regen', 'Vakantieparken voor regenachtige dagen', 'met veel binnen te doen', 'Een park staat op deze lijst als het een overdekt zwembad of een binnenspeeltuin heeft, zodat je ook bij slecht weer iets te doen hebt.' ),
	);
}

/**
 * Ketens voor de vergelijkingen. sleutel => naam, test op een park.
 */
function wkp_keten_defs() {
	$domein = function ( $p ) {
		return preg_replace( '/^www\./', '', (string) wp_parse_url( isset( $p['website'] ) ? $p['website'] : '', PHP_URL_HOST ) );
	};
	return array(
		'center-parcs' => array( 'Center Parcs', function ( $p ) { return isset( $p['keten'] ) && 'Center Parcs' === $p['keten']; } ),
		'landal'       => array( 'Landal', function ( $p ) use ( $domein ) { return 'landal.nl' === $domein( $p ); } ),
		'roompot'      => array( 'Roompot', function ( $p ) use ( $domein ) { return 'roompot.nl' === $domein( $p ); } ),
		'europarcs'    => array( 'EuroParcs', function ( $p ) { return isset( $p['keten'] ) && 'EuroParcs' === $p['keten']; } ),
		'topparken'    => array( 'TopParken', function ( $p ) { return isset( $p['keten'] ) && 'TopParken' === $p['keten']; } ),
		'molecaten'    => array( 'Molecaten', function ( $p ) { return isset( $p['keten'] ) && 'Molecaten' === $p['keten']; } ),
		'dormio'       => array( 'Dormio', function ( $p ) { return isset( $p['keten'] ) && 'Dormio' === $p['keten']; } ),
	);
}

// Vergelijkingen die we aanbieden (in deze volgorde in de sitemap en de links).
function wkp_vergelijk_paren() {
	return array(
		array( 'center-parcs', 'landal' ),
		array( 'landal', 'roompot' ),
		array( 'landal', 'europarcs' ),
		array( 'center-parcs', 'europarcs' ),
		array( 'europarcs', 'topparken' ),
		array( 'landal', 'molecaten' ),
	);
}

/**
 * Wat heb je eraan? Eén zin per wens, voor het korte antwoord bovenaan een lijst.
 */
function wkp_lijst_voordeel( $wens ) {
	$z = array(
		'zwembad'  => 'Daar kun je ook bij slecht weer zwemmen.',
		'hond'     => 'Let bij het boeken op het huisje: vaak mag de hond alleen in een deel van de huisjes mee.',
		'peuters'  => 'Fijn met kleine kinderen: een ondiep bad waar ze veilig kunnen spetteren.',
		'bos'      => 'Je loopt of fietst zo vanaf je huisje het bos in.',
		'zee'      => 'Het strand ligt dichtbij.',
		'wellness' => 'Zo kun je een paar uur ontspannen zonder het park af te gaan.',
		'regen'    => 'Met een overdekt zwembad of een binnenspeeltuin is er ook bij regen genoeg te doen.',
	);
	return isset( $z[ $wens ] ) ? $z[ $wens ] : '';
}

const WKP_LIJST_MIN     = 3; // Zo veel nagekeken parken moet een landelijke lijst hebben voordat Google hem ziet.
const WKP_LIJST_MIN_PROV = 4; // En een lijst voor één provincie.
const WKP_VERGELIJK_MIN = 5; // Zo veel nagekeken parken per keten voor een vergelijking.

/* ---------- Gegevens ---------- */

function wkp_lijst_parken( $wens, $prov = '' ) {
	$uit = array();
	foreach ( wkp_parken( $prov ) as $r ) {
		if ( 'volledig' === wkp_park_status( $r['p'] ) && true === wkp_past( $r['p'], $wens ) ) {
			$uit[] = $r;
		}
	}
	return $uit;
}

/**
 * Tellingen voor alle lijsten, landelijk en per provincie. Een uur bewaard.
 * array( achtervoegsel => array( '' => n, '<prov>' => n, ... ) )
 */
function wkp_lijst_tellingen() {
	$uit = get_transient( 'wkp_lijsttellingen' );
	if ( is_array( $uit ) ) {
		return $uit;
	}
	$uit   = array();
	$defs  = wkp_lijst_defs();
	foreach ( $defs as $suf => $d ) {
		$uit[ $suf ] = array( '' => 0 );
	}
	foreach ( wkp_parken() as $r ) {
		if ( 'volledig' !== wkp_park_status( $r['p'] ) ) {
			continue;
		}
		$prov = isset( $r['p']['provincie'] ) ? $r['p']['provincie'] : '';
		$regs = wp_get_post_terms( $r['post']->ID, 'regio', array( 'fields' => 'slugs' ) );
		foreach ( $defs as $suf => $d ) {
			if ( true !== wkp_past( $r['p'], $d[0] ) ) {
				continue;
			}
			$uit[ $suf ]['']++;
			foreach ( is_array( $regs ) ? $regs : array( $prov ) as $slug ) {
				$uit[ $suf ][ $slug ] = isset( $uit[ $suf ][ $slug ] ) ? $uit[ $suf ][ $slug ] + 1 : 1;
			}
		}
	}
	set_transient( 'wkp_lijsttellingen', $uit, HOUR_IN_SECONDS );
	return $uit;
}

add_action( 'save_post_park', function () {
	delete_transient( 'wkp_lijsttellingen' );
	delete_transient( 'wkp_ketentellingen' );
} );

function wkp_lijst_aantal( $suf, $prov = '' ) {
	$t = wkp_lijst_tellingen();
	return isset( $t[ $suf ][ $prov ] ) ? (int) $t[ $suf ][ $prov ] : 0;
}

function wkp_lijst_min( $prov = '' ) {
	return $prov ? WKP_LIJST_MIN_PROV : WKP_LIJST_MIN;
}

function wkp_lijst_url( $suf, $prov = '' ) {
	return $prov ? home_url( '/vakantieparken/' . $prov . '/' . $suf . '/' ) : home_url( '/vakantieparken-' . $suf . '/' );
}

function wkp_keten_parken( $sleutel, $alleen_volledig = true ) {
	$defs = wkp_keten_defs();
	if ( ! isset( $defs[ $sleutel ] ) ) {
		return array();
	}
	$test = $defs[ $sleutel ][1];
	$uit  = array();
	foreach ( wkp_parken() as $r ) {
		if ( $test( $r['p'] ) && ( ! $alleen_volledig || 'volledig' === wkp_park_status( $r['p'] ) ) ) {
			$uit[] = $r;
		}
	}
	return $uit;
}

function wkp_keten_aantal( $sleutel ) {
	$t = get_transient( 'wkp_ketentellingen' );
	if ( ! is_array( $t ) ) {
		$t = array();
		foreach ( array_keys( wkp_keten_defs() ) as $k ) {
			$t[ $k ] = count( wkp_keten_parken( $k ) );
		}
		set_transient( 'wkp_ketentellingen', $t, HOUR_IN_SECONDS );
	}
	return isset( $t[ $sleutel ] ) ? (int) $t[ $sleutel ] : 0;
}

function wkp_vergelijk_slug( $a, $b ) {
	return $a . '-of-' . $b;
}

function wkp_vergelijk_url( $a, $b ) {
	return home_url( '/vergelijk/' . wkp_vergelijk_slug( $a, $b ) . '/' );
}

function wkp_vergelijk_klaar( $a, $b ) {
	return wkp_keten_aantal( $a ) >= WKP_VERGELIJK_MIN && wkp_keten_aantal( $b ) >= WKP_VERGELIJK_MIN;
}

/**
 * Samenvatting van een keten uit de nagekeken parken.
 */
function wkp_keten_samenvatting( $sleutel ) {
	$parken = wkp_keten_parken( $sleutel );
	$n      = count( $parken );
	$s      = array( 'n' => $n, 'totaal' => count( wkp_keten_parken( $sleutel, false ) ), 'prov' => array(), 'wens' => array(), 'hondkosten' => array(), 'aankomst' => array() );
	$s['bekend']     = array();
	$s['hond_deels'] = 0;
	foreach ( array( 'zwembad', 'hond', 'peuters', 'wellness', 'bos', 'zee' ) as $w ) {
		$s['wens'][ $w ]   = 0;
		$s['bekend'][ $w ] = 0;
	}
	foreach ( $parken as $r ) {
		$p = $r['p'];
		if ( ! empty( $p['provincie'] ) ) {
			$s['prov'][ $p['provincie'] ] = true;
		}
		if ( isset( $p['voorzieningen']['hond'] ) && 'deels' === $p['voorzieningen']['hond'] ) {
			$s['hond_deels']++;
		}
		foreach ( array_keys( $s['wens'] ) as $w ) {
			$past = wkp_past( $p, $w );
			if ( true === $past ) {
				$s['wens'][ $w ]++;
			}
			if ( null !== $past ) {
				$s['bekend'][ $w ]++;
			}
		}
		foreach ( (array) ( isset( $p['kosten'] ) ? $p['kosten'] : array() ) as $k ) {
			$wat = is_array( $k ) ? (string) reset( $k ) : '';
			$hoe = is_array( $k ) && count( $k ) > 1 ? (string) array_values( $k )[1] : '';
			if ( $hoe && preg_match( '/hond|huisdier/i', $wat . ' ' . $hoe ) && count( $s['hondkosten'] ) < 3 ) {
				$s['hondkosten'][ $hoe ] = $p['naam'];
			}
		}
		foreach ( (array) ( isset( $p['feiten'] ) ? $p['feiten'] : array() ) as $f ) {
			if ( is_array( $f ) && isset( $f[0], $f[1] ) && 'Aankomst' === $f[0] && count( $s['aankomst'] ) < 2 ) {
				$s['aankomst'][ (string) $f[1] ] = $p['naam'];
			}
		}
	}
	$s['prov'] = array_map( 'wkp_provincie_naam', array_keys( $s['prov'] ) );
	sort( $s['prov'] );
	return $s;
}

/* ---------- Adressen ---------- */

add_action( 'init', function () {
	$suf = implode( '|', array_map( 'preg_quote', array_keys( wkp_lijst_defs() ) ) );
	add_rewrite_rule( '^vakantieparken-(' . $suf . ')/?$', 'index.php?wkp_lijst=$matches[1]', 'top' );
	add_rewrite_rule( '^vakantieparken/([a-z-]+)/(' . $suf . ')/?$', 'index.php?wkp_lijst=$matches[2]&wkp_prov=$matches[1]', 'top' );
	add_rewrite_rule( '^vergelijk/([a-z-]+)-of-([a-z-]+)/?$', 'index.php?wkp_vgl_a=$matches[1]&wkp_vgl_b=$matches[2]', 'top' );
	// Nieuwe adressen: de regels één keer opnieuw opbouwen na een themawissel of update.
	if ( get_option( 'wkp_regels_versie' ) !== WKP_VERSIE ) {
		flush_rewrite_rules( false );
		update_option( 'wkp_regels_versie', WKP_VERSIE );
	}
}, 20 );

add_filter( 'query_vars', function ( $vars ) {
	return array_merge( $vars, array( 'wkp_lijst', 'wkp_prov', 'wkp_vgl_a', 'wkp_vgl_b' ) );
} );

/**
 * Gegevens van de huidige lijst- of vergelijkpagina, of null.
 */
function wkp_route() {
	static $route = false;
	if ( false !== $route ) {
		return $route;
	}
	$route = null;
	$suf   = get_query_var( 'wkp_lijst' );
	$a     = get_query_var( 'wkp_vgl_a' );
	if ( $suf ) {
		$defs = wkp_lijst_defs();
		$prov = (string) get_query_var( 'wkp_prov' );
		if ( isset( $defs[ $suf ] ) && ( '' === $prov || isset( wkp_provincies()[ $prov ] ) ) ) {
			$d      = $defs[ $suf ];
			$aantal = wkp_lijst_aantal( $suf, $prov );
			$titel  = $prov ? 'Vakantieparken ' . wkp_regio_in( $prov ) . ' ' . $d[2] : $d[1];
			$route  = array(
				'soort'        => 'lijst',
				'suf'          => $suf,
				'prov'         => $prov,
				'wens'         => $d[0],
				'titel'        => $titel,
				'aantal'       => $aantal,
				'index'        => $aantal >= wkp_lijst_min( $prov ),
				'url'          => wkp_lijst_url( $suf, $prov ),
				'omschrijving' => ( $aantal ? $aantal . ' nagekeken ' . ( 1 === $aantal ? 'park ' : 'parken ' ) : 'Vakantieparken ' ) . $d[2] . ( $prov ? ' ' . wkp_regio_in( $prov ) : ' in Nederland' ) . ', met feiten van de parken zelf: zwembad, hond, kinderen en bijkomende kosten.',
			);
		}
	} elseif ( $a ) {
		$b    = (string) get_query_var( 'wkp_vgl_b' );
		$defs = wkp_keten_defs();
		if ( isset( $defs[ $a ], $defs[ $b ] ) && $a !== $b ) {
			$route = array(
				'soort'        => 'vergelijk',
				'a'            => $a,
				'b'            => $b,
				'titel'        => $defs[ $a ][0] . ' of ' . $defs[ $b ][0] . ': de verschillen op een rij',
				'index'        => wkp_vergelijk_klaar( $a, $b ),
				'url'          => wkp_vergelijk_url( $a, $b ),
				'omschrijving' => $defs[ $a ][0] . ' en ' . $defs[ $b ][0] . ' naast elkaar: zwembad, hond, kinderen en kosten, op basis van de parken die we zelf hebben nagekeken.',
			);
		}
	}
	return $route;
}

add_action( 'template_redirect', function () {
	if ( ( get_query_var( 'wkp_lijst' ) || get_query_var( 'wkp_vgl_a' ) ) && ! wkp_route() ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
	} elseif ( wkp_route() ) {
		status_header( 200 );
		global $wp_query;
		$wp_query->is_404  = false;
		$wp_query->is_home = false;
	}
} );

add_filter( 'template_include', function ( $tpl ) {
	$r = wkp_route();
	if ( $r ) {
		$eigen = locate_template( 'lijst' === $r['soort'] ? 'lijst.php' : 'vergelijk.php' );
		return $eigen ? $eigen : $tpl;
	}
	return $tpl;
} );

add_filter( 'document_title_parts', function ( $delen ) {
	$r = wkp_route();
	if ( $r ) {
		$delen['title'] = 'lijst' === $r['soort'] && $r['aantal'] > 1 ? $r['titel'] . ': ' . $r['aantal'] . ' nagekeken parken' : $r['titel'];
	}
	return $delen;
}, 20 );

add_filter( 'wp_robots', function ( $robots ) {
	$r = wkp_route();
	if ( $r && ! $r['index'] ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['max-image-preview'] );
	}
	return $robots;
}, 20 );

add_action( 'wp_head', function () {
	$r = wkp_route();
	if ( $r && $r['index'] ) {
		echo '<link rel="canonical" href="' . esc_url( $r['url'] ) . '">' . "\n";
	}
}, 5 );

/* ---------- Sitemap ---------- */

add_action( 'init', function () {
	if ( ! function_exists( 'wp_register_sitemap_provider' ) || ! class_exists( 'WP_Sitemaps_Provider' ) ) {
		return;
	}
	if ( ! class_exists( 'WKP_Sitemap_Lijsten' ) ) {
		class WKP_Sitemap_Lijsten extends WP_Sitemaps_Provider {
			public function __construct() {
				$this->name        = 'lijsten';
				$this->object_type = 'lijsten';
			}
			public function get_url_list( $page_num, $object_subtype = '' ) {
				$uit = array();
				foreach ( wkp_lijst_tellingen() as $suf => $per ) {
					foreach ( $per as $prov => $n ) {
						if ( $n >= wkp_lijst_min( $prov ) && ( '' === $prov || isset( wkp_provincies()[ $prov ] ) ) ) {
							$uit[] = array( 'loc' => wkp_lijst_url( $suf, $prov ) );
						}
					}
				}
				foreach ( wkp_vergelijk_paren() as $paar ) {
					if ( wkp_vergelijk_klaar( $paar[0], $paar[1] ) ) {
						$uit[] = array( 'loc' => wkp_vergelijk_url( $paar[0], $paar[1] ) );
					}
				}
				return $uit;
			}
			public function get_max_num_pages( $object_subtype = '' ) {
				return 1;
			}
		}
	}
	wp_register_sitemap_provider( 'lijsten', new WKP_Sitemap_Lijsten() );
}, 30 );

/* ---------- Links naar de lijsten (voor regio- en homepagina) ---------- */

/**
 * Lijsten die klaar zijn, als array( url => label ). Met $prov: alleen die van die provincie.
 */
function wkp_lijst_links( $prov = '' ) {
	$uit = array();
	foreach ( wkp_lijst_defs() as $suf => $d ) {
		if ( wkp_lijst_aantal( $suf, $prov ) >= wkp_lijst_min( $prov ) ) {
			$uit[ wkp_lijst_url( $suf, $prov ) ] = $prov ? ucfirst( $d[2] ) : $d[1];
		}
	}
	return $uit;
}

function wkp_vergelijk_links() {
	$defs = wkp_keten_defs();
	$uit  = array();
	foreach ( wkp_vergelijk_paren() as $paar ) {
		if ( wkp_vergelijk_klaar( $paar[0], $paar[1] ) ) {
			$uit[ wkp_vergelijk_url( $paar[0], $paar[1] ) ] = $defs[ $paar[0] ][0] . ' of ' . $defs[ $paar[1] ][0] . '?';
		}
	}
	return $uit;
}
