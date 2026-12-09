<?php
/**
 * Un quartiere: mappa, descrizione, paesaggi presenti, beni e percorsi.
 *
 * @package Ecomuseo_Patrimonio
 */

get_header();
$q         = get_queried_object();
$quartieri = get_terms( array( 'taxonomy' => 'eco_quartiere', 'hide_empty' => false ) );
$beni      = get_posts(
	array(
		'post_type'      => 'eco_bene',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'tax_query'      => array( array( 'taxonomy' => 'eco_quartiere', 'terms' => $q->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	)
);
$ids = wp_list_pluck( $beni, 'ID' );

// Quanti beni per paesaggio.
$conta = array();
foreach ( ecomuseo_paesaggi() as $k => $p ) {
	$conta[ $k ] = 0;
}
foreach ( $ids as $b ) {
	foreach ( array_keys( ecomuseo_get_letture( $b ) ) as $k ) {
		++$conta[ $k ];
	}
}
$max = max( 1, max( $conta ) );

// Percorsi che passano da almeno un bene del quartiere.
$percorsi = array();
foreach ( $ids as $b ) {
	foreach ( ecomuseo_get_percorsi_del_bene( $b ) as $p ) {
		if ( 'publish' === $p->post_status ) {
			$percorsi[ $p->ID ] = $p;
		}
	}
}
$area = ecomuseo_quartiere_geometria( $q->term_id );
$geo  = $ids ? ecomuseo_geojson( $ids ) : array( 'features' => array() );
?>
<section class="pagehd band"><div class="wrap">
	<?php eco_crumb( array( array( 'Quartieri', home_url( '/quartieri/' ) ), array( $q->name, null ) ) ); ?>
	<p class="kick">Quartiere</p>
	<h1><?php echo esc_html( $q->name ); ?></h1>
</div></section>
<section class="band wrap"><div class="qgrid">
	<div>
		<div class="mapbox"><?php eco_map( $geo['features'], array( 'area' => $area, 'labels' => true, 'label' => 'Mappa del quartiere ' . $q->name ) ); ?></div>
		<nav class="qpick" aria-label="Scegli il quartiere">
			<?php foreach ( $quartieri as $x ) : ?>
				<a href="<?php echo esc_url( get_term_link( $x ) ); ?>"<?php echo $x->term_id === $q->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $x->name ); ?></a>
			<?php endforeach; ?>
		</nav>
	</div>
	<div class="qpanel">
		<?php if ( $q->description ) : ?><div class="entry"><?php echo wp_kses_post( wpautop( $q->description ) ); ?></div><?php endif; ?>

		<h3 style="font-size:22px;margin-top:18px">Paesaggi presenti</h3>
		<div class="bars">
			<?php foreach ( $conta as $k => $n ) : ?>
				<div class="bar"><span><?php echo esc_html( ecomuseo_paesaggio_nome( $k ) ); ?></span><span class="t"><i style="width:<?php echo esc_attr( round( $n / $max * 100 ) ); ?>%"></i></span><span class="v"><?php echo esc_html( $n ); ?></span></div>
			<?php endforeach; ?>
		</div>

		<h3 style="font-size:22px;margin-bottom:6px"><?php echo esc_html( count( $beni ) . ( 1 === count( $beni ) ? ' bene' : ' beni' ) ); ?></h3>
		<ul class="qlist">
			<?php foreach ( $beni as $b ) : ?>
				<li><a href="<?php echo esc_url( get_permalink( $b ) ); ?>"><span><?php echo esc_html( get_the_title( $b ) ); ?></span><span class="small mute"><?php echo esc_html( eco_sottotipo( $b->ID ) ); ?></span></a></li>
			<?php endforeach; ?>
			<?php if ( ! $beni ) : ?><li class="mute" style="padding:10px 0">Nessuna scheda pubblicata in questo quartiere.</li><?php endif; ?>
		</ul>

		<?php if ( $percorsi ) : ?>
			<h3 style="font-size:22px;margin:20px 0 8px">Percorsi che lo attraversano</h3>
			<div class="chips"><?php foreach ( $percorsi as $p ) : ?><a class="chip" href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a><?php endforeach; ?></div>
		<?php endif; ?>

		<p style="margin-top:20px"><a class="btn ghost" href="<?php echo esc_url( add_query_arg( 'quartiere', $q->slug, get_post_type_archive_link( 'eco_bene' ) ) ); ?>">Tutte le schede del quartiere</a></p>
	</div>
</div></section>
<?php
get_footer();
