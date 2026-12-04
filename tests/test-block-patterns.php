<?php
/**
 * Block pattern lifecycle tests.
 *
 * @package fork
 */

class Test_Block_Patterns extends WP_UnitTestCase {

	private $saved_patterns;
	private $saved_categories;

	public function set_up() {
		parent::set_up();
		$this->saved_patterns   = WP_Block_Patterns_Registry::get_instance()->get_all_registered();
		$this->saved_categories = WP_Block_Pattern_Categories_Registry::get_instance()->get_all_registered();
		foreach ( $this->saved_patterns as $pattern ) {
			unregister_block_pattern( $pattern['name'] );
		}
		foreach ( $this->saved_categories as $category ) {
			unregister_block_pattern_category( $category['name'] );
		}
	}

	public function tear_down() {
		foreach ( WP_Block_Patterns_Registry::get_instance()->get_all_registered() as $pattern ) {
			unregister_block_pattern( $pattern['name'] );
		}
		foreach ( WP_Block_Pattern_Categories_Registry::get_instance()->get_all_registered() as $category ) {
			unregister_block_pattern_category( $category['name'] );
		}
		foreach ( $this->saved_categories as $category ) {
			register_block_pattern_category( $category['name'], $category );
		}
		foreach ( $this->saved_patterns as $pattern ) {
			register_block_pattern( $pattern['name'], $pattern );
		}
		parent::tear_down();
	}

	public function test_constructor_defers_translation_and_filters() {
		$hooks  = array( 'gettext_fork', 'fork_block_patterns_categories', 'fork_block_patterns' );
		$before = array_map( 'did_filter', $hooks );
		$handler = new Fork\Block_Patterns();
		remove_action( 'init', array( $handler, 'run' ) );

		$this->assertSame( $before, array_map( 'did_filter', $hooks ) );
		$this->assertSame( array(), WP_Block_Patterns_Registry::get_instance()->get_all_registered() );
	}

	public function test_run_registers_default_patterns() {
		$handler = new Fork\Block_Patterns();
		remove_action( 'init', array( $handler, 'run' ) );
		$handler->run();

		$registry = WP_Block_Patterns_Registry::get_instance();
		$this->assertCount( 13, $registry->get_all_registered() );
		foreach ( glob( FORK_DIR . 'inc/patterns/*.php' ) as $file ) {
			$this->assertTrue( $registry->is_registered( 'fork/' . basename( $file, '.php' ) ) );
		}
		$this->assertSame( 'Fork Patterns', WP_Block_Pattern_Categories_Registry::get_instance()->get_registered( 'fork' )['label'] );
	}

	public function test_registered_patterns_have_distinct_titles() {
		$handler = new Fork\Block_Patterns();
		remove_action( 'init', array( $handler, 'run' ) );
		$handler->run();

		$registry = WP_Block_Patterns_Registry::get_instance();
		$titles   = array_column( $registry->get_all_registered(), 'title' );
		$this->assertCount( count( $titles ), array_unique( $titles ) );
		$this->assertSame( __( 'Front page hero', 'fork' ), $registry->get_registered( 'fork/front-page-hero' )['title'] );
		$this->assertSame( __( 'Hero with feature boxes', 'fork' ), $registry->get_registered( 'fork/hero-with-feature-boxes' )['title'] );
	}

	public function test_run_uses_filters_added_after_construction() {
		$handler = new Fork\Block_Patterns();
		remove_action( 'init', array( $handler, 'run' ) );
		add_filter( 'fork_block_patterns_categories', function () {
			return array( 'custom' => array( 'label' => 'Custom patterns' ) );
		} );
		add_filter( 'fork_block_patterns', function () {
			return array( 'front-page-hero' );
		} );
		$handler->run();

		$this->assertSame( 'Custom patterns', WP_Block_Pattern_Categories_Registry::get_instance()->get_registered( 'custom' )['label'] );
		$this->assertFalse( WP_Block_Pattern_Categories_Registry::get_instance()->is_registered( 'fork' ) );
		$this->assertCount( 1, WP_Block_Patterns_Registry::get_instance()->get_all_registered() );
		$this->assertTrue( WP_Block_Patterns_Registry::get_instance()->is_registered( 'fork/front-page-hero' ) );
	}

	public function test_filters_can_disable_patterns_and_categories() {
		$handler = new Fork\Block_Patterns();
		remove_action( 'init', array( $handler, 'run' ) );
		add_filter( 'fork_block_patterns_categories', '__return_empty_array' );
		add_filter( 'fork_block_patterns', '__return_empty_array' );
		$handler->run();

		$this->assertSame( array(), WP_Block_Patterns_Registry::get_instance()->get_all_registered() );
		$this->assertSame( array(), WP_Block_Pattern_Categories_Registry::get_instance()->get_all_registered() );
	}
}
