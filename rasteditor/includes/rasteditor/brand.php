<?php
/**
 * RastEditor branding layer.
 *
 * Applies the RastEditor product identity (name, menu labels, logo, version and
 * the mandatory credit footer) on top of the builder runtime without touching
 * the engine internals. Loaded by the main plugin file before the core boots.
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
define( 'RASTEDITOR_LANGUAGES_PATH', dirname( __DIR__, 2 ) . '/languages' );

/**
 * Locale used by the builder interface.
 *
 * Defaults to Persian and can be changed with the `RASTEDITOR_LOCALE`
 * constant or the `rasteditor_ui_locale` filter.
 *
 * @return string
 */
function rasteditor_get_ui_locale() {
	$locale = defined( 'RASTEDITOR_LOCALE' ) ? (string) RASTEDITOR_LOCALE : 'fa_IR';

	return (string) apply_filters( 'rasteditor_ui_locale', $locale );
}

/**
 * Whether the current request renders a builder screen.
 *
 * Works during plugin load (before the admin screen API is available) so the
 * locale can be forced before Elementor registers its editor assets.
 *
 * @return bool
 */
function rasteditor_is_builder_request() {
	if ( ! is_admin() ) {
		return false;
	}

	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'elementor' === $action || 0 === strpos( $action, 'elementor_' ) ) {
		return true;
	}

	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '' !== $page && 0 === strpos( $page, 'elementor' ) ) {
		return true;
	}

	return false;
}

/**
 * Switch builder requests to the RastEditor UI locale.
 *
 * The editor ships its own Persian translation (PHP + JS) so the interface no
 * longer depends on a language pack being installed in wp-content/languages.
 *
 * @return void
 */
function rasteditor_bootstrap_locale() {
	$locale = rasteditor_get_ui_locale();

	if ( '' === $locale || ! rasteditor_is_builder_request() ) {
		return;
	}

	add_filter( 'pre_determine_locale', function () use ( $locale ) {
		return $locale;
	} );

	$mofile = RASTEDITOR_LANGUAGES_PATH . '/elementor-' . $locale . '.mo';
	if ( is_readable( $mofile ) ) {
		load_textdomain( 'elementor', $mofile, $locale );
	}

	// Elementor and WordPress derive their RTL stylesheets and markup
	// direction from this global, so set it from the requested locale.
	$is_rtl = in_array( substr( $locale, 0, 2 ), [ 'fa', 'ar', 'he' ], true );
	$is_rtl = (bool) apply_filters( 'rasteditor_ui_is_rtl', $is_rtl, $locale );

	$GLOBALS['text_direction'] = $is_rtl ? 'rtl' : 'ltr';
}
rasteditor_bootstrap_locale();

add_action( 'init', function () {
	if ( ! is_admin() || ! rasteditor_is_builder_request() ) {
		return;
	}

	load_plugin_textdomain( 'elementor', false, plugin_basename( dirname( __DIR__, 2 ) ) . '/languages' );

	if ( isset( $GLOBALS['wp_locale'] ) && method_exists( $GLOBALS['wp_locale'], 'init' ) ) {
		$GLOBALS['wp_locale']->init();
	}
}, 1 );

/**
 * Serve script translations from the plugin instead of wp-content/languages.
 *
 * WordPress looks for `elementor-{locale}-{hash}.json` in the global language
 * directory; redirect those lookups to the copy bundled with RastEditor.
 *
 * @param string|false $file   Translation file path.
 * @param string       $handle Script handle.
 * @param string       $domain Text domain.
 * @return string|false
 */
function rasteditor_filter_script_translation_file( $file, $handle, $domain ) {
	if ( 'elementor' !== $domain || ! is_string( $file ) || '' === $file ) {
		return $file;
	}

	$candidate = RASTEDITOR_LANGUAGES_PATH . '/' . basename( $file );

	return is_readable( $candidate ) ? $candidate : $file;
}
add_filter( 'load_script_translation_file', 'rasteditor_filter_script_translation_file', 10, 3 );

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
		[ 'Elementor Pro', 'Elementor', 'ELEMENTOR', 'المنتور پرو', 'المنتور' ],
		[ 'RastEditor Pro', 'RastEditor', 'RASTEDITOR', 'RastEditor Pro', 'RastEditor' ],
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
			'Description' => 'RastEditor is the Argneshin visual page builder: drag and drop editing, responsive controls, global styles, reusable components and a complete design system. Built for the Argneshin platform by AsliCode.',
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
 * Rebrand the browser tab title of builder admin screens.
 *
 * @param string $admin_title Admin page title.
 * @return string
 */
