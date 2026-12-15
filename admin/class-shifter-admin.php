<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @link  https://www.getshifter.io
 * @since 1.0.0
 *
 * @package    Shifter
 * @subpackage Shifter/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Shifter
 * @subpackage Shifter/admin
 * @author     DigitalCube <hello@getshifter.io>
 */
class Shifter_Admin {


	/**
	 * The ID of this plugin.
	 *
	 * @since  1.0.0
	 * @access private
	 * @var    string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since  1.0.0
	 * @access private
	 * @var    string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since 1.0.0
	 * @param string $plugin_name The name of this plugin.
	 * @param string $version     The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Display Container Time
	 *
	 * @since 1.0.0
	 */
	public function notice_shifter_dashboard_timer() {
		$bootup_filename = '../.bootup';
		$hard_limit      = 180;
		if ( empty( getenv( 'SHIFTER_LOCAL' ) ) ) {
			return;
		}

		if ( file_exists( $bootup_filename ) ) {
			$unixtime       = file_get_contents( $bootup_filename, true );
			$shifter_remain = $hard_limit - round( ( time() - intval( $unixtime ) ) / 60 );
			if ( $shifter_remain < 3 ) { ?>
				<div class="error">
					<ul>
						Notice: Shifter will power down WordPress in a few minutes. Please restart WordPress from the Shifter Dashboard.
					</ul>
				</div>
				<?php
			} elseif ( $shifter_remain < 30 ) {
				?>
				<div class="error">
					<ul>
						Notice: Shifter will power down WordPress in <?php echo esc_html( $shifter_remain ); ?> minutes. Please restart WordPress from the Shifter Dashboard.
					</ul>
				</div>
				<?php
			}
		}
	}

	/**
	 * Redis Cache Fix
	 *
	 * @since 1.0.0
	 * @param    string $option Redis Option.
	 * @param    string $old_value Old Value.
	 * @param    string $value Value.
	 */
	// phpcs:ignore
	public function option_cache_flush( $option, $old_value = '', $value = '' ) {
		if ( ! empty( $option ) ) {
			wp_cache_delete( $option, 'options' );
			foreach ( array( 'alloptions', 'notoptions' ) as $options_name ) {
				$options = wp_cache_get( $options_name, 'options' );
				if ( ! is_array( $options ) ) {
					$options = array();
				}
				if ( isset( $options[ $option ] ) ) {
					unset( $options[ $option ] );
					wp_cache_set( $options_name, $options, 'options' );
				}
				unset( $options );
			}
		}
	}


	/**
	 * Shifter Heartbeat
	 *
	 * @since 1.0.0
	 */
	public function shifter_heartbert_on_sitepreview_write_script() {
		if ( is_user_logged_in() ) {
			?>
			<script>
				function shifter_heartbert_getajax() {
					var xhr = new XMLHttpRequest();
					xhr.open("GET", "<?php echo esc_url( add_query_arg( 'action', 'nopriv_heartbeat', site_url( '/wp-admin/admin-ajax.php' ) ) ); ?>");
					xhr.send();
				}
				var shifterHB = setInterval("shifter_heartbert_getajax()", 30000);
				setTimeout(function() {
					clearInterval(shifterHB)
				}, 1500000);
			</script>
			<?php
		}
	}


	/**
	 * Shifter Mail From Helper
	 *
	 * @since 1.0.0
	 * @param string $email_address Email address.
	 */
	// phpcs:ignore
	public function shifter_mail_from( $email_address ) {
		return 'wordpress@app.getshifter.io';
	}

	/**
	 * Integrations between Shifter and Algolia Shared private function
	 *
	 * @param string $url URL strings.
	 * @return string Replaced URL from Shifter WP to Shifter CDN
	 *
	 * @since 1.1.1
	 */
	private function replace_url_to_public_domain( $url ) {
		$replaced_domain = getenv( 'SHIFTER_DOMAIN' );
		if ( ! $replaced_domain ) {
			$replaced_domain = getenv( 'CF_DOMAIN' );
		}
		if ( $replaced_domain ) {
			$parsed_url     = wp_parse_url( $url );
			$replace_target = $parsed_url['host'];
			if ( isset( $parsed_url['port'] ) && $parsed_url['port'] ) {
				$replace_target .= ":{$parsed_url['port']}";
			}
			return preg_replace( "#{$replace_target}#i", $replaced_domain, $url );
		}
		return $url;
	}

