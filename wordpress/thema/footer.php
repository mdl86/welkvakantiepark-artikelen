</main>
<footer class="wkp-voet">
	<div class="wkp-wrap">
		<div class="wkp-voet__merk">welk vakantiepark<span>?</span></div>
		<div class="wkp-voet__rij">
			<p>Een kleine, onafhankelijke redactie. We zijn niet in elk park geweest en zeggen dat ook. Check details altijd bij het park zelf. Sommige links zijn partnerlinks: boek je via ons, dan krijgen wij een vergoeding. Jij betaalt niets extra.</p>
			<nav aria-label="Servicelinks">
				<?php
				if ( has_nav_menu( 'footer' ) ) {
					wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'depth' => 1 ) );
				} else {
					wkp_footer_terugval();
				}
				?>
			</nav>
		</div>
		<?php
		// Op de homepage staan de lijsten al in een eigen blok.
		$lijsten = ( function_exists( 'wkp_lijst_links' ) && ! is_front_page() ) ? wkp_lijst_links() + wkp_vergelijk_links() : array();
		if ( $lijsten ) :
			?>
			<nav class="wkp-voet__lijsten" aria-label="Lijsten en vergelijkingen">
				<ul>
					<?php foreach ( $lijsten as $url => $label ) : ?>
						<li><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>
		<p class="wkp-klein" style="margin-top:28px">© <?php echo esc_html( wp_date( 'Y' ) ); ?> welkvakantiepark.nl · Kaartgegevens deels van © OpenStreetMap-bijdragers</p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
