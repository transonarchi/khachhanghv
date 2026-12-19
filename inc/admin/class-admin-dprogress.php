<?php
namespace HomeViet;

class Admin_Dprogress {

	private static $instance = null;

	private function __construct() {

		if(is_admin()) {
			
			add_action( 'admin_enqueue_scripts', [$this, 'enqueue_scripts'] );

			add_action( 'add_meta_boxes', [$this, 'switch_boxes'] );
			
			add_filter( 'disable_months_dropdown', [$this, 'disable_months_dropdown'], 10, 2 );

			// add_action( 'manage_dprogress_posts_custom_column', [ $this, 'custom_columns_value' ], 2, 2 );
			// add_filter( 'manage_dprogress_posts_columns', [ $this, 'add_custom_columns_header' ] );

		}

		add_action('pre_get_posts', [$this, 'order_post']);
	}

	public function order_post($query) {
		if(is_admin() && $query->is_main_query() && $query->get('post_type')=='dprogress') {
			$query->set('orderby',[
				'menu_order' => 'ASC',
				'date' => 'DESC',
				'ID' => 'DESC'
			]);
		}
	}



	public function custom_columns_value($column, $post_id) {
		switch ($column) {
			case 'phone_number':
				
				break;
		}
	}

	public function add_custom_columns_header($columns) {
		
		$columns['phone_number'] = 'Số điện thoại';
		
		return $columns;
	}

	public function disable_months_dropdown($disabled, $post_type) {
		if($post_type=='dprogress') {
			$disabled = true;
		}
		return $disabled;
	}


	public function post_content_editor($post) {
		wp_editor( self::unescape($post->post_content), 'content', [
			'tinymce' => true,
			'textarea_rows' => 15,
		] );
	}

	public function switch_boxes() {

		remove_meta_box(
			'slugdiv',
			'dprogress',
			'normal'
		);

		// remove_meta_box(
		// 	'pageparentdiv',
		// 	'dprogress',
		// 	'side'
		// );

	}

	public function enqueue_scripts($hook) {
		global $post_type;
		if(($hook=='post.php' || $hook=='edit.php') && $post_type=='dprogress') {
			wp_enqueue_style( 'dprogress', THEME_URI.'/assets/css/admin-dprogress.css', [], '' );
			//wp_enqueue_script( 'dprogress', THEME_URI.'/assets/js/admin-dprogress.js', array('jquery'), '1.0', false );
		}
	}
	
	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Admin_Dprogress::instance();