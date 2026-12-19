<?php
/**
 * Partnerlinks naar de sites van de parken.
 *
 * Welke site bij welk affiliatenetwerk hoort, staat in affiliate-parken.json in de GitHub-map van
 * de site. Zolang daar bij een site geen 'sjabloon' staat, is de knop een gewone link naar het park.
 * Staat er wel een sjabloon (de deeplink van het netwerk met {url} op de plek van het parkadres),
 * dan wordt de knop een partnerlink: rel="sponsored nofollow" en het label "partnerlink".
 */

const WKP_PARTNER_BRON = 'https://raw.githubusercontent.com/mdl86/welkvakantiepark-artikelen/main/affiliate-parken.json';

function wkp_partner_kaart() {
	static $kaart = null;
	if ( null !== $kaart ) {
		return $kaart;
	}
	$kaart = get_transient( 'wkp_partnerkaart' );
	if ( ! is_array( $kaart ) ) {
		$kaart = get_option( 'wkp_partnerkaart_laatst', array() );
		$antw  = wp_remote_get( WKP_PARTNER_BRON, array( 'timeout' => 3 ) );
		if ( ! is_wp_error( $antw ) && 200 === (int) wp_remote_retrieve_response_code( $antw ) ) {
			$data = json_decode( wp_remote_retrieve_body( $antw ), true );
			if ( is_array( $data ) && isset( $data['sites'] ) && is_array( $data['sites'] ) ) {
				$kaart = $data['sites'];
				update_option( 'wkp_partnerkaart_laatst', $kaart, false );
			}
		}
		set_transient( 'wkp_partnerkaart', is_array( $kaart ) ? $kaart : array(), 6 * HOUR_IN_SECONDS );
	}
	return is_array( $kaart ) ? $kaart : array();
}

/**
 * Link naar de site van het park: array( 'url' => ..., 'partner' => bool ) of null.
 */
function wkp_park_link( $p ) {
	if ( empty( $p['website'] ) ) {
		return null;
	}
	$url    = $p['website'];
	$domein = preg_replace( '/^www\./', '', (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$kaart  = wkp_partner_kaart();
	if ( isset( $kaart[ $domein ]['sjabloon'] ) && is_string( $kaart[ $domein ]['sjabloon'] ) && false !== strpos( $kaart[ $domein ]['sjabloon'], '{url}' ) ) {
		$deeplink = str_replace( '{url}', rawurlencode( $url ), $kaart[ $domein ]['sjabloon'] );
		if ( 0 === strpos( $deeplink, 'https://' ) ) {
			return array( 'url' => $deeplink, 'partner' => true );
		}
	}
	return array( 'url' => $url, 'partner' => false );
}

/**
 * De knop "Naar de site van het park" (gewone link of partnerlink).
 */
function wkp_park_knop( $p, $klasse = 'wkp-knop wkp-knop--rand', $tekst = 'Naar de site van het park' ) {
	$l = wkp_park_link( $p );
	if ( ! $l ) {
		return '';
	}
	$rel = $l['partner'] ? 'sponsored nofollow noopener' : 'noopener';
	$tag = $l['partner'] ? '<span class="wkp-tag">partnerlink</span>' : '';
	return '<a class="' . esc_attr( $klasse ) . '" href="' . esc_url( $l['url'] ) . '" rel="' . esc_attr( $rel ) . '" target="_blank">' . esc_html( $tekst ) . $tag . '</a>';
}
