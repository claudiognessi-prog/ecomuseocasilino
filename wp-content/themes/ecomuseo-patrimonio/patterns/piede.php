<?php
/**
 * Title: Piè di pagina
 * Slug: ecomuseo-patrimonio/piede
 * Inserter: no
 *
 * @package Ecomuseo_Patrimonio
 */

$eco_link = static fn( $path ) => esc_url( home_url( $path ) );
?>
<!-- wp:group {"align":"full","className":"site-footer","backgroundColor":"nero","textColor":"bianco","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull site-footer has-bianco-color has-nero-background-color has-text-color has-background"><!-- wp:columns {"align":"wide"} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"50%"} -->
<div class="wp-block-column" style="flex-basis:50%"><!-- wp:site-logo {"width":180,"className":"flogo"} /-->

<!-- wp:site-tagline {"fontSize":"small"} /--></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading">Patrimonio</h4>
<!-- /wp:heading -->

<!-- wp:list {"className":"is-style-default"} -->
<ul class="wp-block-list is-style-default"><!-- wp:list-item -->
<li><a href="<?php echo $eco_link( '/patrimonio/' ); ?>">Tutte le schede</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $eco_link( '/percorsi/' ); ?>">Percorsi</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $eco_link( '/quartieri/' ); ?>">Quartieri</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $eco_link( '/fonti/' ); ?>">Fonti</a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":4} -->
<h4 class="wp-block-heading">L'Ecomuseo</h4>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><a href="<?php echo $eco_link( '/' ); ?>">Home</a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:group {"align":"wide","className":"lic","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide lic"><!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">Contenuti con licenza CC BY-NC-SA 4.0.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
