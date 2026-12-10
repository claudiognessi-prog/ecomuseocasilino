<?php
/**
 * Piè di pagina per gli indici in PHP: lo stesso piè di pagina a blocchi del resto del sito.
 *
 * @package Ecomuseo_Patrimonio
 */
?>
</main>
<?php echo do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
