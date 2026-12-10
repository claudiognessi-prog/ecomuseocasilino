<?php
/**
 * /quartieri/: i quartieri del territorio sulla mappa.
 *
 * @package Ecomuseo_Patrimonio
 */

get_header();
$quartieri = get_terms( array( 'taxonomy' => 'eco_quartiere', 'hide_empty' => false ) );
$aree      = array();
foreach ( $quartieri as $q ) {
	$g = ecomuseo_quartiere_geometria( $q->term_id );
	if ( $g ) {
		$aree[] = array( 'geometry' => $g, 'nome' => $q->name, 'url' => get_term_link( $q ) );
	}
}
$geo = ecomuseo_geojson();
?>
<section class="pagehd band"><div class="wrap">
	<?php eco_crumb( array( array( 'Quartieri', null ) ) ); ?>
	<h1>Quartieri</h1>
	<p>Il territorio dell'Ecomuseo attraversa <?php echo esc_html( count( $quartieri ) ); ?> quartieri di Roma est. Scegli un quartiere per vedere i suoi beni, i paesaggi che vi prevalgono e i percorsi che lo attraversano.</p>
</div></section>
<section class="band wrap"><div class="qgrid">
	<div class="mapbox"><?php eco_map( $geo['features'], array( 'areas' => $aree, 'label' => 'Mappa dei quartieri e dei beni' ) ); ?></div>
	<div>
		<ul class="qlist">
			<?php foreach ( $quartieri as $q ) : ?>
				<li><a href="<?php echo esc_url( get_term_link( $q ) ); ?>"><span><?php echo esc_html( $q->name ); ?></span><span class="small mute"><?php echo esc_html( $q->count . ( 1 === (int) $q->count ? ' bene' : ' beni' ) ); ?></span></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
</div></section>
<?php
get_footer();
