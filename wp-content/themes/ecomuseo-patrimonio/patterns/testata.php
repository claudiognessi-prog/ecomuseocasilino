<?php
/**
 * Title: Testata
 * Slug: ecomuseo-patrimonio/testata
 * Inserter: no
 *
 * I link sono scritti qui in PHP perché il sito può stare in una sottocartella
 * (lo staging è in /staging/): home_url() li rende giusti ovunque.
 *
 * @package Ecomuseo_Patrimonio
 */

$eco_link = static fn( $path ) => esc_url( home_url( $path ) );
$eco_news = get_option( 'page_for_posts' ) ? get_permalink( get_option( 'page_for_posts' ) ) : '';
?>
<!-- wp:group {"className":"hd","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group hd"><!-- wp:site-logo {"width":220,"shouldSyncIcon":false} /-->

<!-- wp:navigation {"overlayMenu":"mobile","className":"main","layout":{"type":"flex","justifyContent":"right"}} -->
<!-- wp:navigation-link {"label":"Patrimonio","url":"<?php echo $eco_link( '/patrimonio/' ); ?>","kind":"custom","isTopLevelLink":true} /-->
<!-- wp:navigation-link {"label":"Percorsi","url":"<?php echo $eco_link( '/percorsi/' ); ?>","kind":"custom","isTopLevelLink":true} /-->
<!-- wp:navigation-link {"label":"Quartieri","url":"<?php echo $eco_link( '/quartieri/' ); ?>","kind":"custom","isTopLevelLink":true} /-->
<?php if ( $eco_news ) : ?>
<!-- wp:navigation-link {"label":"News","url":"<?php echo esc_url( $eco_news ); ?>","kind":"custom","isTopLevelLink":true} /-->
<?php endif; ?>
<!-- /wp:navigation --></div>
<!-- /wp:group -->