function rasteditor_filter_admin_title( $admin_title ) {
	return rasteditor_rebrand_text( $admin_title );
}
add_filter( 'admin_title', 'rasteditor_filter_admin_title', 20 );

/**
 * Whether the current admin screen belongs to the builder.
 *
 * @return bool
 */
function rasteditor_is_builder_admin_screen() {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '' !== $page && false !== strpos( $page, 'elementor' ) ) {
		return true;
	}

	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'elementor' === $action ) {
		return true;
	}

	if ( function_exists( 'get_current_screen' ) ) {
		$screen = get_current_screen();
		if ( $screen && false !== strpos( (string) $screen->id, 'elementor' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * JavaScript that keeps the builder UI free of the upstream brand.
 *
 * Rebrands text nodes, accessible labels, image/SVG titles and the logo mark
 * itself, and re-runs whenever the editor re-renders.
 *
 * @return string
 */
	function rasteditor_get_brand_script() {
	ob_start();
	?>
	<script>
	( function () {
		var brand = <?php echo wp_json_encode( RASTEDITOR_BRAND_NAME ); ?>;
		var version = <?php echo wp_json_encode( RASTEDITOR_VERSION ); ?>;
			var skip = { SCRIPT: 1, STYLE: 1, NOSCRIPT: 1, TEMPLATE: 1, TEXTAREA: 1, INPUT: 1, SELECT: 1, OPTION: 1, CODE: 1, PRE: 1 };

		function rebrandText( value ) {
			return value.replace( /Elementor Pro/g, brand + ' Pro' )
				.replace( /Elementor/g, brand )
				.replace( /المنتور پرو/g, brand + ' Pro' )
				.replace( /المنتور/g, brand );
		}

		function markLogo() {
			document.querySelectorAll( 'svg title' ).forEach( function ( title ) {
				if ( ! /RastEditor Logo|Elementor Logo|لوگو/i.test( title.textContent ) ) {
					return;
				}
				var svg = title.closest( 'svg' );
				var button = svg ? svg.closest( 'button' ) : null;
				if ( ! button ) {
					return;
				}
				if ( ! button.classList.contains( 'rasteditor-brand-logo' ) ) {
					button.classList.add( 'rasteditor-brand-logo' );
				}
				if ( button.getAttribute( 'aria-label' ) !== brand + ' Logo' ) {
					button.setAttribute( 'aria-label', brand + ' Logo' );
				}
			} );

			document.querySelectorAll( 'button[aria-label*="لوگو"], button[aria-label*="Logo"]' ).forEach( function ( button ) {
				if ( ! button.classList.contains( 'rasteditor-brand-logo' ) ) {
					button.classList.add( 'rasteditor-brand-logo' );
				}
				button.setAttribute( 'aria-label', brand + ' Logo' );
			} );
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
			walk( document.body );
			markLogo();
			var title = rebrandText( document.title );
			if ( title !== document.title ) {
				document.title = title;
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
			new MutationObserver( schedule ).observe( document.body, {
				childList: true,
				subtree: true,
				characterData: true,
				attributes: true,
				attributeFilter: [ 'title', 'aria-label', 'alt', 'placeholder', 'data-tooltip' ]
			} );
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
	return ob_get_clean();
}

/**
 * Print the mandatory editor footer badge and the rebrand script.
 *
 * @return void
 */
function rasteditor_print_editor_footer() {
	?>
	<div id="rasteditor-brand-footer" role="contentinfo">
		<span class="rasteditor-brand-footer__name"><?php echo esc_html( RASTEDITOR_BRAND_NAME ); ?> <span class="rasteditor-brand-footer__version">v<?php echo esc_html( RASTEDITOR_VERSION ); ?></span></span>
		<span class="rasteditor-brand-footer__credit"><?php echo esc_html( RASTEDITOR_BRAND_CREDIT ); ?></span>
	</div>
	<?php echo rasteditor_get_brand_css(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<style>
		#rasteditor-brand-footer{position:fixed;inset-inline:0;bottom:0;z-index:999999;display:flex;align-items:center;justify-content:space-between;gap:12px;height:28px;padding:0 14px;background:#0f1115;color:#d7dbe0;font:500 11px/28px -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;letter-spacing:.2px;border-top:1px solid #262b33;direction:ltr}
		#rasteditor-brand-footer .rasteditor-brand-footer__name{font-weight:700;color:#fff}
		#rasteditor-brand-footer .rasteditor-brand-footer__version{font-weight:500;color:#9aa4b2}
		#rasteditor-brand-footer .rasteditor-brand-footer__credit{color:#c8ced7}
		@media (max-width:600px){#rasteditor-brand-footer{font-size:10px;padding:0 8px}}
	</style>
	<?php
	echo rasteditor_get_brand_script(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'elementor/editor/footer', 'rasteditor_print_editor_footer' );

/**
 * Rebrand builder admin screens (onboarding, settings, apps).
 *
 * @return void
 */
function rasteditor_print_admin_brand_script() {
	if ( ! rasteditor_is_builder_admin_screen() ) {
		return;
	}

	echo rasteditor_get_brand_css(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo rasteditor_get_brand_script(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'admin_footer', 'rasteditor_print_admin_brand_script' );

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
function rasteditor_get_brand_css() {
	$mark = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="#0f1115"/><path d="M7 18V6h5.2c2.5 0 4 1.4 4 3.6 0 1.6-.8 2.7-2.2 3.2l2.6 5.2h-2.8l-2.2-4.7H9.4V18H7zm2.4-6.7h2.5c1.2 0 1.9-.6 1.9-1.7 0-1.1-.7-1.6-1.9-1.6H9.4v3.3z" fill="#fff"/></svg>' );
	$logo_mark = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><circle cx="16" cy="16" r="16" fill="#0f1115"/><path d="M10.2 8.4h3.1v15.2h-3.1z" fill="#fff"/><path d="M13.3 8.4h5.6c3.5 0 5.6 1.9 5.6 4.9 0 2.2-1.1 3.8-3 4.5l3.3 5.8h-3.5l-3-5.4h-1.9v5.4h-3.1V8.4zm3.1 2.8v5.3h2.2c1.6 0 2.5-.9 2.5-2.6s-.9-2.7-2.5-2.7h-2.2z" fill="#fff"/></svg>' );

	ob_start();
	?>
	<style>
		#adminmenu li[class*="toplevel_page_elementor"] .wp-menu-image,
		#adminmenu li[class*="toplevel_page_elementor"] .wp-menu-image img {
			background-image: url("<?php echo esc_attr( $mark ); ?>") !important;
			background-size: 20px 20px !important;
			background-position: center !important;
			background-repeat: no-repeat !important;
		}
		#adminmenu li[class*="toplevel_page_elementor"] .wp-menu-image img { opacity: 0 !important; }
		#adminmenu li[class*="toplevel_page_elementor"] .wp-menu-image:before { content: "" !important; }
		button[aria-label*="Logo"], button[aria-label*="لوگو"], .rasteditor-brand-logo { position: relative; }
		button[aria-label*="Logo"] svg, button[aria-label*="لوگو"] svg, .rasteditor-brand-logo svg { visibility: hidden !important; }
		button[aria-label*="Logo"]::after, button[aria-label*="لوگو"]::after, .rasteditor-brand-logo::after {
			content: "";
			position: absolute;
			inset: 0;
			margin: auto;
			width: 26px;
			height: 26px;
			background: url("<?php echo esc_attr( $logo_mark ); ?>") center / contain no-repeat;
		}
	</style>
	<?php
	return ob_get_clean();
}

/**
 * Print the admin menu icon style on regular admin screens.
 *
 * @return void
 */
function rasteditor_admin_branding_css() {
	echo rasteditor_get_brand_css(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'admin_head', 'rasteditor_admin_branding_css' );
