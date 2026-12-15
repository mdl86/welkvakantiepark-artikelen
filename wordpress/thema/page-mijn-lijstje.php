<?php
/**
 * Mijn lijstje: de bewaarde parken naast elkaar. De lijst staat alleen in de browser van de bezoeker;
 * het script zet hem in het adres (?parken=a,b,c), zodat deze pagina de tabel kan maken.
 */

get_header();

$slugs = array();
if ( isset( $_GET['parken'] ) ) {
	foreach ( explode( ',', sanitize_text_field( wp_unslash( $_GET['parken'] ) ) ) as $s ) {
		$s = sanitize_title( $s );
		if ( $s && count( $slugs ) < 6 ) {
			$slugs[] = $s;
		}
	}
}
$rijen = array();
foreach ( $slugs as $s ) {
	$post_p = get_page_by_path( $s, OBJECT, 'park' );
	$p      = $post_p ? wkp_park( $post_p->ID ) : null;
	if ( $p ) {
		$rijen[] = array( 'post' => $post_p, 'p' => $p );
	}
}
?>
<div class="wkp-wrap" data-lijstje-pagina>
	<header class="wkp-lijstkop">
		<h1>Mijn lijstje</h1>
		<p class="wkp-kort">Parken die je bewaart, staan hier naast elkaar. Je lijstje blijft alleen op dit apparaat bewaard; wij zien het niet.</p>
	</header>
	<?php if ( $rijen ) : ?>
		<div class="wkp-schuif">
			<table class="wkp-vergelijk">
				<thead><tr><th scope="col"><span class="wkp-sr">Wat</span></th>
				<?php foreach ( $rijen as $r ) : ?>
					<th scope="col"><a href="<?php echo esc_url( get_permalink( $r['post'] ) ); ?>" style="color:var(--inkt)"><?php echo esc_html( $r['p']['naam'] ); ?></a><br><button class="wkp-filter" style="margin-top:8px;min-height:34px" type="button" data-weg="<?php echo esc_attr( $r['p']['slug'] ); ?>">Haal weg</button></th>
				<?php endforeach; ?>
				</tr></thead>
				<tbody>
					<tr><th scope="row">Waar</th><?php foreach ( $rijen as $r ) { echo '<td>' . esc_html( implode( ', ', array_filter( array( wkp_provincie_naam( $r['p']['provincie'] ), $r['p']['plaats'] ) ) ) ) . '</td>'; } ?></tr>
					<?php foreach ( wkp_wensen() as $slug => $w ) : ?>
						<tr><th scope="row"><?php echo esc_html( $w[0] ); ?></th>
						<?php
						foreach ( $rijen as $r ) {
							$v = wkp_park_kenmerken( $r['p'] )[ $slug ];
							echo 1 === $v ? '<td>✓ ja</td>' : ( 0 === $v ? '<td class="nee">✕ nee</td>' : '<td class="wkp-klein">nog niet nagekeken</td>' );
						}
						?>
						</tr>
					<?php endforeach; ?>
					<tr><th scope="row">Nagekeken</th><?php foreach ( $rijen as $r ) { echo '<td>' . esc_html( 'volledig' === wkp_park_status( $r['p'] ) ? wkp_datum( $r['p']['nagekeken'] ) : 'nog niet' ) . '</td>'; } ?></tr>
					<tr><th scope="row">Prijs</th>
					<?php
					foreach ( $rijen as $r ) {
						$l = function_exists( 'wkp_laagste_prijs' ) ? wkp_laagste_prijs( $r['p'] ) : null;
						if ( $l ) {
							echo '<td>€ ' . esc_html( $l['prijs'] ) . ' <span class="wkp-klein">' . esc_html( $l['wat'] ) . '</span><br><a class="wkp-knop wkp-knop--partner" style="margin-top:8px;min-height:40px" href="' . esc_url( $l['link'] ) . '" rel="sponsored nofollow noopener" target="_blank">Bij ' . esc_html( $l['winkel'] ) . '<span class="wkp-tag">partner</span></a></td>';
						} else {
							echo '<td class="wkp-klein">Nog geen prijs</td>';
						}
					}
					?>
					</tr>
				</tbody>
			</table>
		</div>
	<?php else : ?>
		<p class="wkp-leeg" data-lijstje-leeg>Je hebt nog geen parken bewaard. Tik bij een park op het hartje.</p>
		<p><a class="wkp-knop" href="<?php echo esc_url( get_post_type_archive_link( 'park' ) ); ?>">Naar alle parken</a></p>
	<?php endif; ?>
</div>
<?php
get_footer();
