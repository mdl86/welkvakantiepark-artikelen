<?php
/**
 * Homepage: keuzehulp in twee stappen, daarna parken en gidsen.
 */

get_header();

$titel     = wkp_instelling( 'wkp_held_titel' );
$titel_htm = esc_html( $titel );
if ( '?' === substr( $titel, -1 ) ) {
	$titel_htm = esc_html( substr( $titel, 0, -1 ) ) . '<span>?</span>';
}
$archief   = get_post_type_archive_link( 'park' );
$tellingen = wkp_tellingen();
$provs     = wkp_provincies();
$parken    = wkp_parken();
$volledig  = array_values( array_filter( $parken, function ( $r ) {
	return 'volledig' === wkp_park_status( $r['p'] );
} ) );
?>
<section class="wkp-held wkp-wrap">
	<h1><?php echo $titel_htm; // Al ontsnapt. ?></h1>
	<p class="wkp-held__intro"><?php echo esc_html( wkp_instelling( 'wkp_held_intro' ) ); ?></p>

	<form class="wkp-zoek" action="<?php echo esc_url( $archief ); ?>" method="get" role="search" data-zoek>
		<div class="wkp-zoek__veld">
			<label for="wkp-waar">Waar</label>
			<select id="wkp-waar" name="regio">
				<option value="">Heel Nederland</option>
				<?php foreach ( $provs as $slug => $prov ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $prov[0] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="wkp-zoek__veld">
			<label for="wkp-wie">Met wie</label>
			<select id="wkp-wie" data-wens-veld>
				<option value="">Maakt niet uit</option>
				<option value="peuters">Gezin met kinderen tot 6</option>
				<option value="tieners">Gezin met tieners</option>
				<option value="hond">Met de hond</option>
			</select>
		</div>
		<div class="wkp-zoek__veld">
			<label for="wkp-wat">Wat vooral</label>
			<select id="wkp-wat" data-wens-veld>
				<option value="">Maakt niet uit</option>
				<option value="zwembad">Binnenzwembad</option>
				<option value="bos">In het bos</option>
				<option value="zee">Aan zee</option>
				<option value="wellness">Wellness</option>
			</select>
		</div>
		<input type="hidden" name="wens" value="" data-wens-uit>
		<button class="wkp-knop wkp-knop--koraal" type="submit"><?php echo wkp_icoon( 'zoek', 18 ); ?>Zoek parken</button>
	</form>

	<div class="wkp-chips">
		<a class="wkp-chip" href="<?php echo esc_url( add_query_arg( 'wens', 'zwembad,peuters', $archief ) ); ?>">Subtropisch zwembad + peuterbad</a>
		<a class="wkp-chip" href="<?php echo esc_url( add_query_arg( 'wens', 'hond,zee', $archief ) ); ?>">Met hond, aan zee</a>
		<a class="wkp-chip" href="<?php echo esc_url( add_query_arg( 'wens', 'bos,wellness', $archief ) ); ?>">Bos en wellness</a>
		<a class="wkp-chip" href="<?php echo esc_url( add_query_arg( 'wens', 'regen', $archief ) ); ?>">Ook leuk bij regen</a>
	</div>
	<p class="wkp-belofte">Geen verkooppraat · Feiten met datum · Partnerlinks altijd gemarkeerd</p>

	<div class="wkp-kaartjes" aria-hidden="true">
		<?php
		$kaartjes = array(
			array( 'Drenthe', wkp_regio_link( 'drenthe' ), 'drenthe' ),
			array( 'Subtropisch zwemmen', add_query_arg( 'wens', 'zwembad', $archief ), 'zwembad' ),
			array( 'Zeeland', wkp_regio_link( 'zeeland' ), 'zeeland' ),
		);
		$met_foto = array_values( array_filter( $volledig, function ( $r ) {
			return has_post_thumbnail( $r['post'] );
		} ) );
		foreach ( $kaartjes as $i => $k ) :
			$link = $k[1];
			?>
			<div class="wkp-kaartje">
				<div class="wkp-kaartje__beeld"><?php
				if ( isset( $met_foto[ $i ] ) ) {
					echo get_the_post_thumbnail( $met_foto[ $i ]['post'], 'wkp-tegel', array( 'alt' => '', 'loading' => 'eager' ) );
				} else {
					echo wkp_sfeer_img( $k[2], 'medium_large', 'eager' ); // Al ontsnapt.
				}
				?></div>
				<a class="wkp-kaartje__naam" href="<?php echo esc_url( $link ); ?>" tabindex="-1"><?php echo esc_html( $k[0] ); ?></a>
			</div>
		<?php endforeach; ?>
	</div>
</section>

<section class="wkp-blok wkp-wrap" aria-labelledby="stap1">
	<div class="wkp-blok__kop">
		<div><span class="wkp-label">Stap 1</span><h2 id="stap1">Wat moet er zeker zijn?</h2></div>
		<p>Kies er zoveel als je wilt.</p>
	</div>
	<div class="wkp-wensen" data-wensen>
		<?php foreach ( wkp_wensen() as $slug => $w ) : ?>
			<button class="wkp-wens" type="button" aria-pressed="false" data-wens="<?php echo esc_attr( $slug ); ?>"><?php echo wkp_icoon( $w[1], 28 ); ?><span><?php echo esc_html( $w[0] ); ?></span></button>
		<?php endforeach; ?>
	</div>
	<div class="wkp-wensen__actie">
		<a class="wkp-knop" href="<?php echo esc_url( $archief ); ?>" data-wensen-knop data-basis="<?php echo esc_url( $archief ); ?>">Toon alle parken</a>
		<p>Je ziet eerst parken die aan alles voldoen.</p>
	</div>
</section>

<section class="wkp-blok wkp-wrap" aria-labelledby="stap2">
	<div class="wkp-blok__kop">
		<div><span class="wkp-label">Stap 2</span><h2 id="stap2">Waar in Nederland?</h2></div>
		<p>Klik een provincie op de kaart.</p>
	</div>
	<div class="wkp-stap2">
		<div class="wkp-kaartgrid" role="group" aria-label="Provincies">
			<?php foreach ( $provs as $slug => $prov ) : ?>
				<button class="wkp-prov" type="button" aria-pressed="<?php echo 'drenthe' === $slug ? 'true' : 'false'; ?>" data-regio="<?php echo esc_attr( $slug ); ?>" style="grid-column:<?php echo esc_attr( $prov[1] ); ?>;grid-row:<?php echo esc_attr( $prov[2] ); ?>"><?php echo esc_html( $prov[0] ); ?></button>
			<?php endforeach; ?>
		</div>
		<div class="wkp-keuze" data-keuze>
			<?php
			// In de provinciekeuze een andere foto dan op de kaartjes bovenaan: liefst de tweede van de provincie.
			$keuze_sleutel = function ( $prov ) {
				return wkp_sfeerfoto( $prov . '-2' ) ? $prov . '-2' : $prov;
			};
			$sfeer_ids   = wkp_sfeer_ids();
			$keuze_alt   = function ( $k ) use ( $sfeer_ids ) {
				$a = isset( $sfeer_ids[ $k ] ) ? (string) get_post_meta( $sfeer_ids[ $k ], '_wp_attachment_image_alt', true ) : '';
				return $a;
			};
			$k0          = $keuze_sleutel( 'drenthe' );
			$sfeer       = wkp_sfeerfoto( $k0, 'medium_large' );
			$sfeer_alt   = array( 'drenthe' => $keuze_alt( $k0 ) );
			$gebruikt    = &wkp_sfeer_gebruikt();
			$gebruikt[ $k0 ] = isset( $gebruikt[ $k0 ] ) ? $gebruikt[ $k0 ] + 1 : 1;
			?>
			<figure class="wkp-keuze__beeld"<?php echo $sfeer ? '' : ' hidden'; ?>><img data-keuze-beeld src="<?php echo esc_url( $sfeer ); ?>" alt="<?php echo esc_attr( $sfeer_alt['drenthe'] ); ?>" loading="lazy" decoding="async"></figure>
			<span class="wkp-label" style="color:var(--grijs)">Jouw keuze</span>
			<h3 data-keuze-naam>Drenthe</h3>
			<p data-keuze-tekst><?php echo esc_html( wkp_regio_tekst( 'drenthe' ) ); ?></p>
			<div class="wkp-getallen">
				<div class="wkp-getal"><strong data-keuze-parken><?php echo (int) $tellingen['drenthe']['parken']; ?></strong><span>parken</span></div>
				<div class="wkp-getal"><strong data-keuze-zwembad><?php echo (int) $tellingen['drenthe']['zwembad']; ?></strong><span>met binnenzwembad (nagekeken)</span></div>
			</div>
			<div class="wkp-keuze__ruimte"></div>
			<a class="wkp-knop wkp-knop--meer" href="<?php echo esc_url( wkp_regio_link( 'drenthe' ) ); ?>" data-keuze-knop>Bekijk parken in Drenthe</a>
		</div>
	</div>
	<script type="application/json" id="wkp-regios"><?php
	$regios = array();
	foreach ( $provs as $slug => $prov ) {
		$regios[ $slug ] = array(
			'naam'    => $prov[0],
			'tekst'   => wkp_regio_tekst( $slug ),
			'parken'  => (int) $tellingen[ $slug ]['parken'],
			'zwembad' => (int) $tellingen[ $slug ]['zwembad'],
			'link'    => wkp_regio_link( $slug ),
			'beeld'   => wkp_sfeerfoto( $keuze_sleutel( $slug ), 'medium_large' ),
			'alt'     => $keuze_alt( $keuze_sleutel( $slug ) ),
		);
	}
	echo wp_json_encode( $regios, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG );
	?></script>
</section>

<?php if ( $volledig ) : ?>
<section class="wkp-blok wkp-wrap" aria-labelledby="bekeken">
	<div class="wkp-blok__kop">
		<h2 id="bekeken">Nieuw nagekeken</h2>
		<a href="<?php echo esc_url( $archief ); ?>">Alle parken</a>
	</div>
	<div class="wkp-rij">
		<?php
		usort( $volledig, function ( $a, $b ) {
			return strcmp( (string) $b['p']['nagekeken'], (string) $a['p']['nagekeken'] );
		} );
		foreach ( array_slice( $volledig, 0, 8 ) as $r ) :
			$p = $r['p'];
			?>
			<a class="wkp-tegel" href="<?php echo esc_url( get_permalink( $r['post'] ) ); ?>">
				<div class="wkp-tegel__beeld"><?php
				if ( has_post_thumbnail( $r['post'] ) ) {
					echo get_the_post_thumbnail( $r['post'], 'wkp-tegel', array( 'alt' => '', 'loading' => 'lazy' ) );
				} elseif ( wkp_sfeerfoto( $p['provincie'] ) ) {
					echo wkp_sfeer_park_html( $p ); // Al ontsnapt.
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
// Kant-en-klare lijsten en vergelijkingen, alleen als ze genoeg nagekeken parken hebben.
$kaarten = array();
if ( function_exists( 'wkp_lijst_defs' ) ) {
	$wensen = wkp_wensen();
	foreach ( wkp_lijst_defs() as $suf => $d ) {
		$n = wkp_lijst_aantal( $suf );
		if ( $n >= wkp_lijst_min() ) {
			$kaarten[] = array( wkp_lijst_url( $suf ), isset( $wensen[ $d[0] ] ) ? $wensen[ $d[0] ][1] : 'pin', ucfirst( trim( str_replace( 'Vakantieparken', '', $d[1] ) ) ), $n . ' parken' );
		}
	}
	foreach ( wkp_vergelijk_paren() as $paar ) {
		if ( wkp_vergelijk_klaar( $paar[0], $paar[1] ) ) {
			$kd        = wkp_keten_defs();
			$kaarten[] = array( wkp_vergelijk_url( $paar[0], $paar[1] ), 'zoek', $kd[ $paar[0] ][0] . ' of ' . $kd[ $paar[1] ][0] . '?', 'De verschillen op een rij' );
		}
	}
}
if ( $kaarten ) :
	?>
<section class="wkp-blok wkp-wrap" aria-labelledby="lijsten">
	<div class="wkp-blok__kop"><h2 id="lijsten">Of kies meteen een lijst</h2><p>Alleen parken die we hebben nagekeken.</p></div>
	<div class="wkp-snel">
		<?php foreach ( array_slice( $kaarten, 0, 8 ) as $k ) : ?>
			<a href="<?php echo esc_url( $k[0] ); ?>">
				<?php echo wkp_icoon( $k[1], 26 ); // Al ontsnapt. ?>
				<span><strong><?php echo esc_html( $k[2] ); ?></strong><small><?php echo esc_html( $k[3] ); ?></small></span>
			</a>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php
$gidsen = get_posts( array( 'numberposts' => 3, 'post_status' => 'publish' ) );
if ( $gidsen ) :
	?>
<section class="wkp-blok wkp-wrap" aria-labelledby="weten">
	<div class="wkp-blok__kop"><h2 id="weten">Goed om te weten voor je boekt</h2></div>
	<div class="wkp-weten">
		<?php foreach ( $gidsen as $g ) : $cat = wkp_hoofdcategorie( $g ); ?>
			<a href="<?php echo esc_url( get_permalink( $g ) ); ?>">
				<?php if ( $cat ) : ?><span class="wkp-label"><?php echo esc_html( $cat->name ); ?></span><?php endif; ?>
				<h3><?php echo esc_html( get_the_title( $g ) ); ?></h3>
				<span class="wkp-klein">Bijgewerkt <?php echo esc_html( wkp_datum( get_post_modified_time( 'U', false, $g ) ) ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php
if ( function_exists( 'wkp_deals_html' ) ) {
	echo wkp_deals_html( 3, 'homepage-deals' ); // Al ontsnapt in de plugin.
}
get_footer();
