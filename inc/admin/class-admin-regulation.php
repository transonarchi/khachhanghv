<?php
namespace HomeViet;

class Admin_Regulation {

	private static $instance = null;

	private function __construct() {

		if(is_admin()) {
			add_action( 'admin_enqueue_scripts', [$this, 'enqueue_scripts'] );

			add_action( 'add_meta_boxes', [$this, 'switch_boxes'] );
			
			add_filter( 'disable_months_dropdown', [$this, 'disable_months_dropdown'], 10, 2 );

			add_action( 'manage_regulation_posts_custom_column', [ $this, 'custom_columns_value' ], 2, 2 );
			add_filter( 'manage_regulation_posts_columns', [ $this, 'add_custom_columns_header' ] );

		}

	}



	public function custom_columns_value($column, $post_id) {
		switch ($column) {
			case 'phone_number':
				echo esc_html(fw_get_db_post_option($post_id, 'regulation_note'));
				break;
			
		}
	}

	public function add_custom_columns_header($columns) {
		
		$columns['phone_number'] = 'Số điện thoại';
		
		return $columns;
	}

	public function disable_months_dropdown($disabled, $post_type) {
		if($post_type=='regulation') {
			$disabled = true;
		}
		return $disabled;
	}


	public function switch_boxes() {

		remove_meta_box(
			'slugdiv',
			'regulation',
			'normal'
		);

		// remove_meta_box(
		// 	'pageparentdiv',
		// 	'regulation',
		// 	'side'
		// );

	}

	public function enqueue_scripts($hook) {
		global $post_type;
		if(($hook=='post.php' || $hook=='edit.php') && $post_type=='regulation') {
			wp_enqueue_style( 'regulation', THEME_URI.'/assets/css/admin-regulation.css', [], '' );
			//wp_enqueue_script( 'regulation', THEME_URI.'/assets/js/admin-regulation.js', array('jquery'), '1.0', false );
		}
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Admin_Regulation::instance();