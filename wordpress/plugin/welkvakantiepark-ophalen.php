<?php
/**
 * Plugin Name: Welk vakantiepark – parken en artikelen ophalen
 * Description: Houdt de beheerder buiten beeld (geen auteurspagina, geen gebruikerslijst) en haalt parken en artikelen op uit de GitHub-map mdl86/welkvakantiepark-artikelen. Leest alleen uit die ene map, laat alleen tekst door en controleert elke link.
 * Version: 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WKP_BRON_BASIS' ) ) {
	define( 'WKP_BRON_BASIS', 'https://raw.githubusercontent.com/mdl86/welkvakantiepark-artikelen/main/' );
}

/* ---------- Planning: elk uur kijken ---------- */

register_activation_hook( __FILE__, function () {
	if ( ! wp_next_scheduled( 'wkp_ophalen_uur' ) ) {
		wp_schedule_event( time() + 60, 'hourly', 'wkp_ophalen_uur' );
	}
} );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'wkp_ophalen_uur' );
} );
add_action( 'wkp_ophalen_uur', 'wkp_ophalen_uitvoeren' );

// Seintje van buitenaf (na een push): hooguit eens per twee minuten.
add_action( 'rest_api_init', function () {
	register_rest_route( 'welkvakantiepark/v1', '/ophalen', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			if ( get_transient( 'wkp_ophalen_rem' ) ) {
				return array( 'status' => 'te snel na de vorige keer' );
			}
			set_transient( 'wkp_ophalen_rem', 1, 2 * MINUTE_IN_SECONDS );
			$uit = wkp_ophalen_uitvoeren();
			return array( 'status' => 'klaar', 'nieuw' => count( $uit['nieuw'] ), 'bijgewerkt' => count( $uit['bijgewerkt'] ) );
		},
	) );
} );

function wkp_ophalen_json( $pad ) {
	$antwoord = wp_remote_get( WKP_BRON_BASIS . $pad, array( 'timeout' => 20, 'redirection' => 0 ) );
	if ( is_wp_error( $antwoord ) || 200 !== wp_remote_retrieve_response_code( $antwoord ) ) {
		return null;
	}
	$tekst = wp_remote_retrieve_body( $antwoord );
	if ( strlen( $tekst ) > 2000000 ) {
		return null;
	}
	$gegevens = json_decode( $tekst, true );
	return is_array( $gegevens ) ? $gegevens : null;
}

function wkp_ophalen_bestaand( $slug, $type ) {
	$gevonden = get_posts( array(
		'name'        => $slug,
		'post_type'   => $type,
		'post_status' => array( 'publish', 'draft', 'pending', 'future', 'private', 'trash' ),
		'numberposts' => 1,
	) );
	if ( $gevonden ) {
		return $gevonden[0];
	}
	$weg = get_posts( array( 'name' => $slug . '__trashed', 'post_type' => $type, 'post_status' => 'trash', 'numberposts' => 1 ) );
	return $weg ? $weg[0] : null;
}

function wkp_beheerder() {
	$b = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID' ) );
	return $b ? (int) $b[0] : 0;
}

function wkp_ophalen_uitvoeren() {
	$uit = array( 'nieuw' => array(), 'bijgewerkt' => array(), 'fouten' => array() );
	wkp_ophalen_banners();
	wkp_ophalen_parken( $uit );
	wkp_ophalen_artikelen( $uit );
	update_option( 'wkp_ophalen_laatst', array( 'tijd' => time(), 'uit' => $uit ), false );
	return $uit;
}

/* ---------- Parken ---------- */

function wkp_url_ok( $url ) {
	return is_string( $url ) && preg_match( '#^https://[a-z0-9-]+(\.[a-z0-9-]+)+(/[A-Za-z0-9/._~%!$&\'()*+,;=:@?\#-]*)?$#', $url );
}

function wkp_affiliatelink_ok( $url ) {
	return is_string( $url ) && preg_match( '#^https://[a-z0-9-]+(\.[a-z0-9-]+)+/c/\?[A-Za-z0-9=&%._~-]+$#', $url );
}

