<?php
namespace HomeViet;

class Admin_Investment {

	private static $instance = null;

	private function __construct() {

		if(is_admin()) {

			add_action( 'admin_enqueue_scripts', [$this, 'enqueue_scripts'] );
			
			add_action( 'add_meta_boxes', [$this, 'switch_boxes'] );
			
			add_filter( 'disable_months_dropdown', [$this, 'disable_months_dropdown'], 10, 2 );

			add_action( 'manage_investment_posts_custom_column', [ $this, 'custom_columns_value' ], 2, 2 );
			add_filter( 'manage_investment_posts_columns', [ $this, 'add_custom_columns_header' ] );

		}

	}



	public function custom_columns_value($column, $post_id) {
		switch ($column) {
			case 'gurl':
				echo esc_html(fw_get_db_post_option($post_id, 'investment_zalo'));
				break;

			case 'thumbnail_title':
				echo esc_html(get_post_meta($post_id, '_thumbnail_title', true));
				break;
		}
	}

	public function add_custom_columns_header($columns) {

		if(isset($columns['date'])) unset($columns['date']);
		
		//$columns['gurl'] = 'Link nhóm zalo';
		$columns['thumbnail_title'] = 'Tiêu đề thumbnail';
		
		return $columns;
	}

	public function disable_months_dropdown($disabled, $post_type) {
		if($post_type=='investment') {
			$disabled = true;
		}
		return $disabled;
	}


	public function switch_boxes() {

		remove_meta_box(
			'slugdiv',
			'investment',
			'normal'
		);

		remove_meta_box(
			'pageparentdiv',
			'investment',
			'side'
		);

		remove_meta_box(
			'tagsdiv-investor',
			'investment',
			'side'
		);

	}

	public function enqueue_scripts($hook) {
		global $post_type;
		if(($hook=='post.php' || $hook=='edit.php') && $post_type=='investment') {
			wp_enqueue_style( 'investment', THEME_URI.'/assets/css/admin-investment.css', [], '' );
			//wp_enqueue_script( 'investment', THEME_URI.'/assets/js/admin-investment.js', array('jquery'), '', false );
		}
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Admin_Investment::instance();