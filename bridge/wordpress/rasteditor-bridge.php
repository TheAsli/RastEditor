<?php
/**
 * Plugin Name: RastEditor Bridge
 * Description: Signed REST bridge that lets a Laravel application embed the RastEditor editor and read rendered pages.
 * Version: 1.0.0
 * Author: Argneshin
 * Author URI: https://argneshin.com
 * Requires PHP: 7.4
 *
 * Install as a must-use plugin: wp-content/mu-plugins/rasteditor-bridge.php
 *
 * Required constants in wp-config.php:
 *   define( 'RASTEDITOR_BRIDGE_SECRET', '...' );            // shared with Laravel
 *   define( 'RASTEDITOR_BRIDGE_ORIGINS', 'https://app.example.com' ); // comma separated
 * Optional:
 *   define( 'RASTEDITOR_BRIDGE_USER', 'admin' );            // WP login used for editor sessions
 *
 * @package RastEditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Signed REST bridge for the RastEditor editor backend.
 */
final class RastEditor_Bridge {

	const REST_NAMESPACE = 'rasteditor-bridge/v1';
	const VERSION        = '1.0.0';
	const MAX_SKEW       = 300;
	const TOKEN_TTL      = 120;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', [ __CLASS__, 'register_routes' ] );
		add_action( 'init', [ __CLASS__, 'maybe_login' ], 1 );
		add_action( 'admin_init', [ __CLASS__, 'allow_iframe' ], 1 );
		add_action( 'elementor/editor/footer', [ __CLASS__, 'print_parent_bridge' ], 30 );
	}

	/**
	 * Shared secret configured in wp-config.php.
	 *
	 * @return string
	 */
	public static function secret() {
		$secret = defined( 'RASTEDITOR_BRIDGE_SECRET' ) ? (string) RASTEDITOR_BRIDGE_SECRET : '';

		return (string) apply_filters( 'rasteditor_bridge_secret', $secret );
	}

	/**
	 * Origins allowed to frame the editor.
	 *
	 * @return string[]
	 */
	public static function origins() {
		$raw = defined( 'RASTEDITOR_BRIDGE_ORIGINS' ) ? (string) RASTEDITOR_BRIDGE_ORIGINS : '';
		$raw = (string) apply_filters( 'rasteditor_bridge_origins', $raw );
		$out = [];

		foreach ( explode( ',', $raw ) as $origin ) {
			$origin = untrailingslashit( trim( $origin ) );
			if ( '' !== $origin && preg_match( '#^https?://[^/]+$#', $origin ) ) {
				$out[] = $origin;
			}
		}

		return array_values( array_unique( $out ) );
	}

	/**
	 * WordPress user used for editor sessions.
	 *
	 * @return WP_User|null
	 */
	public static function editor_user() {
		$login = defined( 'RASTEDITOR_BRIDGE_USER' ) ? (string) RASTEDITOR_BRIDGE_USER : '';
		$user  = '' !== $login ? get_user_by( 'login', $login ) : false;

		if ( ! $user ) {
			$admins = get_users(
				[
					'role'    => 'administrator',
					'number'  => 1,
					'orderby' => 'ID',
					'order'   => 'ASC',
				]
			);
			$user = $admins ? $admins[0] : null;
		}

		return $user instanceof WP_User ? $user : null;
	}

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public static function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/health',
			[
				'methods'             => 'GET',
				'callback'            => [ __CLASS__, 'route_health' ],
				'permission_callback' => '__return_true',
			]
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/pages',
			[
				'methods'             => 'GET',
				'callback'            => [ __CLASS__, 'route_pages' ],
				'permission_callback' => [ __CLASS__, 'authorize' ],
			]
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/pages/(?P<id>\d+)',
			[
				'methods'             => 'GET',
				'callback'            => [ __CLASS__, 'route_page' ],
				'permission_callback' => [ __CLASS__, 'authorize' ],
				'args'                => [
					'id' => [
						'required'          => true,
						'validate_callback' => static function ( $value ) {
							return ctype_digit( (string) $value );
						},
					],
				],
			]
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/editor-session',
			[
				'methods'             => 'POST',
				'callback'            => [ __CLASS__, 'route_editor_session' ],
				'permission_callback' => [ __CLASS__, 'authorize' ],
			]
		);
	}

	/**
	 * Verify the HMAC signature of a bridge request.
	 *
	 * Signature payload: METHOD \n ROUTE \n TIMESTAMP \n sha256(body)
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public static function authorize( $request ) {
		$secret = self::secret();

		if ( '' === $secret ) {
			return new WP_Error(
				'rasteditor_bridge_unconfigured',
				'RASTEDITOR_BRIDGE_SECRET is not configured.',
				[ 'status' => 503 ]
			);
		}

		$timestamp = (int) $request->get_header( 'x-rasteditor-timestamp' );
		$signature = (string) $request->get_header( 'x-rasteditor-signature' );

		if ( ! $timestamp || '' === $signature ) {
			return new WP_Error( 'rasteditor_bridge_unsigned', 'Missing signature headers.', [ 'status' => 401 ] );
		}

		if ( abs( time() - $timestamp ) > self::MAX_SKEW ) {
			return new WP_Error( 'rasteditor_bridge_expired', 'Signature timestamp is outside the allowed window.', [ 'status' => 401 ] );
		}

		$payload = implode(
			"\n",
			[
				strtoupper( $request->get_method() ),
				$request->get_route(),
				(string) $timestamp,
				hash( 'sha256', (string) $request->get_body() ),
			]
		);

		$expected = hash_hmac( 'sha256', $payload, $secret );

		if ( ! hash_equals( $expected, strtolower( $signature ) ) ) {
			return new WP_Error( 'rasteditor_bridge_bad_signature', 'Invalid signature.', [ 'status' => 401 ] );
		}

		return true;
	}

	/**
	 * Public health endpoint.
	 *
	 * @return WP_REST_Response
	 */
	public static function route_health() {
		return new WP_REST_Response(
			[
				'ok'        => true,
				'bridge'    => self::VERSION,
				'wordpress' => get_bloginfo( 'version' ),
				'elementor' => defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : null,
				'rasteditor'=> defined( 'RASTEDITOR_VERSION' ) ? RASTEDITOR_VERSION : null,
				'configured'=> '' !== self::secret(),
				'namespaces'=> [ self::REST_NAMESPACE ],
			],
			200
		);
	}

	/**
	 * List pages built with the editor.
	 *
	 * @return WP_REST_Response
	 */
	public static function route_pages() {
		$posts = get_posts(
			[
				'post_type'        => [ 'page', 'post' ],
				'post_status'      => [ 'publish', 'draft', 'private', 'pending' ],
				'posts_per_page'   => 100,
				'orderby'          => 'modified',
				'order'            => 'DESC',
				'meta_key'         => '_elementor_edit_mode', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => 'builder', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'suppress_filters' => false,
			]
		);

		$items = [];

		foreach ( $posts as $post ) {
			$items[] = self::page_summary( $post );
		}

		return new WP_REST_Response( [ 'items' => $items ], 200 );
	}

	/**
	 * Return one page with rendered HTML, editor data and assets.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function route_page( $request ) {
		$id   = (int) $request['id'];
		$post = get_post( $id );

		if ( ! $post || ! in_array( $post->post_type, [ 'page', 'post' ], true ) ) {
			return new WP_Error( 'rasteditor_bridge_not_found', 'Page not found.', [ 'status' => 404 ] );
		}

		$html  = '';
		$styles = [];

		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->frontend ) ) {
			$html = (string) \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id, true );
			$styles = self::collect_elementor_styles();
		}

		if ( '' === trim( $html ) ) {
			$html = (string) apply_filters( 'the_content', $post->post_content );
		}

		$data_raw = get_post_meta( $id, '_elementor_data', true );
		$data     = is_string( $data_raw ) ? json_decode( $data_raw, true ) : $data_raw;

		return new WP_REST_Response(
			array_merge(
				self::page_summary( $post ),
				[
					'html'   => $html,
					'data'   => is_array( $data ) ? $data : [],
					'styles' => $styles,
				]
			),
			200
		);
	}

	/**
	 * Create a one-time editor login URL.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function route_editor_session( $request ) {
		$params = (array) $request->get_json_params();

		if ( empty( $params ) ) {
			$params = (array) $request->get_params();
		}

		$page_id  = isset( $params['page_id'] ) ? (int) $params['page_id'] : 0;
		$post     = $page_id ? get_post( $page_id ) : null;
		$user     = self::editor_user();

		if ( ! $post || ! in_array( $post->post_type, [ 'page', 'post' ], true ) ) {
			return new WP_Error( 'rasteditor_bridge_not_found', 'Page not found.', [ 'status' => 404 ] );
		}

		if ( ! $user ) {
			return new WP_Error( 'rasteditor_bridge_no_user', 'No editor user is configured.', [ 'status' => 503 ] );
		}

		$return_url = isset( $params['return_url'] ) ? esc_url_raw( (string) $params['return_url'] ) : '';
		$home_host  = wp_parse_url( home_url(), PHP_URL_HOST );
		$return_host = $return_url ? wp_parse_url( $return_url, PHP_URL_HOST ) : '';

		if ( $return_url && $return_host !== $home_host ) {
			$return_url = '';
		}

		$token   = wp_generate_password( 48, false, false );
		$payload = [
			'user_id'    => $user->ID,
			'page_id'    => $page_id,
			'return_url' => $return_url,
		];

		set_transient( 'rasteditor_bridge_' . hash( 'sha256', $token ), $payload, self::TOKEN_TTL );

		return new WP_REST_Response(
			[
				'url'      => add_query_arg( 'rasteditor_bridge_token', rawurlencode( $token ), home_url( '/' ) ),
				'expires'  => self::TOKEN_TTL,
				'page_id'  => $page_id,
				'edit_url' => admin_url( 'post.php?post=' . $page_id . '&action=elementor' ),
			],
			200
		);
	}

	/**
	 * Consume the one-time token and sign the editor user in.
	 *
	 * @return void
	 */
	public static function maybe_login() {
		if ( ! isset( $_GET['rasteditor_bridge_token'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$token = sanitize_text_field( wp_unslash( $_GET['rasteditor_bridge_token'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$key   = 'rasteditor_bridge_' . hash( 'sha256', $token );
		$data  = get_transient( $key );
		delete_transient( $key );

		if ( ! is_array( $data ) || empty( $data['user_id'] ) ) {
			wp_die( 'This editor link is invalid or has expired.', 'RastEditor Bridge', [ 'response' => 403 ] );
		}

		$user = get_user_by( 'id', (int) $data['user_id'] );

		if ( ! $user || ! user_can( $user, 'edit_posts' ) ) {
			wp_die( 'The editor user is not allowed to edit content.', 'RastEditor Bridge', [ 'response' => 403 ] );
		}

		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, false, is_ssl() );

		$target = ! empty( $data['return_url'] )
			? $data['return_url']
			: admin_url( 'post.php?post=' . (int) $data['page_id'] . '&action=elementor' );

		wp_safe_redirect( $target );
		exit;
	}

	/**
	 * Allow the editor to be framed by the configured Laravel origins.
	 *
	 * @return void
	 */
	public static function allow_iframe() {
		if ( ! is_admin() ) {
			return;
		}

		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$is_builder = ( 'elementor' === $action ) || ( '' !== $page && 0 === strpos( $page, 'elementor' ) );

		if ( ! $is_builder ) {
			return;
		}

		remove_action( 'admin_init', 'send_frame_options_header' );

		$origins = self::origins();

		if ( $origins ) {
			header( 'Content-Security-Policy: frame-ancestors \'self\' ' . implode( ' ', $origins ) );
		} else {
			header( 'Content-Security-Policy: frame-ancestors \'self\'' );
		}
	}

	/**
	 * Small postMessage bridge between the embedded editor and the Laravel panel.
	 *
	 * @return void
	 */
	public static function print_parent_bridge() {
		$origins = self::origins();
		$origin  = $origins ? $origins[0] : '';
		?>
		<script>
		( function () {
			if ( window.parent === window ) {
				return;
			}
			var target = <?php echo wp_json_encode( $origin ); ?>;
			var send = function ( type, data ) {
				var message = Object.assign( { type: type, version: <?php echo wp_json_encode( self::VERSION ); ?> }, data || {} );
				try {
					window.parent.postMessage( message, target || '*' );
				} catch ( error ) {}
			};

			var pageId = <?php echo (int) ( isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : get_the_ID() ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>;

			send( 'rasteditor:ready', { pageId: pageId } );
			window.addEventListener( 'load', function () {
				send( 'rasteditor:ready', { pageId: pageId } );
			} );

			window.addEventListener( 'message', function ( event ) {
				if ( target && event.origin !== target ) {
					return;
				}
				if ( ! event.data || 'rasteditor:save' !== event.data.type ) {
					return;
				}
				try {
					window.$e.run( 'document/save/update' ).then( function () {
						send( 'rasteditor:saved' );
					} ).catch( function () {
						send( 'rasteditor:error', { message: 'save-failed' } );
					} );
				} catch ( error ) {
					send( 'rasteditor:error', { message: String( error ) } );
				}
			} );

			window.addEventListener( 'beforeunload', function () {
				send( 'rasteditor:closed' );
			} );
		} )();
		</script>
		<?php
	}

	/**
	 * Summary shared by list and single responses.
	 *
	 * @param WP_Post $post Post.
	 * @return array
	 */
	private static function page_summary( $post ) {
		return [
			'id'        => (int) $post->ID,
			'title'     => get_the_title( $post ),
			'slug'      => $post->post_name,
			'status'    => $post->post_status,
			'type'      => $post->post_type,
			'modified'  => get_post_modified_time( 'c', true, $post ),
			'permalink' => get_permalink( $post ),
			'edit_url'  => admin_url( 'post.php?post=' . $post->ID . '&action=elementor' ),
		];
	}

	/**
	 * Collect front-end styles enqueued by the rendered document.
	 *
	 * @return array
	 */
	private static function collect_elementor_styles() {
		global $wp_styles;

		if ( ! $wp_styles instanceof WP_Styles ) {
			return [];
		}

		$urls = [];

		foreach ( (array) $wp_styles->done as $handle ) {
			if ( empty( $wp_styles->registered[ $handle ]->src ) ) {
				continue;
			}

			$src = (string) $wp_styles->registered[ $handle ]->src;

			if ( false === strpos( $src, '/elementor/' ) && false === strpos( $src, 'google-fonts' ) && false === strpos( $src, '/uploads/elementor/' ) ) {
				continue;
			}

			if ( 0 === strpos( $src, '//' ) ) {
				$src = set_url_scheme( $src );
			} elseif ( 0 === strpos( $src, '/' ) ) {
				$src = home_url( $src );
			}

			$urls[ $handle ] = $src;
		}

		return array_values( array_unique( $urls ) );
	}
}

RastEditor_Bridge::init();
