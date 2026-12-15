<?php
/**
 * Overzicht van gidsen (berichten), categorieën en zoekresultaten.
 */
get_header();
$titel = 'Gidsen';
if ( is_category() ) {
	$titel = single_cat_title( '', false );
} elseif ( is_search() ) {
	$titel = 'Zoeken: ' . get_search_query();
}
?>
<div class="wkp-wrap">
	<header class="wkp-lijstkop"><h1><?php echo esc_html( $titel ); ?></h1>
	<?php if ( is_category() && category_description() ) : ?><div class="wkp-kort"><?php echo wp_kses_post( category_description() ); ?></div><?php endif; ?>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="wkp-weten" style="margin-top:28px;row-gap:36px">
			<?php while ( have_posts() ) : the_post(); $cat = wkp_hoofdcategorie(); ?>
				<a href="<?php the_permalink(); ?>">
					<?php if ( $cat ) : ?><span class="wkp-label"><?php echo esc_html( $cat->name ); ?></span><?php endif; ?>
					<h3><?php the_title(); ?></h3>
					<span class="wkp-klein">Bijgewerkt <?php echo esc_html( wkp_datum() ); ?></span>
				</a>
			<?php endwhile; ?>
		</div>
		<div style="margin-top:36px"><?php the_posts_pagination( array( 'prev_text' => 'Vorige', 'next_text' => 'Volgende' ) ); ?></div>
	<?php else : ?>
		<p class="wkp-leeg">Hier staat nog niets.</p>
	<?php endif; ?>
</div>
<?php
get_footer();
