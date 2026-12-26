	</div>
</main>
<footer class="site-footer">
	<div class="container site-footer__inner">
		<?php dynamic_sidebar( 'footer-sidebar' ); ?>
	</div>
	<div class="container site-footer__bottom"><?php echo wp_kses_post( get_theme_mod( 'efg_copyright', '© ' . get_bloginfo( 'name' ) ) ); ?></div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
