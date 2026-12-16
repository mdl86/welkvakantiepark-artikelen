<?php
/**
 * Startinhoud bij het activeren: regio's, onderwerpen voor de gidsen en de vaste pagina's.
 * Bestaande inhoud wordt nooit overschreven.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wkp_onderwerpen() {
	return array(
		'zwembad'         => array( 'Zwembad', 'Subtropische zwembaden, peuterbaden en wat je moet weten voor je gaat zwemmen.' ),
		'met-kinderen'    => array( 'Met kinderen', 'Vakantieparken met baby, peuters of tieners: waar let je op?' ),
		'met-de-hond'     => array( 'Met de hond', 'Honden op vakantieparken: regels, kosten en waar het wel en niet mag.' ),
		'geld-en-boeken'  => array( 'Geld en boeken', 'Wat een huisje echt kost, bijkomende kosten en slim boeken.' ),
		'vakanties'       => array( 'Vakanties en seizoen', 'Schoolvakanties, feestdagen en de beste tijd om te gaan.' ),
	);
}

function wkp_start_werkwijze() {
	$geld = '<h2 id="geld">Hoe wij geld verdienen</h2>'
		. '<p>De site is gratis. We verdienen aan sommige links: boek je via zo\'n link een huisje, dan krijgen wij een vergoeding van de aanbieder. Jij betaalt daar niets extra voor. Zulke links zijn altijd gemarkeerd als partnerlink, en advertenties als advertentie.</p>'
		. '<p>Of een park een partner is, verandert niets aan de feiten die we noemen. Prijzen van verschillende aanbieders zetten we op volgorde van prijs, niet van vergoeding.</p>';
	return '<p>Welk vakantiepark helpt je kiezen tussen de vakantieparken in Nederland. Niet met mooie woorden, maar met feiten die je kunt nakijken.</p>'
		. '<h2 id="nakijken">Hoe we parken nakijken</h2>'
		. '<p>Alles wat we over een park zeggen, komt van de site van het park zelf of uit andere openbare bronnen, zoals de gemeente voor de toeristenbelasting. Bij elk park staat welke bronnen we gebruikten en op welke dag we ze bekeken. Elk feit wordt nog een keer apart nagekeken voordat het online komt.</p>'
		. '<p>We zijn niet in elk park geweest, en we doen ook niet alsof. Een oordeel als "heel geschikt voor peuters" baseren we op wat er is, zoals een apart peuterbad of een binnenspeeltuin, niet op een eigen ervaring.</p>'
		. '<p>Parken die we nog niet hebben nagekeken, staan wel in ons overzicht, maar zonder oordeel. Dat staat er dan ook bij. Elk park kijken we minstens elke drie maanden opnieuw na.</p>'
		. $geld
		. '<h2 id="contact">Contact</h2>'
		. '<p>Vragen of opmerkingen? Mail de redactie: [wkp_email]. We lezen alles, maar geven geen persoonlijk reisadvies.</p>'
		. '<h2 id="fout-melden">Fout melden</h2>'
		. '<p>Klopt er iets niet meer, bijvoorbeeld omdat een park zijn zwembad heeft verbouwd of de hondenregels heeft veranderd? Mail het naar [wkp_email], met de naam van het park. We kijken het na en passen het aan.</p>';
}

function wkp_start_privacy() {
	return '<p>Deze site verzamelt zo weinig mogelijk.</p>'
		. '<h2>Wat we bewaren</h2>'
		. '<p>Parken die je bewaart in "Mijn lijstje" staan alleen in je eigen browser. Wij zien die lijst niet en ontvangen hem niet. Wis je je browsergegevens, dan is de lijst weg.</p>'
		. '<p>Meten we hoeveel bezoekers de site heeft, dan vragen we daar eerst toestemming voor. Zonder toestemming plaatsen we geen meet- of advertentiecookies.</p>'
		. '<h2>Partnerlinks</h2>'
		. '<p>Klik je op een partnerlink, dan ga je naar de site van een aanbieder. Die kan, via het affiliatenetwerk, een cookie plaatsen om te zien dat je via ons kwam. Daarvoor gelden de privacyregels van die aanbieder.</p>'
		. '<h2>Kaarten</h2>'
		. '<p>Op een parkpagina kun je een kaart openen. Die kaart komt van OpenStreetMap en wordt pas geladen als je op "Toon op de kaart" klikt. Daarbij ziet OpenStreetMap je IP-adres; daarvoor gelden de privacyregels van OpenStreetMap.</p>'
		. '<h2>Contact</h2>'
		. '<p>Vragen over je gegevens? Mail [wkp_email].</p>';
}

add_action( 'after_switch_theme', function () {
	// Regio's.
	foreach ( wkp_provincies() as $slug => $prov ) {
		if ( ! term_exists( $slug, 'regio' ) ) {
			wp_insert_term( $prov[0], 'regio', array( 'slug' => $slug, 'description' => wkp_regio_tekst( $slug ) ) );
		}
	}

	// Onderwerpen voor de gidsen.
	foreach ( wkp_onderwerpen() as $slug => $o ) {
		if ( ! term_exists( $slug, 'category' ) ) {
			wp_insert_term( $o[0], 'category', array( 'slug' => $slug, 'description' => $o[1] ) );
		}
	}

	// Vaste pagina's.
	$paginas = array(
		'home'           => array( 'Home', '' ),
		'gidsen'         => array( 'Gidsen', '' ),
		'hoe-wij-werken' => array( 'Hoe wij werken', wkp_start_werkwijze() ),
		'privacy'        => array( 'Privacy en cookies', wkp_start_privacy() ),
		'mijn-lijstje'   => array( 'Mijn lijstje', '' ),
	);
	$ids = array();
	foreach ( $paginas as $slug => $pg ) {
		$bestaand = get_page_by_path( $slug );
		if ( $bestaand ) {
			$ids[ $slug ] = $bestaand->ID;
			continue;
		}
		$ids[ $slug ] = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $pg[0],
			'post_name'    => $slug,
			'post_content' => $pg[1],
		) );
	}
	if ( ! get_option( 'page_on_front' ) && ! empty( $ids['home'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $ids['home'] );
		update_option( 'page_for_posts', (int) $ids['gidsen'] );
	}
	if ( ! empty( $ids['privacy'] ) && ! get_option( 'wp_page_for_privacy_policy' ) ) {
		update_option( 'wp_page_for_privacy_policy', (int) $ids['privacy'] );
	}

	// Voorbeeldinhoud van WordPress naar de prullenbak (terug te halen).
	foreach ( array( array( 'hallo-wereld', 'post' ), array( 'hello-world', 'post' ), array( 'voorbeeld-pagina', 'page' ), array( 'sample-page', 'page' ) ) as $v ) {
		$oud = get_page_by_path( $v[0], OBJECT, $v[1] );
		if ( $oud && 'publish' === $oud->post_status && ! get_post_meta( $oud->ID, '_wkp_versie', true ) ) {
			wp_trash_post( $oud->ID );
		}
	}
	foreach ( array( 'privacybeleid', 'privacy-policy' ) as $oud_slug ) {
		$privacy_oud = get_page_by_path( $oud_slug );
		if ( $privacy_oud && 'draft' === $privacy_oud->post_status ) {
			wp_trash_post( $privacy_oud->ID );
		}
	}

	update_option( 'default_comment_status', 'closed' );
	update_option( 'default_ping_status', 'closed' );
	update_option( 'timezone_string', 'Europe/Amsterdam' );
	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}
	delete_transient( 'wkp_tellingen' );
	flush_rewrite_rules();
} );
