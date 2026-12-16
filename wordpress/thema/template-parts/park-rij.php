<?php
/**
 * Eén park in een lijst. Verwacht $args['post'] en $args['p'].
 */
$post_p   = $args['post'];
$p        = $args['p'];
$volledig = 'volledig' === wkp_park_status( $p );
$link     = get_permalink( $post_p );
$kenmerk  = wkp_park_kenmerken( $p );
$laagste  = function_exists( 'wkp_laagste_prijs' ) ? wkp_laagste_prijs( $p ) : null;
?>
<li class="wkp-park<?php echo $volledig ? '' : ' wkp-park--basis'; ?>" data-park="<?php echo esc_attr( $p['slug'] ); ?>" data-naam="<?php echo esc_attr( $p['naam'] ); ?>" data-volledig="<?php echo $volledig ? '1' : '0'; ?>" data-kenmerken="<?php echo esc_attr( wp_json_encode( $kenmerk ) ); ?>">
	<?php $sfeer = ( ! has_post_thumbnail( $post_p ) && $volledig && wkp_sfeerfoto( $p['provincie'] ) ); ?>
	<div class="wkp-park__beeld<?php echo ( has_post_thumbnail( $post_p ) || $sfeer ) ? '' : ' wkp-park__beeld--leeg'; ?>">
		<?php
		if ( has_post_thumbnail( $post_p ) ) {
			echo get_the_post_thumbnail( $post_p, 'wkp-tegel', array( 'alt' => '', 'loading' => 'lazy' ) );
		} elseif ( $sfeer ) {
			echo wkp_sfeer_img( $p['provincie'], 'medium_large' ) . '<span class="wkp-sfeerlabel">Sfeerbeeld ' . esc_html( wkp_provincie_naam( $p['provincie'] ) ) . '</span>'; // Al ontsnapt.
		}
		?>
		<span class="wkp-park__nr" data-nr aria-hidden="true"></span>
	</div>
	<div>
		<div class="wkp-park__boven">
			<div>
				<h2><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $p['naam'] ); ?></a></h2>
				<p class="wkp-park__sub"><?php echo esc_html( wkp_park_sub( $p ) ); ?></p>
			</div>
			<button class="wkp-hart" type="button" aria-pressed="false" data-bewaar="<?php echo esc_attr( $p['slug'] ); ?>" data-bewaar-naam="<?php echo esc_attr( $p['naam'] ); ?>"><?php echo wkp_icoon( 'hart', 20 ); ?><span class="wkp-sr">Bewaar <?php echo esc_html( $p['naam'] ); ?></span></button>
		</div>
		<div class="wkp-match" data-match hidden></div>
		<?php if ( $volledig ) : ?>
			<ul class="wkp-punten">
				<?php
				foreach ( wkp_wensen() as $slug => $w ) {
					if ( 1 === $kenmerk[ $slug ] && $w[2] ) {
						echo '<li>✓ ' . esc_html( $w[2] ) . '</li>';
					} elseif ( 0 === $kenmerk[ $slug ] && $w[3] ) {
						echo '<li class="nee">✕ ' . esc_html( $w[3] ) . '</li>';
					}
				}
				?>
			</ul>
		<?php else : ?>
			<p class="wkp-park__basis">Nog niet door ons nagekeken. <?php if ( ! empty( $p['keten'] ) ) { echo esc_html( 'Onderdeel van ' . $p['keten'] . '.' ); } ?></p>
		<?php endif; ?>
		<div class="wkp-park__prijs">
			<?php if ( $laagste ) : ?>
				<span><strong style="font:400 22px var(--serif)">€ <?php echo esc_html( $laagste['prijs'] ); ?></strong> <span class="wkp-klein"><?php echo esc_html( $laagste['wat'] . ' · ' . $laagste['winkel'] . ', ' . wkp_datum( $laagste['datum'] ) ); ?></span></span>
				<a class="wkp-knop wkp-knop--partner" href="<?php echo esc_url( $laagste['link'] ); ?>" rel="sponsored nofollow noopener" target="_blank">Prijs bij <?php echo esc_html( $laagste['winkel'] ); ?><span class="wkp-tag">partner</span></a>
			<?php endif; ?>
			<?php if ( $volledig || $laagste ) : ?>
				<a class="wkp-knop" href="<?php echo esc_url( $link ); ?>">Bekijk park</a>
			<?php endif; ?>
		</div>
	</div>
</li>