	/**
	 * Integrations between Shifter and Algolia for wp_posts items
	 *
	 * @param string $record Shared attrs.
	 *
	 * @since 1.0.0
	 */
	public function replace_algolia_posts_permalink( $record ) {
		$record['permalink'] = $this->replace_url_to_public_domain( $record['permalink'] );
		return $record;
	}
	/**
	 * Integrations between Shifter and Algolia for wp_terms items
	 *
	 * @param string $record Shared attrs.
	 *
	 * @since 1.1.0
	 */
	public function replace_algolia_terms_permalink( $record ) {
		$record['permalink'] = $this->replace_url_to_public_domain( $record['permalink'] );
		return $record;
	}

	/**
	 * Integrations between Shifter and Algolia for wp_users items
	 *
	 * @param string $record Shared attrs.
	 *
	 * @since 1.1.0
	 */
	public function replace_algolia_users_posts_url( $record ) {
		$record['posts_url'] = $this->replace_url_to_public_domain( $record['posts_url'] );
		return $record;
	}

	/**
	 * Shifter Icon
	 *
	 * Returns the Shifter logo as an SVG data URI for the admin menu.
	 * WordPress renders only `data:image/svg+xml;base64,` icons as a background
	 * image; any other data URI (such as PNG) goes through esc_url(), which
	 * strips the `data:` scheme, so the icon would not be shown.
	 *
	 * @since 1.0.0
	 * @since 1.3.7 Use an SVG data URI instead of PNG.
	 *
	 * @return string SVG data URI.
	 */
	public function shifter_icon() {
		return 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAzNiA0NiI+PHBhdGggZmlsbD0iI0Y4MEE1QiIgZD0iTTUuODkzIDM0LjcyN0gyOC4zOEMyOC4zOCA0MC45NSAyMy4zNDEgNDYgMTcuMTMyIDQ2Yy02LjIxIDAtMTEuMjM5LTUuMDUtMTEuMjM5LTExLjI3M3ptMTkuODI2LTIyLjc3djEwLjc3OGwxMC4yOS0xMC43NzdoLTEwLjI5em0tNS4wNTUgMGgtNy4wNTZ2MTkuNWg3LjA1NnYtMTkuNXpNMTAuNTIgMEgwdjEwLjUzN2gxMC41MlYwek05LjAzMiAxOC41NThhMy43ODEgMy43ODEgMCAwMC0zLjc3Mi0zLjc4NCAzLjc3NiAzLjc3NiAwIDAwLTMuNzcyIDMuNzg0QTMuNzgxIDMuNzgxIDAgMDA1LjI2IDIyLjM0YTMuNzc2IDMuNzc2IDAgMDAzLjc3Mi0zLjc4NHoiLz48L3N2Zz4=';
	}

	/**
	 * Shifter Admin Page
	 *
	 * @since 1.0.0
	 */
	public function shifter_mu_admin() {
		echo "<div class='wrap'>";
		echo '<h1>' . esc_html__( 'Shifter', 'shifter-mu-admin' ) . '</h1>';
		echo "<div class='card'>
			 <h2 class='title'>Generator Settings</h2>
			 <span>Customize your static site generator settings for faster build times.</span>
			 <p class='submit'><a class='button button-primary' href='admin.php?page=shifter-settings'>Generator Settings</a></p>
		 </div>";
		echo "<div class='card'>
			 <h2 class='title'>Docs & Support</h2>
			 <span>Need help with something or have a question? Check out our documentation or contact support for more help.</span>
			 <p class='submit'><a target='_blank' rel='noopener noreferrer' class='button button-primary' href='https://support.getshifter.io'>Docs & Support</a></p>
		 </div>";
		echo "<div class='card'>
		 <h2 class='title'>Shifter Blog</h2>
		 <span>Learn about WordPress, static site generators, case studies and features sites, upcoming WordCamp events, and the latest news from Shifter.</span>
		 <p class='submit'><a class='button button-primary' target='_blank' rel='noopener noreferrer' href='https://www.getshifter.io/blog'>Shifter Blog</a></p>
	 </div>";
		echo '</div>';
	}

	/**
	 * Shifter Settings Page
	 *
	 * @since 1.0.0
	 */
	public function shifter_mu_admin_page() {
		add_menu_page(
			'Shifter',
			'Shifter',
			'manage_options',
			'shifter',
			array(
				$this,
				'shifter_mu_admin',
			),
			$this->shifter_icon()
		);
	}

	/**
	 * Hide upgrade notice
	 *
	 * @since  1.0.3
	 */
	public function hide_update_notice() {
		remove_action( 'admin_notices', 'update_nag', 3 );
	}

	/**
	 * Remove Core Update
	 *
	 * @since  1.0.4
	 */
	public function remove_core_updates() {
		global $wp_version;
		return (object) array(
			'last_checked'    => time(),
			'version_checked' => $wp_version,
			'updates'         => array(),
		);
	}
}
