</main>
<footer class="site-footer">
	<div class="wrap site-footer__inner">
		<div class="site-footer__row">
			<?php echo nrm_lockup( 'reversed' ); ?>
			<nav class="footer-nav" aria-label="Footer">
				<?php $nrm_pages = nrm_pages_nav(); ?>
				<?php if ( $nrm_pages ) : ?>
					<?php foreach ( $nrm_pages as $nrm_item ) : ?>
						<a href="<?php echo esc_url( $nrm_item['url'] ); ?>"><?php echo esc_html( $nrm_item['label'] ); ?></a>
					<?php endforeach; ?>
				<?php else : ?>
					<?php foreach ( nrm_nav_items() as $hash => $label ) : ?>
						<a href="<?php echo esc_url( nrm_anchor( $hash ) ); ?>"><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				<?php endif; ?>
			</nav>
		</div>
		<nav class="footer-sites" aria-label="Now titles">
			<?php foreach ( nrm_get_titles() as $t ) : ?>
				<?php if ( $t['live'] && $t['url'] ) : ?>
					<a href="<?php echo esc_url( $t['url'] ); ?>"><?php echo esc_html( wp_parse_url( $t['url'], PHP_URL_HOST ) ); ?></a>
				<?php endif; ?>
			<?php endforeach; ?>
		</nav>
		<p class="site-footer__legal">
			<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> Now Regional Media &middot; nowregionalmedia.com.au</span>
			<?php $nrm_terms = get_page_by_path( 'terms' ); // 1.3.1: Terms of Trade, linked from every Now checkout and invoice. ?>
			<?php if ( $nrm_terms && 'publish' === $nrm_terms->post_status ) : ?>
				<a href="<?php echo esc_url( get_permalink( $nrm_terms ) ); ?>">Terms</a>
			<?php endif; ?>
			<?php $privacy = get_option( 'wp_page_for_privacy_policy' ); ?>
			<?php if ( $privacy && 'publish' === get_post_status( $privacy ) ) : ?>
				<a href="<?php echo esc_url( get_permalink( $privacy ) ); ?>">Privacy</a>
			<?php endif; ?>
		</p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
