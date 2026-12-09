<?php
/**
 * Archivio del patrimonio, con filtri per paesaggio, quartiere, tipologia e ricerca,
 * e vista a elenco o su mappa. I filtri sono link e moduli GET: funzionano anche senza JavaScript.
 *
 * @package Ecomuseo_Patrimonio
 */

get_header();

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- filtri pubblici in sola lettura.
$f_p     = isset( $_GET['paesaggio'] ) ? sanitize_key( wp_unslash( $_GET['paesaggio'] ) ) : '';
$f_q     = isset( $_GET['quartiere'] ) ? sanitize_title( wp_unslash( $_GET['quartiere'] ) ) : '';
$f_t     = isset( $_GET['tipologia'] ) ? sanitize_title( wp_unslash( $_GET['tipologia'] ) ) : '';
$vista   = ( isset( $_GET['vista'] ) && 'mappa' === $_GET['vista'] ) ? 'mappa' : 'elenco';
// phpcs:enable
$f_p     = ecomuseo_paesaggio_nome( $f_p ) ? $f_p : '';
$archivio = get_post_type_archive_link( 'eco_bene' );
$base    = array_filter(
	array(
		'paesaggio' => $f_p,
		'quartiere' => $f_q,
		'tipologia' => $f_t,
		's'         => get_search_query(),
		'vista'     => 'mappa' === $vista ? 'mappa' : '',
	)
);
$url     = static fn( $over ) => add_query_arg( array_filter( array_merge( $base, $over ) ), $archivio );
$quartieri = get_terms( array( 'taxonomy' => 'eco_quartiere', 'hide_empty' => false ) );
$tipologie = get_terms( array( 'taxonomy' => 'eco_tipologia', 'hide_empty' => false, 'parent' => 0 ) );
global $wp_query;
$tot = (int) $wp_query->found_posts;
?>
<section class="pagehd band"><div class="wrap">
	<?php eco_crumb( array( array( 'Patrimonio', null ) ) ); ?>
	<h1>Patrimonio</h1>
	<p>Ogni bene ha una sola scheda, con un nucleo comune e una lettura per ciascun paesaggio. Scegli un paesaggio: le schede si presentano con la lettura che gli corrisponde e si aprono su quella sezione.</p>
</div></section>

<section class="band wrap">
	<div class="filters">
		<div>
			<div class="small mute" style="margin-bottom:6px">Paesaggio</div>
			<nav class="pfil" aria-label="Filtra per paesaggio">
				<a href="<?php echo esc_url( $url( array( 'paesaggio' => '' ) ) ); ?>"<?php echo $f_p ? '' : ' aria-current="true"'; ?>>Tutti</a>
				<?php foreach ( ecomuseo_paesaggi() as $k => $p ) : ?>
					<a href="<?php echo esc_url( $url( array( 'paesaggio' => $k ) ) ); ?>"<?php echo $f_p === $k ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $p['nome'] ); ?></a>
				<?php endforeach; ?>
			</nav>
		</div>
		<nav class="seg" aria-label="Vista">
			<a href="<?php echo esc_url( $url( array( 'vista' => '' ) ) ); ?>"<?php echo 'elenco' === $vista ? ' aria-current="true"' : ''; ?>>Elenco</a>
			<a href="<?php echo esc_url( $url( array( 'vista' => 'mappa' ) ) ); ?>"<?php echo 'mappa' === $vista ? ' aria-current="true"' : ''; ?>>Mappa</a>
		</nav>
	</div>

	<form class="sel" method="get" action="<?php echo esc_url( $archivio ); ?>" data-autosubmit>
		<?php if ( $f_p ) : ?><input type="hidden" name="paesaggio" value="<?php echo esc_attr( $f_p ); ?>"><?php endif; ?>
		<?php if ( 'mappa' === $vista ) : ?><input type="hidden" name="vista" value="mappa"><?php endif; ?>
		<label for="fq">Quartiere
			<select id="fq" name="quartiere">
				<option value="">Tutti i quartieri</option>
				<?php foreach ( $quartieri as $q ) : ?>
					<option value="<?php echo esc_attr( $q->slug ); ?>"<?php selected( $f_q, $q->slug ); ?>><?php echo esc_html( $q->name ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label for="ft">Tipo
			<select id="ft" name="tipologia">
				<option value="">Materiale e immateriale</option>
				<?php foreach ( $tipologie as $t ) : ?>
					<option value="<?php echo esc_attr( $t->slug ); ?>"<?php selected( $f_t, $t->slug ); ?>><?php echo esc_html( $t->name ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label for="fs">Cerca
			<input type="search" id="fs" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Nome del bene">
		</label>
		<button class="btn ghost" type="submit">Filtra</button>
	</form>

	<?php if ( $f_p ) : ?>
		<div class="door-note">Stai entrando dal <b>paesaggio <?php echo esc_html( mb_strtolower( ecomuseo_paesaggio_nome( $f_p ) ) ); ?></b>: ogni scheda mostra la sua <?php echo esc_html( ecomuseo_lettura_label( $f_p ) ); ?> e si apre su quella sezione.</div>
	<?php endif; ?>

	<p class="small mute"><?php echo esc_html( $tot . ( 1 === $tot ? ' bene' : ' beni' ) ); ?></p>

	<?php if ( ! have_posts() ) : ?>
		<div class="empty-l">Nessun bene con questi filtri. <a class="btn ghost" href="<?php echo esc_url( $archivio ); ?>" style="margin-left:8px">Azzera i filtri</a></div>
	<?php elseif ( 'mappa' === $vista ) : ?>
		<?php
		$ids = get_posts( array_merge( $wp_query->query_vars, array( 'posts_per_page' => -1, 'fields' => 'ids', 'paged' => 1, 'no_found_rows' => true ) ) );
		$geo = ecomuseo_geojson( $ids );
		if ( $f_p ) {
			foreach ( $geo['features'] as &$feat ) {
				$feat['properties']['url'] = ecomuseo_link_lettura( $feat['properties']['id'], $f_p );
			}
			unset( $feat );
		}
		?>
		<div class="mapbox"><?php eco_map( $geo['features'], array( 'label' => 'Mappa dei beni filtrati', 'labels' => true ) ); ?></div>
	<?php else : ?>
		<div class="grid">
			<?php
			while ( have_posts() ) :
				the_post();
				eco_card_bene( get_the_ID(), $f_p );
			endwhile;
			?>
		</div>
		<?php the_posts_pagination( array( 'prev_text' => '‹', 'next_text' => '›' ) ); ?>
	<?php endif; ?>
</section>
<?php
get_footer();
