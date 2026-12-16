<?php
get_header();
while ( have_posts() ) :
	the_post();
	$cat = wkp_hoofdcategorie();
	list( $inhoud, $toc ) = wkp_inhoud_met_toc( apply_filters( 'the_content', get_the_content() ) );
	?>
	<article class="wkp-wrap">
		<div class="wkp-artikel">
			<?php if ( $cat ) : ?><a class="wkp-label" style="color:var(--meer);text-decoration:none" href="<?php echo esc_url( get_category_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a><?php endif; ?>
			<h1><?php the_title(); ?></h1>
			<p class="wkp-meta">Bijgewerkt op <?php echo esc_html( wkp_datum() ); ?> · door de redactie</p>
			<?php if ( wkp_heeft_betaalde_links( $inhoud ) ) : ?>
				<p class="wkp-betaald">Dit artikel bevat partnerlinks. Boek je via zo'n link, dan krijgen wij een vergoeding. Jij betaalt niets extra, en het verandert niets aan wat we schrijven.</p>
			<?php endif; ?>
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="wkp-artikel__beeld"><?php the_post_thumbnail( 'wkp-breed', array( 'loading' => 'eager' ) ); ?></figure>
			<?php elseif ( wkp_artikel_sfeer( $cat ) ) : ?>
				<figure class="wkp-artikel__beeld"><?php echo wkp_sfeer_img( wkp_artikel_sfeer( $cat ), 'large', 'eager' ); // Al ontsnapt. ?></figure>
			<?php endif; ?>
			<?php echo $toc; // Al ontsnapt. ?>
			<div class="wkp-tekst"><?php echo $inhoud; // Gefilterd door the_content. ?></div>
		</div>
	</article>
	<?php
	$passend = wkp_parken_bij_gids( $cat );
	if ( $passend ) :
		$koppen = array(
			'zwembad'      => 'Nagekeken parken met binnenzwembad en peuterbad',
			'met-de-hond'  => 'Nagekeken parken waar de hond mee mag',
			'met-kinderen' => 'Nagekeken parken voor kleine kinderen',
		);
		$kop = ( $cat && isset( $koppen[ $cat->slug ] ) ) ? $koppen[ $cat->slug ] : 'Nieuw nagekeken parken';
		?>
	<section class="wkp-blok wkp-wrap" aria-labelledby="passend">
		<div class="wkp-blok__kop">
			<h2 id="passend"><?php echo esc_html( $kop ); ?></h2>
			<a href="<?php echo esc_url( get_post_type_archive_link( 'park' ) ); ?>">Alle parken</a>
		</div>
		<div class="wkp-rij">
			<?php foreach ( $passend as $r ) : $p = $r['p']; ?>
				<a class="wkp-tegel" href="<?php echo esc_url( get_permalink( $r['post'] ) ); ?>">
					<div class="wkp-tegel__beeld"><?php
					if ( has_post_thumbnail( $r['post'] ) ) {
						echo get_the_post_thumbnail( $r['post'], 'wkp-tegel', array( 'alt' => '', 'loading' => 'lazy' ) );
					} elseif ( wkp_sfeerfoto( $p['provincie'] ) ) {
						echo wkp_sfeer_img( $p['provincie'], 'medium_large' ) . '<span class="wkp-sfeerlabel">Sfeerbeeld ' . esc_html( wkp_provincie_naam( $p['provincie'] ) ) . '</span>'; // Al ontsnapt.
					}
					?></div>
					<span class="wkp-tegel__naam"><?php echo esc_html( $p['naam'] ); ?></span>
					<span class="wkp-tegel__sub"><?php echo esc_html( implode( ' · ', array_filter( array( wkp_provincie_naam( $p['provincie'] ), $p['plaats'] ) ) ) ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>
	<?php
endwhile;
get_footer();
