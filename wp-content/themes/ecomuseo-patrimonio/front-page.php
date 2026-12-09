<?php
/**
 * Home: mappa del patrimonio, tre porte (cosa, dove, come), schede, percorsi, news.
 *
 * @package Ecomuseo_Patrimonio
 */

if ( ! eco_has_plugin() ) {
	require __DIR__ . '/index.php';
	return;
}

get_header();

$n_quartieri = (int) wp_count_terms( array( 'taxonomy' => 'eco_quartiere', 'hide_empty' => false ) );
$n_percorsi  = (int) wp_count_posts( 'eco_percorso' )->publish;
$beni        = get_posts( array( 'post_type' => 'eco_bene', 'posts_per_page' => 4 ) );
$percorsi    = get_posts( array( 'post_type' => 'eco_percorso', 'posts_per_page' => 3 ) );
$news        = get_posts( array( 'post_type' => 'post', 'posts_per_page' => 3 ) );
$news_page   = get_option( 'page_for_posts' );
$geo         = ecomuseo_geojson();
?>
<section class="hero"><div class="wrap">
	<div class="txt">
		<p class="kick"><?php echo esc_html( eco_mod( 'eco_hero_kicker' ) ); ?></p>
		<h1><?php echo esc_html( eco_mod( 'eco_hero_title' ) ); ?></h1>
		<p style="margin-top:14px"><?php echo esc_html( eco_mod( 'eco_hero_text' ) ); ?></p>
		<div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px">
			<a class="btn" href="<?php echo esc_url( get_post_type_archive_link( 'eco_bene' ) ); ?>">Esplora il patrimonio</a>
			<a class="btn ghost" href="<?php echo esc_url( get_post_type_archive_link( 'eco_percorso' ) ); ?>">I percorsi</a>
		</div>
	</div>
	<div class="hmap"><?php eco_map( $geo['features'], array( 'label' => 'Mappa dei beni del territorio' ) ); ?></div>
</div></section>

<nav class="doors" aria-label="Tre porte sul patrimonio">
	<a class="door" href="<?php echo esc_url( get_post_type_archive_link( 'eco_bene' ) ); ?>"><div class="q">Cosa</div><h3>Sei paesaggi</h3><p class="mute small">Antropologico, archeologico, artistico, naturalistico, storico, urbanistico: sei sguardi sullo stesso bene.</p></a>
	<a class="door" href="<?php echo esc_url( home_url( '/quartieri/' ) ); ?>"><div class="q">Dove</div><h3><?php echo esc_html( $n_quartieri ); ?> quartieri</h3><p class="mute small">Il patrimonio di ogni quartiere sulla mappa.</p></a>
	<a class="door" href="<?php echo esc_url( get_post_type_archive_link( 'eco_percorso' ) ); ?>"><div class="q">Come</div><h3><?php echo esc_html( $n_percorsi . ( 1 === $n_percorsi ? ' percorso' : ' percorsi' ) ); ?></h3><p class="mute small">Itinerari nati dalla partecipazione, da attraversare con una passeggiata patrimoniale.</p></a>
</nav>

<?php if ( $beni ) : ?>
<section class="band wrap">
	<div class="sechd"><h2>Dal patrimonio</h2><a href="<?php echo esc_url( get_post_type_archive_link( 'eco_bene' ) ); ?>">Tutte le schede</a></div>
	<div class="grid"><?php foreach ( $beni as $b ) { eco_card_bene( $b->ID ); } ?></div>
</section>
<?php endif; ?>

<?php if ( $percorsi ) : ?>
<section class="band" style="background:var(--soft)"><div class="wrap">
	<div class="sechd"><h2>Percorsi</h2><a href="<?php echo esc_url( get_post_type_archive_link( 'eco_percorso' ) ); ?>">Tutti i percorsi</a></div>
	<div class="grid"><?php foreach ( $percorsi as $p ) { eco_card_percorso( $p->ID ); } ?></div>
</div></section>
<?php endif; ?>

<?php if ( $news ) : ?>
<section class="band wrap">
	<div class="sechd"><h2>News</h2><?php if ( $news_page ) : ?><a href="<?php echo esc_url( get_permalink( $news_page ) ); ?>">Tutte le news</a><?php endif; ?></div>
	<div class="news">
		<?php
		foreach ( $news as $n ) :
			$cat = get_the_category( $n->ID );
			?>
			<article>
				<p class="kick"><?php echo esc_html( $cat ? $cat[0]->name : get_the_date( '', $n ) ); ?></p>
				<h3><a href="<?php echo esc_url( get_permalink( $n ) ); ?>"><?php echo esc_html( get_the_title( $n ) ); ?></a></h3>
				<a href="<?php echo esc_url( get_permalink( $n ) ); ?>" aria-label="<?php echo esc_attr( 'Leggi: ' . get_the_title( $n ) ); ?>">Leggi</a>
			</article>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>
<?php
get_footer();
