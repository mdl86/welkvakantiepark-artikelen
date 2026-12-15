<?php
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article class="wkp-wrap">
		<div class="wkp-artikel">
			<h1><?php the_title(); ?></h1>
			<div class="wkp-tekst"><?php the_content(); ?></div>
		</div>
	</article>
	<?php
endwhile;
get_footer();
