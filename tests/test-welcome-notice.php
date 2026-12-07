<?php
/**
 * Welcome notice integration tests.
 *
 * @package fork
 */

class Test_Welcome_Notice extends WP_UnitTestCase {

	private $saved_screen;
	private $saved_scripts;
	private $saved_styles;
	private $plugin_file;
	private $created_plugin = false;

	public function set_up() {
		parent::set_up();
		$this->saved_screen  = get_current_screen();
		$this->saved_scripts = wp_scripts();
		$this->saved_styles  = wp_styles();
		$this->plugin_file   = WP_PLUGIN_DIR . '/otter-blocks/otter-blocks.php';
		$this->assertFalse( file_exists( dirname( $this->plugin_file ) ), 'These tests require an isolated plugin directory without Otter.' );
		$GLOBALS['wp_scripts'] = new WP_Scripts();
		$GLOBALS['wp_styles']  = new WP_Styles();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		set_current_screen( 'dashboard' );
		delete_option( Fork\Constants::CACHE_KEYS['dismissed-welcome-notice'] );
		update_option( 'fork_install', time() );
		update_option( 'active_plugins', array() );
	}

	public function tear_down() {
		if ( $this->created_plugin ) {
			unlink( $this->plugin_file );
			rmdir( dirname( $this->plugin_file ) );
		}
		$GLOBALS['current_screen'] = $this->saved_screen;
		$GLOBALS['wp_scripts']     = $this->saved_scripts;
		$GLOBALS['wp_styles']      = $this->saved_styles;
		parent::tear_down();
	}

	public function test_installed_inactive_otter_offers_activation() {
		wp_mkdir_p( dirname( $this->plugin_file ) );
		file_put_contents( $this->plugin_file, "<?php\n/* Plugin Name: Otter Blocks test fixture */\n" );
		$this->created_plugin = true;
		ob_start();
		( new Fork\Admin() )->render_welcome_notice();
		$html = ob_get_clean();

		$this->assertNotFalse( strpos( $html, 'Activate Otter Blocks' ) );
		$this->assertFalse( strpos( $html, 'Install &amp; Activate Otter Blocks' ) );
		$this->assertNotFalse( strpos( wp_scripts()->get_data( 'fork-welcome-notice', 'data' ), '"otterStatus":"installed"' ) );
	}

	public function test_missing_otter_offers_installation() {
		ob_start();
		( new Fork\Admin() )->render_welcome_notice();
		$html = ob_get_clean();

		$this->assertNotFalse( strpos( $html, 'Install &amp; Activate Otter Blocks' ) );
		$this->assertNotFalse( strpos( wp_scripts()->get_data( 'fork-welcome-notice', 'data' ), '"otterStatus":"not-installed"' ) );
	}

	/**
	 * @dataProvider notice_requests
	 */
	public function test_notice_requests_report_whether_they_were_saved( $handler, $nonce_action, $option, $value, $nonce_kind ) {
		$saved_post = $_POST;
		$_POST     = array();
		delete_option( $option );
		if ( 'valid' === $nonce_kind ) {
			$_POST['nonce'] = wp_create_nonce( $nonce_action );
		} elseif ( 'invalid' === $nonce_kind ) {
			$_POST['nonce'] = 'expired-or-invalid';
		}
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', function () {
			return function ( $message, $title, $args ) {
				throw new RuntimeException( (string) ( $args['response'] ?? 200 ) );
			};
		} );

		$status = null;
		ob_start();
		try {
			( new Fork\Admin() )->$handler();
		} catch ( RuntimeException $exception ) {
			$status = (int) $exception->getMessage();
		} finally {
			$body  = ob_get_clean();
			$_POST = $saved_post;
		}

		$this->assertSame( 'valid' === $nonce_kind ? 200 : 403, $status );
		$this->assertSame( 'valid' === $nonce_kind ? $value : false, get_option( $option ) );
		if ( 'set_otter_ref' === $handler && 'valid' === $nonce_kind ) {
			$this->assertSame( array( 'success' => true ), json_decode( $body, true ) );
		}
	}

	public function notice_requests() {
		$handlers = array(
			'welcome dismissal' => array( 'remove_welcome_notice', 'fork-dismiss-welcome-notice', Fork\Constants::CACHE_KEYS['dismissed-welcome-notice'], 'yes' ),
			'design dismissal'  => array( 'remove_design_pack_notice', 'fork-dismiss-design-pack-notice', Fork\Constants::CACHE_KEYS['dismissed-fse-design-pack-notice'], 'yes' ),
			'otter reference'   => array( 'set_otter_ref', 'fork-set-otter-ref', Fork\Admin::OTTER_REF, 'fork' ),
		);
		$cases    = array();
		foreach ( $handlers as $name => $args ) {
			foreach ( array( 'valid', 'invalid', 'missing' ) as $nonce_kind ) {
				$cases[ $name . ' ' . $nonce_kind ] = array_merge( $args, array( $nonce_kind ) );
			}
		}
		return $cases;
	}
}
