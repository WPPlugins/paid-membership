<?php
/** Native discovery block over the existing public catalog. */
namespace VideoWhisper\PaidContent;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Catalog_Block {
	/** Resolve nested/synced blocks before headers; complexity fallback only disables caching. */
	private static function contains( $content ) {
		$queue = array( $content ); $seen = array(); $count = 0;
		while ( $queue ) {
			$blocks = parse_blocks( array_shift( $queue ) );
			while ( $blocks ) {
				$block = array_pop( $blocks );
				if ( ++$count > 200 || in_array( $block['blockName'], array( 'videowhisper/content-catalog' ), true ) ) { return true; }
				foreach ( $block['innerBlocks'] as $inner ) { $blocks[] = $inner; }
				if ( 'core/block' === $block['blockName'] ) {
					$id = (int) ( $block['attrs']['ref'] ?? 0 );
					if ( $id && ! isset( $seen[ $id ] ) ) { $seen[ $id ] = true; $post = get_post( $id ); if ( $post && 'wp_block' === $post->post_type ) { $queue[] = $post->post_content; } }
				}
			}
		}
		return false;
	}
	public static function frontend() {
		$post = get_queried_object();
		if ( ! is_singular() || ! $post instanceof \WP_Post || ! self::contains( $post->post_content ) ) { return; }
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Recognized cache-plugin integration constant.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
		nocache_headers();
		Content_Catalog::navigation_assets();
	}
	public static function attributes() {
		$a = array();
		foreach ( array( 'layout', 'type', 'author_id', 'category_id', 'tags', 'name', 'order_by' ) as $key ) { $a[ $key ] = array( 'type' => 'string', 'default' => '' ); }
		foreach ( array( 'perpage' => 8, 'perrow' => 0, 'select_layout' => 1, 'select_type' => 1, 'select_access' => 1, 'select_category' => 1, 'select_order' => 1, 'select_name' => 1, 'select_tags' => 1 ) as $key => $value ) { $a[ $key ] = array( 'type' => 'number', 'default' => $value ); }
		return $a;
	}
	public static function register() {
		$file = dirname( __DIR__ ) . '/paid-membership.php';
		wp_register_script( 'vwpm-editor-search', plugins_url( 'interface/editor-search.js', $file ), array( 'wp-element', 'wp-components', 'wp-i18n', 'wp-api-fetch' ), '4.20.0', true );
		wp_set_script_translations( 'vwpm-editor-search', 'paid-membership', dirname( __DIR__ ) . '/languages' );
		wp_register_script( 'vwpm-catalog-block', plugins_url( 'interface/catalog-block.js', $file ), array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render', 'vwpm-editor-search' ), '4.20.0', true );
		wp_register_style( 'vwpm-catalog-block', plugins_url( 'interface/catalog-block.css', $file ), array(), '4.20.0' );
		wp_register_style( 'vwpm-block-ui', plugins_url( 'interface/semantic/semantic.min.css', $file ), array(), '2.8.8' );
		wp_register_style( 'vwpm-block-catalog', plugins_url( 'interface/content-catalog.css', $file ), array(), '4.20.0' );
		$types = array( array( 'value' => '', 'label' => __( 'All configured content', 'paid-membership' ) ) );
		foreach ( Content_Catalog::public_types() as $type ) { $object = get_post_type_object( $type ); if ( $object ) { $types[] = array( 'value' => $type, 'label' => $object->labels->name ); } }
		wp_add_inline_script( 'vwpm-catalog-block', 'window.vwpmCatalogBlock=' . wp_json_encode( array( 'attributes' => self::attributes(), 'types' => $types ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
		wp_set_script_translations( 'vwpm-catalog-block', 'paid-membership', dirname( __DIR__ ) . '/languages' );
		register_block_type( dirname( __DIR__ ) . '/interface/catalog-block', array( 'attributes' => self::attributes(), 'render_callback' => array( __CLASS__, 'render' ) ) );
	}
	/** Fixed public scope: stored block attributes cannot request buyer/creator workspaces. */
	public static function normalize( $input ) {
		$input = is_array( $input ) ? $input : array(); $out = array();
		foreach ( self::attributes() as $key => $spec ) {
			$v = $input[ $key ] ?? $spec['default'];
			if ( 'string' === $spec['type'] ) { if ( ! is_string( $v ) ) { continue; } $v = sanitize_text_field( substr( $v, 0, 200 ) ); if ( '' !== $v ) { $out[ $key ] = $v; } }
			else { $out[ $key ] = is_numeric( $v ) ? (int) $v : $spec['default']; }
		}
		$out['perpage'] = max( 1, min( 100, $out['perpage'] ) ); $out['perrow'] = max( 0, min( 12, $out['perrow'] ) );
		return $out;
	}
	public static function render( $attributes ) {
		$a = self::normalize( $attributes );
		$preview = is_admin() || wp_is_rest_endpoint();
		if ( $preview ) { foreach ( array( 'select_layout', 'select_type', 'select_access', 'select_category', 'select_order', 'select_name', 'select_tags', 'select_page' ) as $k ) { $a[ $k ] = 0; } $a['menu'] = 0; $a['tabs'] = 0; $a['include_css'] = 0; nocache_headers(); }
		$html = Content_Catalog::shortcode( $a );
		if ( $preview ) { $html = wp_kses_post( preg_replace( '#<(script|style)\b[^>]*>.*?</\1>#is', '', $html ) ); }
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}
}
add_action( 'init', array( __NAMESPACE__ . '\\Catalog_Block', 'register' ), 20 );

add_action( 'template_redirect', array( __NAMESPACE__ . '\\Catalog_Block', 'frontend' ), 1 );
