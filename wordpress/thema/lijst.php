<?php
/**
 * Toplijst: nagekeken parken met één voorziening, landelijk of in één provincie.
 */

$r      = wkp_route();
$defs   = wkp_lijst_defs();
$d      = $defs[ $r['suf'] ];
$prov   = $r['prov'];
$parken = wkp_lijst_parken( $r['wens'], $prov );
$aantal = count( $parken );
$nu     = wp_date( 'j F Y' );

get_header();
?>
<div class="wkp-wrap">
	<header class="wkp-lijstkop">
		<p class="wkp-klein"><a href="<?php echo esc_url( $prov ? wkp_regio_link( $prov ) : get_post_type_archive_link( 'park' ) ); ?>"><?php echo esc_html( $prov ? 'Vakantieparken ' . wkp_regio_in( $prov ) : 'Alle vakantieparken' ); ?></a> ›</p>
		<h1><?php echo esc_html( $r['titel'] ); ?></h1>
		<p class="wkp-kort"><mark>Kort antwoord</mark>
			<?php
			if ( $aantal ) {
				echo esc_html(
					sprintf(
						'%1$s %2$s %3$s%4$s. Alle gegevens komen van de eigen site van het park; bij elk park zie je wanneer we het hebben nagekeken.',
						$aantal,
						1 === $aantal ? 'nagekeken park' : 'nagekeken parken',
						$d[2],
						$prov ? ' ' . wkp_regio_in( $prov ) : ' in ons overzicht'
					)
				);
			} else {
				echo esc_html( 'We hebben nog geen park ' . $d[2] . ( $prov ? ' ' . wkp_regio_in( $prov ) : '' ) . ' nagekeken. We kijken elke dag nieuwe parken na, dus deze lijst groeit.' );
			}
			?>
		</p>
	</header>

	<?php if ( $prov && wkp_sfeerfoto( $prov ) ) : ?>
		<figure class="wkp-regiobeeld"><?php echo wkp_sfeer_img( $prov, 'large', 'eager' ); // Al ontsnapt. ?><figcaption>Sfeerbeeld van de streek, geen foto van een park</figcaption></figure>
	<?php endif; ?>

	<div class="wkp-regiotekst">
		<p><?php echo esc_html( $d[3] ); ?></p>
		<p>Op deze lijst staan alleen parken die we zelf hebben nagekeken. Parken die we nog niet hebben nagekeken, vind je in <a href="<?php echo esc_url( $prov ? add_query_arg( 'wens', $r['wens'], wkp_regio_link( $prov ) ) : add_query_arg( 'wens', $r['wens'], get_post_type_archive_link( 'park' ) ) ); ?>">het volledige overzicht</a>. Stand van <?php echo esc_html( $nu ); ?>.</p>
	</div>

	<?php if ( $parken ) : ?>
		<ol class="wkp-parken">
			<?php
			foreach ( $parken as $rij ) {
				get_template_part( 'template-parts/park-rij', null, $rij );
			}
			?>
		</ol>
	<?php endif; ?>

	<?php
	// Dezelfde lijst in andere provincies, en andere lijsten in deze provincie.
	$andere_prov = array();
	foreach ( wkp_provincies() as $slug => $pv ) {
		if ( $slug !== $prov && wkp_lijst_aantal( $r['suf'], $slug ) >= wkp_lijst_min( $slug ) ) {
			$andere_prov[ wkp_lijst_url( $r['suf'], $slug ) ] = $pv[0];
		}
	}
	$andere_lijsten = wkp_lijst_links( $prov );
	unset( $andere_lijsten[ $r['url'] ] );
	?>
	<?php if ( $andere_prov || $prov ) : ?>
		<nav class="wkp-faq" aria-label="Per provincie">
			<h2 style="font-size:24px"><?php echo esc_html( ucfirst( $d[2] ) ); ?>, per provincie</h2>
			<p class="wkp-chips" style="justify-content:flex-start">
				<?php if ( $prov && wkp_lijst_aantal( $r['suf'] ) >= WKP_LIJST_MIN ) : ?>
					<a class="wkp-chip" href="<?php echo esc_url( wkp_lijst_url( $r['suf'] ) ); ?>">Heel Nederland</a>
				<?php endif; ?>
				<?php foreach ( $andere_prov as $url => $naam ) : ?>
					<a class="wkp-chip" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $naam ); ?></a>
				<?php endforeach; ?>
			</p>
		</nav>
	<?php endif; ?>
	<?php if ( $andere_lijsten ) : ?>
		<nav class="wkp-faq" aria-label="Andere lijsten">
			<h2 style="font-size:24px">Andere lijsten<?php echo $prov ? ' ' . esc_html( wkp_regio_in( $prov ) ) : ''; ?></h2>
			<p class="wkp-chips" style="justify-content:flex-start">
				<?php foreach ( $andere_lijsten as $url => $label ) : ?>
					<a class="wkp-chip" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</p>
		</nav>
	<?php endif; ?>
<?php
if ( $parken ) {
	$items = array();
	foreach ( $parken as $i => $rij ) {
		$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'url' => get_permalink( $rij['post'] ), 'name' => $rij['p']['naam'] );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $r['titel'], 'itemListElement' => $items ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
?>
</div>
<?php
get_footer();
