<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label><span class="screen-reader-text">Suchbegriff</span><input type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Suchbegriff" required></label>
	<button type="submit" class="button">Suchen</button>
</form>