/**
 * Maakt een parkbestand schoon. Geeft null terug als iets wezenlijks ontbreekt.
 */
function wkp_park_schoon( $a, $slug ) {
	$tekst = function ( $v, $max = 400 ) {
		return mb_substr( sanitize_text_field( (string) $v ), 0, $max );
	};
	if ( empty( $a['naam'] ) || empty( $a['provincie'] ) || ( isset( $a['slug'] ) && $a['slug'] !== $slug ) ) {
		return null;
	}
	$provincies = function_exists( 'wkp_provincies' ) ? wkp_provincies() : array();
	$prov       = sanitize_title( $a['provincie'] );
	if ( ! isset( $provincies[ $prov ] ) || 'waddeneilanden' === $prov ) {
		return null;
	}
	$p = array(
		'slug'      => $slug,
		'naam'      => $tekst( $a['naam'], 120 ),
		'plaats'    => isset( $a['plaats'] ) ? $tekst( $a['plaats'], 80 ) : '',
		'provincie' => $prov,
		'eiland'    => ! empty( $a['eiland'] ),
		'keten'     => isset( $a['keten'] ) ? $tekst( $a['keten'], 80 ) : '',
		'ligging'   => isset( $a['ligging'] ) ? $tekst( $a['ligging'], 80 ) : '',
		'website'   => ( isset( $a['website'] ) && wkp_url_ok( $a['website'] ) ) ? esc_url_raw( $a['website'] ) : '',
		'status'    => ( isset( $a['status'] ) && 'volledig' === $a['status'] ) ? 'volledig' : 'basis',
		'nagekeken' => ( isset( $a['nagekeken'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $a['nagekeken'] ) ) ? $a['nagekeken'] : '',
	);
	if ( isset( $a['lat'], $a['lon'] ) && is_numeric( $a['lat'] ) && is_numeric( $a['lon'] )
		&& (float) $a['lat'] > 50.6 && (float) $a['lat'] < 53.7 && (float) $a['lon'] > 3.2 && (float) $a['lon'] < 7.3 ) {
		$p['lat'] = round( (float) $a['lat'], 5 );
		$p['lon'] = round( (float) $a['lon'], 5 );
	}
	foreach ( array( 'samenvatting' => 400, 'kosten_toelichting' => 300, 'beeld_bron' => 160 ) as $veld => $max ) {
		if ( ! empty( $a[ $veld ] ) ) {
			$p[ $veld ] = $tekst( $a[ $veld ], $max );
		}
	}
	// Voorzieningen: alleen bekende sleutels en waarden.
	$v_toegestaan = array(
		'zwembad' => array( 'subtropisch', 'binnen', 'buiten', 'geen', 'onbekend' ),
		'hond'    => array( 'ja', 'deels', 'nee', 'onbekend' ),
	);
	$p['voorzieningen'] = array();
	if ( isset( $a['voorzieningen'] ) && is_array( $a['voorzieningen'] ) ) {
		foreach ( $a['voorzieningen'] as $k => $v ) {
			$k = sanitize_key( $k );
			if ( isset( $v_toegestaan[ $k ] ) ) {
				if ( in_array( $v, $v_toegestaan[ $k ], true ) ) {
					$p['voorzieningen'][ $k ] = $v;
				}
			} elseif ( in_array( $k, array( 'peuterbad', 'glijbaan', 'bos', 'zee', 'water', 'wellness', 'binnenspeeltuin', 'restaurant', 'supermarkt', 'tieners' ), true ) && is_bool( $v ) ) {
				$p['voorzieningen'][ $k ] = $v;
			}
		}
	}
	// Lijsten van paren: feiten [wat, waarde, toon?] en kosten [wat, bedrag].
	foreach ( array( 'feiten' => 30, 'kosten' => 15, 'huisjes' => 6, 'afstanden' => 8 ) as $veld => $max ) {
		if ( isset( $a[ $veld ] ) && is_array( $a[ $veld ] ) ) {
			$p[ $veld ] = array();
			foreach ( array_slice( $a[ $veld ], 0, $max ) as $r ) {
				if ( is_array( $r ) && count( $r ) >= 2 ) {
					$rij = array( $tekst( $r[0], 80 ), $tekst( $r[1], 240 ) );
					if ( isset( $r[2] ) && 'nee' === $r[2] ) {
						$rij[] = 'nee';
					}
					$p[ $veld ][] = $rij;
				}
			}
		}
	}
	if ( isset( $a['geschikt'] ) && is_array( $a['geschikt'] ) ) {
		$p['geschikt'] = array();
		foreach ( array_slice( $a['geschikt'], 0, 6 ) as $g ) {
			if ( is_array( $g ) && ! empty( $g['voor'] ) && ! empty( $g['oordeel'] ) ) {
				$p['geschikt'][] = array(
					'voor'    => $tekst( $g['voor'], 30 ),
					'oordeel' => $tekst( $g['oordeel'], 40 ),
					'uitleg'  => isset( $g['uitleg'] ) ? $tekst( $g['uitleg'], 120 ) : '',
					'toon'    => ( isset( $g['toon'] ) && in_array( $g['toon'], array( 'goed', 'matig', 'nee' ), true ) ) ? $g['toon'] : 'goed',
				);
			}
		}
	}
	if ( isset( $a['secties'] ) && is_array( $a['secties'] ) ) {
		$p['secties'] = array();
		foreach ( array_slice( $a['secties'], 0, 8 ) as $s ) {
			if ( is_array( $s ) && ! empty( $s['titel'] ) && ! empty( $s['tekst'] ) ) {
				$p['secties'][] = array(
					'titel' => $tekst( $s['titel'], 80 ),
					'anker' => sanitize_title( isset( $s['anker'] ) ? $s['anker'] : $s['titel'] ),
					'tekst' => wp_kses_post( mb_substr( (string) $s['tekst'], 0, 6000 ) ),
				);
			}
		}
	}
	if ( isset( $a['bronnen'] ) && is_array( $a['bronnen'] ) ) {
		$p['bronnen'] = array();
		foreach ( array_slice( $a['bronnen'], 0, 15 ) as $b ) {
			if ( is_array( $b ) && ! empty( $b['url'] ) && wkp_url_ok( $b['url'] ) ) {
				$p['bronnen'][] = array(
					'naam'    => isset( $b['naam'] ) ? $tekst( $b['naam'], 120 ) : '',
					'url'     => esc_url_raw( $b['url'] ),
					'bekeken' => ( isset( $b['bekeken'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $b['bekeken'] ) ) ? $b['bekeken'] : '',
				);
			}
		}
	}
	// Aanbieders met prijs: alleen affiliatelinks (de robot zet ze uit de productfeeds van Daisycon).
	if ( isset( $a['aanbieders'] ) && is_array( $a['aanbieders'] ) ) {
		$p['aanbieders'] = array();
		foreach ( array_slice( $a['aanbieders'], 0, 6 ) as $r ) {
			if ( is_array( $r ) && ! empty( $r['winkel'] ) && isset( $r['prijs'] ) && ! empty( $r['link'] ) && wkp_affiliatelink_ok( $r['link'] )
				&& isset( $r['datum'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $r['datum'] ) ) {
				$p['aanbieders'][] = array(
					'winkel' => $tekst( $r['winkel'], 60 ),
					'prijs'  => $tekst( $r['prijs'], 20 ),
					'wat'    => isset( $r['wat'] ) ? $tekst( $r['wat'], 80 ) : '',
					'link'   => $r['link'],
					'datum'  => $r['datum'],
				);
			}
		}
	}
	if ( 'volledig' === $p['status'] && ( ! $p['nagekeken'] || empty( $p['feiten'] ) || empty( $p['bronnen'] ) ) ) {
		$p['status'] = 'basis'; // Zonder datum, feiten en bronnen niet als nagekeken tonen.
	}
	return $p;
}

function wkp_ophalen_parken( &$uit ) {
	$index = wkp_ophalen_json( 'parken/index.json' );
	if ( null === $index ) {
		$uit['fouten'][] = 'parkenlijst niet bereikbaar';
		return;
	}
	$auteur = wkp_beheerder();
	$gedaan = 0;
	foreach ( $index as $regel ) {
		if ( $gedaan >= 40 || ! is_array( $regel ) || empty( $regel['slug'] ) ) {
			continue;
		}
		$slug = (string) $regel['slug'];
		if ( ! preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug ) || strlen( $slug ) > 80 ) {
			continue;
		}
		$versie   = isset( $regel['versie'] ) ? (int) $regel['versie'] : 1;
		$bestaand = wkp_ophalen_bestaand( $slug, 'park' );
		if ( $bestaand ) {
			$huidige = (int) get_post_meta( $bestaand->ID, '_wkp_versie', true );
			if ( 'trash' === $bestaand->post_status || ! $huidige || $versie <= $huidige ) {
				continue;
			}
		}
		$a = wkp_ophalen_json( 'parken/' . $slug . '.json' );
		$p = is_array( $a ) ? wkp_park_schoon( $a, $slug ) : null;
		if ( ! $p ) {
			$uit['fouten'][] = 'park ' . $slug . ': bestand ontbreekt of is onvolledig';
			continue;
		}
		$gedaan++;
		$bericht = array(
			'post_type'    => 'park',
			'post_title'   => $p['naam'],
			'post_excerpt' => isset( $p['samenvatting'] ) ? $p['samenvatting'] : '',
		);
		if ( $bestaand ) {
			$bericht['ID'] = $bestaand->ID;
			$id            = wp_update_post( $bericht, true );
		} else {
			$bericht['post_name']   = $slug;
			$bericht['post_status'] = 'publish';
			$bericht['post_author'] = $auteur;
			$id                     = wp_insert_post( $bericht, true );
		}
		if ( is_wp_error( $id ) ) {
			$uit['fouten'][] = 'park ' . $slug . ': ' . $id->get_error_message();
			continue;
		}
		update_post_meta( $id, '_wkp_data', wp_slash( wp_json_encode( $p, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
		update_post_meta( $id, '_wkp_status', $p['status'] );
		update_post_meta( $id, '_wkp_versie', $versie );
		$regios = array( $p['provincie'] );
		if ( $p['eiland'] ) {
			$regios[] = 'waddeneilanden';
		}
		wp_set_object_terms( $id, $regios, 'regio' );
		$uit[ $bestaand ? 'bijgewerkt' : 'nieuw' ][] = 'park ' . $slug;
		if ( ! empty( $a['beeld'] ) && get_post_meta( $id, '_wkp_beeld_bron', true ) !== $a['beeld'] ) {
			$fout = wkp_ophalen_beeld( $id, (string) $a['beeld'], isset( $a['beeld_alt'] ) ? (string) $a['beeld_alt'] : '' );
			if ( $fout ) {
				$uit['fouten'][] = 'park ' . $slug . ': foto niet geplaatst (' . $fout . ')';
			}
		}
	}
	delete_transient( 'wkp_tellingen' );
}

/* ---------- Artikelen (gidsen) ---------- */

function wkp_ophalen_artikelen( &$uit ) {
	$index = wkp_ophalen_json( 'index.json' );
	if ( null === $index ) {
		return; // Nog geen artikelen.
	}
	$auteur = wkp_beheerder();
	$gedaan = 0;
	foreach ( $index as $regel ) {
		if ( $gedaan >= 5 || ! is_array( $regel ) || empty( $regel['slug'] ) ) {
			continue;
		}
		$slug = (string) $regel['slug'];
		if ( ! preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug ) || strlen( $slug ) > 80 ) {
			continue;
		}
		$versie   = isset( $regel['versie'] ) ? (int) $regel['versie'] : 1;
		$bestaand = wkp_ophalen_bestaand( $slug, 'post' );
		if ( $bestaand ) {
			$huidige = (int) get_post_meta( $bestaand->ID, '_wkp_versie', true );
			if ( 'trash' === $bestaand->post_status || ! $huidige || $versie <= $huidige ) {
				continue;
			}
		}
		$a = wkp_ophalen_json( 'artikelen/' . $slug . '.json' );
		if ( ! $a || empty( $a['titel'] ) || empty( $a['inhoud'] ) || empty( $a['categorie'] ) || ( isset( $a['slug'] ) && $a['slug'] !== $slug ) ) {
			$uit['fouten'][] = $slug . ': bestand ontbreekt of is onvolledig';
			continue;
		}
		$categorie = get_term_by( 'slug', sanitize_title( $a['categorie'] ), 'category' );
		if ( ! $categorie ) {
			$uit['fouten'][] = $slug . ': onbekende categorie';
			continue;
		}
		$bericht = array(
			'post_type'     => 'post',
			'post_title'    => sanitize_text_field( $a['titel'] ),
			'post_excerpt'  => sanitize_textarea_field( isset( $a['samenvatting'] ) ? $a['samenvatting'] : '' ),
			'post_content'  => wp_slash( wp_kses_post( (string) $a['inhoud'] ) ),
			'post_category' => array( (int) $categorie->term_id ),
		);
		$gedaan++;
		if ( $bestaand ) {
			$bericht['ID'] = $bestaand->ID;
			$id            = wp_update_post( $bericht, true );
		} else {
			$bericht['post_name']   = $slug;
			$bericht['post_status'] = ( isset( $a['status'] ) && 'draft' === $a['status'] ) ? 'draft' : 'publish';
			$bericht['post_author'] = $auteur;
			$id                     = wp_insert_post( $bericht, true );
		}
		if ( is_wp_error( $id ) ) {
			$uit['fouten'][] = $slug . ': ' . $id->get_error_message();
			continue;
		}
		update_post_meta( $id, '_wkp_versie', $versie );
		$uit[ $bestaand ? 'bijgewerkt' : 'nieuw' ][] = $slug;
		if ( ! empty( $a['beeld'] ) && get_post_meta( $id, '_wkp_beeld_bron', true ) !== $a['beeld'] ) {
			$fout = wkp_ophalen_beeld( $id, (string) $a['beeld'], isset( $a['beeld_alt'] ) ? (string) $a['beeld_alt'] : '' );
			if ( $fout ) {
				$uit['fouten'][] = $slug . ': foto niet geplaatst (' . $fout . ')';
			}
		}
	}
}

/* ---------- Foto's: alleen van Pexels, Pixabay of het beeldmateriaal van Daisycon ---------- */

function wkp_ophalen_beeld( $post_id, $url, $alt ) {
	if ( ! preg_match( '#^https://images\.pexels\.com/photos/[0-9]+/[A-Za-z0-9_-]+\.(jpe?g|png)(\?[A-Za-z0-9=&%._-]*)?$#', $url )
		&& ! preg_match( '#^https://pixabay\.com/get/[A-Za-z0-9_-]+\.(jpe?g|png)$#', $url )
		&& ! preg_match( '#^https://static-dscn\.net/[A-Za-z0-9/._-]+\.(jpe?g|png|webp)$#', $url ) ) {
		return 'adres niet toegestaan';
	}
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$alt  = sanitize_text_field( $alt );
	$foto = media_sideload_image( $url, $post_id, $alt ? $alt : null, 'id' );
	if ( is_wp_error( $foto ) || ! $foto ) {
		return is_wp_error( $foto ) ? $foto->get_error_message() : 'ophalen mislukt';
	}
	if ( $alt ) {
		update_post_meta( $foto, '_wp_attachment_image_alt', $alt );
	}
	set_post_thumbnail( $post_id, $foto );
	update_post_meta( $post_id, '_wkp_beeld_bron', $url );
	return '';
}

/* ---------- Prijzen en aanbieders (voor het thema) ---------- */

function wkp_prijs_getal( $prijs ) {
	return (float) str_replace( array( '.', ',' ), array( '', '.' ), preg_replace( '/[^0-9.,]/', '', (string) $prijs ) );
}

function wkp_aanbieders( $p ) {
	$lijst = ( is_array( $p ) && ! empty( $p['aanbieders'] ) ) ? $p['aanbieders'] : array();
	$lijst = array_values( array_filter( $lijst, function ( $a ) {
		return wkp_prijs_getal( $a['prijs'] ) > 0 && wkp_affiliatelink_ok( $a['link'] );
	} ) );
	usort( $lijst, function ( $a, $b ) {
		return wkp_prijs_getal( $a['prijs'] ) <=> wkp_prijs_getal( $b['prijs'] );
	} );
	return $lijst;
}

function wkp_laagste_prijs( $p ) {
	$lijst = wkp_aanbieders( $p );
	return $lijst ? $lijst[0] : null;
}

/* ---------- Banners van Daisycon (banners.json, elke nacht bijgewerkt door de robot) ---------- */

function wkp_ophalen_banners() {
	$lijst = wkp_ophalen_json( 'banners.json' );
	if ( null === $lijst ) {
		return;
	}
	$goed = array();
	foreach ( $lijst as $b ) {
		if ( ! is_array( $b ) || empty( $b['link'] ) || empty( $b['beeld'] ) ) {
			continue;
		}
		$br = isset( $b['breedte'] ) ? (int) $b['breedte'] : 0;
		$ho = isset( $b['hoogte'] ) ? (int) $b['hoogte'] : 0;
		if ( ! wkp_affiliatelink_ok( (string) $b['link'] ) || ! preg_match( '#^https://static-dscn\.net/[A-Za-z0-9/?=&%._~-]+$#', (string) $b['beeld'] )
			|| $br < 250 || $br > 1400 || $ho < 30 || $ho > 620 ) {
			continue;
		}
		$vorm = isset( $b['vorm'] ) && in_array( $b['vorm'], array( 'breed', 'blok' ), true ) ? $b['vorm'] : '';
		if ( '' === $vorm ) {
			continue;
		}
		$goed[] = array(
			'vorm'      => $vorm,
			'link'      => (string) $b['link'],
			'beeld'     => (string) $b['beeld'],
			'breedte'   => $br,
			'hoogte'    => $ho,
			'programma' => sanitize_text_field( isset( $b['programma'] ) ? $b['programma'] : '' ),
			'gewicht'   => isset( $b['gewicht'] ) ? max( 1, min( 5, (int) $b['gewicht'] ) ) : 1,
		);
		if ( count( $goed ) >= 40 ) {
			break;
		}
	}
	update_option( 'wkp_banners', $goed, false );
}

function wkp_banner( $vorm, $plek ) {
	$lijst = get_option( 'wkp_banners' );
	if ( ! is_array( $lijst ) ) {
		return null;
	}
	$rij = array();
	foreach ( $lijst as $b ) {
		if ( $b['vorm'] === $vorm ) {
			$rij = array_merge( $rij, array_fill( 0, $b['gewicht'], $b ) );
		}
	}
	if ( ! $rij ) {
		return null;
	}
	$plek = preg_replace( '/[^a-z0-9-]/', '', strtolower( (string) $plek ) );
	$b    = $rij[ ( (int) wp_date( 'z' ) + crc32( $plek ) % 97 ) % count( $rij ) ];
	$b['link'] = preg_match( '/[?&]ws=/', $b['link'] ) ? preg_replace( '/([?&]ws=)[^&]*/', '${1}' . $plek, $b['link'] ) : $b['link'] . '&ws=' . $plek;
	return $b;
}

// Blokbanner in de zijkolom van een park. Vaste ruimte, zodat de pagina niet verspringt.
function wkp_blokbanner_html( $p, $plek ) {
	$b = wkp_banner( 'blok', $plek );
	if ( ! $b ) {
		return '';
	}
	return '<div class="wkp-zijblok wkp-advertentieplek" style="text-align:center"><span class="wkp-klein" style="display:block;margin-bottom:8px">Advertentie</span>'
		. '<a href="' . esc_url( $b['link'] ) . '" rel="sponsored nofollow noopener" target="_blank"><img src="' . esc_url( $b['beeld'] ) . '" width="' . (int) $b['breedte'] . '" height="' . (int) $b['hoogte'] . '" alt="' . esc_attr( 'Advertentie: ' . $b['programma'] ) . '" loading="lazy" style="margin:0 auto;border-radius:10px"></a></div>';
}

// Gesponsorde plek in de lijst (na het tweede park). Nu een brede banner; later een park van een partner.
function wkp_gesponsord_html( $regio ) {
	$b = wkp_banner( 'breed', 'lijst-' . ( $regio ? $regio : 'alle' ) );
	if ( ! $b ) {
		return '';
	}
	return '<li class="wkp-gesponsord" data-gesponsord hidden><span class="wkp-klein" style="display:block;margin-bottom:8px">Advertentie</span>'
		. '<a href="' . esc_url( $b['link'] ) . '" rel="sponsored nofollow noopener" target="_blank"><img src="' . esc_url( $b['beeld'] ) . '" width="' . (int) $b['breedte'] . '" height="' . (int) $b['hoogte'] . '" alt="' . esc_attr( 'Advertentie: ' . $b['programma'] ) . '" loading="lazy" style="border-radius:10px"></a></li>';
}

// Deals op de homepage: komt zodra er productfeeds met parken zijn. Tot dan niets.
function wkp_deals_html( $aantal, $plek ) {
	return '';
}

/* ---------- Onder Gereedschap: laatste resultaat en een knop ---------- */

add_action( 'admin_menu', function () {
	add_management_page( 'Parken ophalen', 'Parken ophalen', 'manage_options', 'wkp-ophalen', function () {
		if ( isset( $_POST['wkp_nu'] ) && check_admin_referer( 'wkp_ophalen_nu' ) ) {
			wkp_ophalen_uitvoeren();
		}
		$laatst = get_option( 'wkp_ophalen_laatst' );
		echo '<div class="wrap"><h1>Parken en artikelen ophalen</h1><p>Bron: <code>' . esc_html( WKP_BRON_BASIS ) . '</code></p>';
		if ( $laatst ) {
			echo '<p>Laatst gekeken: ' . esc_html( wp_date( 'j-n-Y H:i', $laatst['tijd'] ) ) . '</p><ul style="list-style:disc;padding-left:20px">';
			echo '<li>Nieuw: ' . esc_html( $laatst['uit']['nieuw'] ? count( $laatst['uit']['nieuw'] ) . ' (' . implode( ', ', array_slice( $laatst['uit']['nieuw'], 0, 20 ) ) . ')' : 'geen' ) . '</li>';
			echo '<li>Bijgewerkt: ' . esc_html( $laatst['uit']['bijgewerkt'] ? count( $laatst['uit']['bijgewerkt'] ) . ' (' . implode( ', ', array_slice( $laatst['uit']['bijgewerkt'], 0, 20 ) ) . ')' : 'geen' ) . '</li>';
			echo '<li>Fouten: ' . esc_html( $laatst['uit']['fouten'] ? implode( '; ', $laatst['uit']['fouten'] ) : 'geen' ) . '</li></ul>';
		} else {
			echo '<p>Er is nog niet gekeken.</p>';
		}
		echo '<form method="post">';
		wp_nonce_field( 'wkp_ophalen_nu' );
		echo '<p><button class="button button-primary" name="wkp_nu" value="1">Nu ophalen</button></p></form></div>';
	} );
} );

/* ---------- De beheerder blijft buiten beeld ---------- */

add_filter( 'wp_sitemaps_add_provider', function ( $aanbieder, $naam ) {
	return 'users' === $naam ? false : $aanbieder;
}, 10, 2 );

add_action( 'template_redirect', function () {
	if ( is_author() || isset( $_GET['author'] ) ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );

add_filter( 'rest_endpoints', function ( $eindpunten ) {
	if ( ! is_user_logged_in() ) {
		unset( $eindpunten['/wp/v2/users'], $eindpunten['/wp/v2/users/(?P<id>[\\d]+)'] );
	}
	return $eindpunten;
} );

add_filter( 'the_author', function ( $naam ) {
	return is_feed() ? get_bloginfo( 'name' ) : $naam;
} );

add_filter( 'oembed_response_data', function ( $gegevens ) {
	unset( $gegevens['author_name'], $gegevens['author_url'] );
	return $gegevens;
} );

// Geen auteursklasse in de body (die bevat de inlognaam).
add_filter( 'body_class', function ( $klassen ) {
	return array_values( array_filter( $klassen, function ( $k ) {
		return 0 !== strpos( $k, 'author-' );
	} ) );
} );
