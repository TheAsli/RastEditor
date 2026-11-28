<?php
/**
 * RastEditor branding layer.
 *
 * Applies the RastEditor product identity (name, menu labels, version and the
 * mandatory credit footer) on top of the builder runtime without touching the
 * engine internals. Loaded by the main plugin file before the core boots.
 *
 * @package RastEditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'RASTEDITOR_VERSION' ) ) {
	return;
}

define( 'RASTEDITOR_VERSION', '1.0.0' );
define( 'RASTEDITOR_BRAND_NAME', 'RastEditor' );
define( 'RASTEDITOR_BRAND_CREDIT', '© Argneshin · Coded by AsliCode' );
define( 'RASTEDITOR_BRAND_FOOTER', RASTEDITOR_BRAND_CREDIT . ' · RastEditor v' . RASTEDITOR_VERSION );

/**
 * Replace builder brand names inside a display string.
 *
 * @param string $text Text to rebrand.
 * @return string
 */
function rasteditor_rebrand_text( $text ) {
	if ( ! is_string( $text ) || '' === $text ) {
		return $text;
	}

	return str_replace(
		[ 'Elementor Pro', 'Elementor', 'ELEMENTOR' ],
		[ 'RastEditor Pro', 'RastEditor', 'RASTEDITOR' ],
		$text
	);
}

/**
 * Rebrand plugin metadata shown on the Plugins screen.
 *
 * @param array $plugins Plugin list.
 * @return array
 */
function rasteditor_filter_plugin_metadata( $plugins ) {
	if ( ! is_array( $plugins ) ) {
		return $plugins;
	}

	$map = [
		'rasteditor/rasteditor.php'         => [
			'Name'        => 'RastEditor',
			'PluginURI'   => 'https://argneshin.com/rasteditor',
			'Description' => 'RastEditor is the Argneshin visual page builder: drag and drop editing, responsive controls, global styles, reusable components and a full design system. Built for the Argneshin platform by AsliCode.',
			'Author'      => 'Argneshin',
			'AuthorURI'   => 'https://argneshin.com',
			'Version'     => RASTEDITOR_VERSION,
		],
		'rasteditor-pro/rasteditor-pro.php' => [
			'Name'        => 'RastEditor Pro',
			'PluginURI'   => 'https://argneshin.com/rasteditor',
			'Description' => 'RastEditor Pro adds theme building, popups, forms, dynamic content, WooCommerce building and the full Pro widget library to RastEditor.',
			'Author'      => 'Argneshin',
			'AuthorURI'   => 'https://argneshin.com',
			'Version'     => RASTEDITOR_VERSION,
		],
	];

	foreach ( $map as $basename => $fields ) {
		if ( isset( $plugins[ $basename ] ) ) {
			$plugins[ $basename ] = array_merge( $plugins[ $basename ], $fields );
		}

		// Fallback when the plugin directory was renamed on install.
		foreach ( $plugins as $key => $plugin ) {
			if ( $key === $basename ) {
				continue;
			}
			if ( isset( $plugin['Name'] ) && in_array( $plugin['Name'], [ 'Elementor', 'Elementor Pro' ], true ) ) {
				$plugins[ $key ] = array_merge( $plugin, $fields );
			}
		}
	}

	return $plugins;
}
add_filter( 'all_plugins', 'rasteditor_filter_plugin_metadata' );

/**
 * Rebrand translated strings that belong to the builder text domains.
 *
 * @param string $translation Translated text.
 * @param string $text        Original text.
 * @param string $domain      Text domain.
 * @return string
 */
function rasteditor_filter_gettext( $translation, $text, $domain ) {
	if ( ! in_array( $domain, [ 'elementor', 'elementor-pro', 'elementor-pro-features' ], true ) ) {
		return $translation;
	}

	return rasteditor_rebrand_text( $translation );
}
add_filter( 'gettext', 'rasteditor_filter_gettext', 20, 3 );

/**
 * Rebrand translated strings with context.
 *
 * @param string $translation Translated text.
 * @param string $text        Original text.
 * @param string $context     Translation context.
 * @param string $domain      Text domain.
 * @return string
 */
function rasteditor_filter_gettext_with_context( $translation, $text, $context, $domain ) {
	if ( ! in_array( $domain, [ 'elementor', 'elementor-pro' ], true ) ) {
		return $translation;
	}

	return rasteditor_rebrand_text( $translation );
}
add_filter( 'gettext_with_context', 'rasteditor_filter_gettext_with_context', 20, 4 );

/**
 * Rebrand plural translations.
 *
 * @param string $translation Translated text.
 * @param string $single      Single form.
 * @param string $plural      Plural form.
 * @param int    $number      Number.
 * @param string $domain      Text domain.
 * @return string
 */
function rasteditor_filter_ngettext( $translation, $single, $plural, $number, $domain ) {
	if ( ! in_array( $domain, [ 'elementor', 'elementor-pro' ], true ) ) {
		return $translation;
	}

	return rasteditor_rebrand_text( $translation );
}
add_filter( 'ngettext', 'rasteditor_filter_ngettext', 20, 5 );

/**
 * Print the mandatory editor footer badge.
 *
 * @return void
 */
