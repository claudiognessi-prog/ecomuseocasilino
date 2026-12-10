<?php
/**
 * Title: Home dell'Ecomuseo
 * Slug: ecomuseo-patrimonio/home
 * Categories: ecomuseo, featured
 * Block Types: core/post-content
 * Post Types: page
 * Description: Prima versione della home: mappa, tre porte, paesaggi, schede, percorsi e news. Ogni parte si può spostare, togliere o modificare.
 *
 * @package Ecomuseo_Patrimonio
 */

$eco_link = static fn( $path ) => esc_url( home_url( $path ) );
?>
<!-- wp:group {"align":"full","className":"hero","backgroundColor":"oliva","textColor":"nero","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"0"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull hero has-nero-color has-oliva-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:0"><!-- wp:columns {"verticalAlignment":"bottom","align":"wide","style":{"spacing":{"blockGap":{"left":"28px"}}}} -->
<div class="wp-block-columns alignwide are-vertically-aligned-bottom"><!-- wp:column {"verticalAlignment":"bottom","width":"42%","className":"txt"} -->
<div class="wp-block-column is-vertically-aligned-bottom txt" style="flex-basis:42%"><!-- wp:paragraph {"className":"kick"} -->
<p class="kick">Ecomuseo Casilino ad Duas Lauros</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Un museo diffuso tra Porta Maggiore e Centocelle</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size">Luoghi, memorie e pratiche di nove quartieri di Roma est, raccolti in schede e in percorsi costruiti con le comunità.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo $eco_link( '/patrimonio/' ); ?>">Esplora il patrimonio</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo $eco_link( '/percorsi/' ); ?>">I percorsi</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"bottom","width":"58%","className":"hmap"} -->
<div class="wp-block-column is-vertically-aligned-bottom hmap" style="flex-basis:58%"><!-- wp:ecomuseo/mappa {"contenuto":"tutti","altezza":420,"align":""} /--></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:ecomuseo/porte {"align":"full"} /-->

<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"},"blockGap":"var:preset|spacing|60"}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:ecomuseo/paesaggi /-->

<!-- wp:ecomuseo/elenco-beni /--></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","backgroundColor":"chiaro","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-chiaro-background-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:ecomuseo/elenco-percorsi /--></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:heading {"align":"wide"} -->
<h2 class="wp-block-heading alignwide">News</h2>
<!-- /wp:heading -->

<!-- wp:query {"queryId":7,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","inherit":false},"align":"wide","className":"news"} -->
<div class="wp-block-query alignwide news"><!-- wp:post-template {"layout":{"type":"grid","columnCount":3}} -->
<!-- wp:group {"className":"news-item","layout":{"type":"default"}} -->
<div class="wp-block-group news-item"><!-- wp:post-date {"className":"kick"} /-->

<!-- wp:post-title {"level":3,"isLink":true} /-->

<!-- wp:read-more {"content":"Leggi"} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --></div>
<!-- /wp:query --></div>
<!-- /wp:group -->
