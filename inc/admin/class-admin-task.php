<?php
namespace HomeViet;

class Admin_Task {

	private static $instance = null;

	private function __construct() {

		if(is_admin()) {
			
			add_action( 'admin_enqueue_scripts', [$this, 'enqueue_scripts'] );

			add_action( 'add_meta_boxes', [$this, 'switch_boxes'] );
			
			add_filter( 'disable_months_dropdown', [$this, 'disable_months_dropdown'], 10, 2 );

			// add_action( 'manage_task_posts_custom_column', [ $this, 'custom_columns_value' ], 2, 2 );
			// add_filter( 'manage_task_posts_columns', [ $this, 'add_custom_columns_header' ] );

			add_action( 'restrict_manage_posts', [$this, 'filter_post_type_by_taxonomy'] );
			add_filter( 'parse_query', [$this, 'taxonomy_parse_filter'] );

		}

		add_action('pre_get_posts', [$this, 'order_post']);
	}

	public function order_post($query) {
		if(is_admin() && $query->is_main_query() && $query->get('post_type')=='task') {
			$query->set('orderby',[
				'menu_order' => 'ASC',
				'date' => 'DESC',
				'ID' => 'DESC'
			]);
		}
	}

	public function taxonomy_parse_filter( $query ) {
		//modify the query only if it admin and main query.
		if( !(is_admin() AND $query->is_main_query()) ){ 
			return $query;
		}

		$post_type = isset($_GET['post_type']) ? $_GET['post_type'] : '';
	
		if($post_type=='task') {
			$tax_query = [];

			$tc = isset($_GET['tc']) ? intval($_GET['tc']) : 0;
			if($tc!=0) {
				$tax_query['tc'] = ['taxonomy' => 'task_cat'];
				if($tc>0) {
					$tax_query['tc']['field'] = 'term_id';
					$tax_query['tc']['terms'] = $tc;
				} else {
					$tax_query['tc']['operator'] = 'NOT EXISTS';
				}

			}

			if(!empty($tax_query)) {
				$query->set('tax_query', $tax_query);
			}
		}

		return $query;
	}

	public function filter_post_type_by_taxonomy($post_type) {
		
		if ($post_type == 'task') {
			wp_dropdown_categories(array(
				'show_option_all' => '- Nhóm Công việc -',
				'show_option_none' => '- Chưa có -',
				'taxonomy'        => 'task_cat',
				'name'            => 'tc',
				'orderby'         => 'name',
				'selected'        => isset($_GET['tc']) ? intval($_GET['tc']) : 0,
				'show_count'      => true,
				'hide_empty'      => true,
				'value_field'	  => 'term_id'
			));

		};
	}



	public function custom_columns_value($column, $post_id) {
		switch ($column) {
			case 'phone_number':
				$post = get_post($post_id);
				echo esc_html($post->post_excerpt);
				break;
		}
	}

	public function add_custom_columns_header($columns) {
		
		$columns['phone_number'] = 'Số điện thoại';
		
		return $columns;
	}

	public function disable_months_dropdown($disabled, $post_type) {
		if($post_type=='task') {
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
			'task',
			'normal'
		);

		// remove_meta_box(
		// 	'pageparentdiv',
		// 	'task',
		// 	'side'
		// );

	}

	public function enqueue_scripts($hook) {
		global $post_type;
		if(($hook=='post.php' || $hook=='edit.php') && $post_type=='task') {
			wp_enqueue_style( 'task', THEME_URI.'/assets/css/admin-task.css', [], '' );
			//wp_enqueue_script( 'task', THEME_URI.'/assets/js/admin-task.js', array('jquery'), '1.0', false );
		}
	}


	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Admin_Task::instance();