function rasteditor_print_editor_footer() {
	?>
	<div id="rasteditor-brand-footer" role="contentinfo">
		<span class="rasteditor-brand-footer__name"><?php echo esc_html( RASTEDITOR_BRAND_NAME ); ?> <span class="rasteditor-brand-footer__version">v<?php echo esc_html( RASTEDITOR_VERSION ); ?></span></span>
		<span class="rasteditor-brand-footer__credit"><?php echo esc_html( RASTEDITOR_BRAND_CREDIT ); ?></span>
	</div>
	<style>
		#rasteditor-brand-footer{position:fixed;inset-inline:0;bottom:0;z-index:999999;display:flex;align-items:center;justify-content:space-between;gap:12px;height:28px;padding:0 14px;background:#0f1115;color:#d7dbe0;font:500 11px/28px -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;letter-spacing:.2px;border-top:1px solid #262b33;direction:ltr}
		#rasteditor-brand-footer .rasteditor-brand-footer__name{font-weight:700;color:#fff}
		#rasteditor-brand-footer .rasteditor-brand-footer__version{font-weight:500;color:#9aa4b2}
		#rasteditor-brand-footer .rasteditor-brand-footer__credit{color:#c8ced7}
		@media (max-width:600px){#rasteditor-brand-footer{font-size:10px;padding:0 8px}}
	</style>
	<script>
	( function () {
		var brand = <?php echo wp_json_encode( RASTEDITOR_BRAND_NAME ); ?>;
		var version = <?php echo wp_json_encode( RASTEDITOR_VERSION ); ?>;
		var root = document.getElementById( 'elementor-editor-wrapper' ) || document.body;
		var skip = { SCRIPT: 1, STYLE: 1, TEXTAREA: 1, INPUT: 1, SELECT: 1, OPTION: 1, CODE: 1, PRE: 1 };

		function rebrandText( value ) {
			return value.replace( /Elementor Pro/g, brand + ' Pro' ).replace( /Elementor/g, brand );
		}

		function walk( node ) {
			if ( ! node ) {
				return;
			}
			if ( node.nodeType === 3 ) {
				var next = rebrandText( node.nodeValue );
				if ( next !== node.nodeValue ) {
					node.nodeValue = next;
				}
				return;
			}
			if ( node.nodeType !== 1 || skip[ node.tagName ] ) {
				return;
			}
			[ 'title', 'aria-label', 'alt', 'placeholder', 'data-tooltip' ].forEach( function ( attr ) {
				var value = node.getAttribute && node.getAttribute( attr );
				if ( value ) {
					var next = rebrandText( value );
					if ( next !== value ) {
						node.setAttribute( attr, next );
					}
				}
			} );
			[].slice.call( node.childNodes ).forEach( walk );
		}

		function run() {
			walk( root );
			var title = document.title.replace( /Elementor Pro/g, brand + ' Pro' ).replace( /Elementor/g, brand );
			if ( title !== document.title ) {
				document.title = title;
			}
			var logo = document.querySelector( '.elementor-app-bar__logo, #elementor-editor-wrapper [class*="logo"]' );
			if ( logo && logo.tagName === 'A' ) {
				logo.setAttribute( 'href', '#' );
				logo.setAttribute( 'aria-label', brand + ' v' + version );
			}
		}

		var scheduled = false;
		function schedule() {
			if ( scheduled ) {
				return;
			}
			scheduled = true;
			window.requestAnimationFrame( function () {
				scheduled = false;
				run();
			} );
		}

		if ( window.MutationObserver ) {
			new MutationObserver( schedule ).observe( root, { childList: true, subtree: true } );
		}
		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', run );
		} else {
			run();
		}
		window.addEventListener( 'load', run );
	} )();
	</script>
	<?php
}
add_action( 'elementor/editor/footer', 'rasteditor_print_editor_footer' );

/**
 * Print the mandatory credit footer on builder-rendered front-end pages.
 *
 * @return void
 */
function rasteditor_print_frontend_footer() {
	if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance->documents ) ) {
		return;
	}

	$post_id = get_the_ID();
	if ( ! $post_id ) {
		return;
	}

	$document = \Elementor\Plugin::$instance->documents->get( $post_id );
	if ( ! $document || ! method_exists( $document, 'is_built_with_elementor' ) || ! $document->is_built_with_elementor() ) {
		return;
	}
	?>
	<div class="rasteditor-credit" role="contentinfo">
		<span><?php echo esc_html( RASTEDITOR_BRAND_CREDIT ); ?></span>
		<span class="rasteditor-credit__version">RastEditor v<?php echo esc_html( RASTEDITOR_VERSION ); ?></span>
	</div>
	<style>
		.rasteditor-credit{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:6px 14px;padding:10px 16px;background:#0f1115;color:#c8ced7;font:500 11px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;text-align:center;direction:ltr}
		.rasteditor-credit__version{color:#9aa4b2}
	</style>
	<?php
}
add_action( 'wp_footer', 'rasteditor_print_frontend_footer', 99 );

/**
 * Replace the admin menu icon with the RastEditor mark.
 *
 * @return void
 */
function rasteditor_admin_branding_css() {
	$mark = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#0f1115"/><path d="M7 18V6h5.2c2.5 0 4 1.4 4 3.6 0 1.6-.8 2.7-2.2 3.2l2.6 5.2h-2.8l-2.2-4.7H9.4V18H7zm2.4-6.7h2.5c1.2 0 1.9-.6 1.9-1.7 0-1.1-.7-1.6-1.9-1.6H9.4v3.3z" fill="#fff"/></svg>' );
	?>
	<style>
		#adminmenu .toplevel_page_elementor .wp-menu-image,
		#adminmenu .toplevel_page_elementor .wp-menu-image img {
			background-image: url("<?php echo esc_attr( $mark ); ?>") !important;
			background-size: 20px 20px !important;
			background-position: center !important;
			background-repeat: no-repeat !important;
		}
		#adminmenu .toplevel_page_elementor .wp-menu-image img { opacity: 0 !important; }
	</style>
	<?php
}
add_action( 'admin_head', 'rasteditor_admin_branding_css' );
