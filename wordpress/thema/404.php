<?php
get_header();
?>
<div class="wkp-wrap"><div class="wkp-artikel">
	<h1>Deze pagina bestaat niet (meer)</h1>
	<p class="wkp-meta">Misschien is het park verhuisd naar een ander adres.</p>
	<p><a class="wkp-knop" href="<?php echo esc_url( get_post_type_archive_link( 'park' ) ); ?>">Naar alle parken</a></p>
</div></div>
<?php
get_footer();
