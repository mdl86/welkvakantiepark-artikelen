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
endwhile;
get_footer();
