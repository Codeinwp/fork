<?php
/**
 * Editor stylesheet integration tests.
 *
 * @package fork
 */

class Test_Editor_Assets extends WP_UnitTestCase {

	private $saved_screen;
	private $saved_styles;
	private $saved_direction;

	public function set_up() {
		parent::set_up();
		$this->saved_screen    = get_current_screen();
		$this->saved_styles    = wp_styles();
		$this->saved_direction = $GLOBALS['wp_locale']->text_direction;
		$GLOBALS['wp_styles']  = new WP_Styles();
		wp_scripts();
	}

	public function tear_down() {
		$GLOBALS['current_screen']            = $this->saved_screen;
		$GLOBALS['wp_styles']                 = $this->saved_styles;
		$GLOBALS['wp_locale']->text_direction = $this->saved_direction;
		parent::tear_down();
	}

	/**
	 * @dataProvider editor_contexts
	 */
	public function test_canvas_styles_are_collected_for_the_iframe( $screen, $direction, $filename ) {
		set_current_screen( $screen );
		get_current_screen()->is_block_editor( true );
		$GLOBALS['wp_locale']->text_direction = $direction;

		$assets = _wp_get_iframed_editor_assets();

		$this->assertNotFalse( strpos( $assets['styles'], FORK_URL . 'assets/css/build/' . $filename ) );
		$this->assertFalse( has_action( 'enqueue_block_editor_assets', array( Fork\Core::get_instance(), 'add_editor_styles' ) ) );
	}

	public function editor_contexts() {
		return array(
			'post editor LTR' => array( 'post', 'ltr', 'editor.css' ),
			'post editor RTL' => array( 'post', 'rtl', 'editor-rtl.css' ),
			'site editor LTR' => array( 'site-editor', 'ltr', 'editor.css' ),
			'site editor RTL' => array( 'site-editor', 'rtl', 'editor-rtl.css' ),
		);
	}

	public function test_canvas_styles_are_not_enqueued_on_the_front_end() {
		set_current_screen( 'front' );
		do_action( 'enqueue_block_assets' );

		$this->assertFalse( wp_style_is( 'fork-editor', 'enqueued' ) );
		Fork\Core::get_instance()->enqueue();
		$this->assertTrue( wp_style_is( 'fork-style', 'enqueued' ) );
	}
}
