<?php
namespace HomeViet;

class Admin_Collections {

	private static $instance = null;

	private function __construct() {

		if(is_admin()) {

			add_action( 'admin_enqueue_scripts', [$this, 'enqueue_scripts'] );
			
			add_action( 'add_meta_boxes', [$this, 'switch_boxes'] );
			
			add_filter( 'disable_months_dropdown', [$this, 'disable_months_dropdown'], 10, 2 );

		}

	}



	public function disable_months_dropdown($disabled, $post_type) {
		if($post_type=='collection') {
			$disabled = true;
		}
		return $disabled;
	}


	public function switch_boxes() {

		remove_meta_box(
			'slugdiv',
			'collection',
			'normal'
		);

		remove_meta_box(
			'pageparentdiv',
			'collection',
			'side'
		);

	}

	public function enqueue_scripts($hook) {
		global $post_type;
		if(($hook=='post.php' || $hook=='edit.php') && $post_type=='collection') {
			wp_enqueue_style( 'collection', THEME_URI.'/assets/css/admin-collection.css', [], '' );
		}
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Admin_Collections::instance();