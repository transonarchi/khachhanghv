<?php
namespace HomeViet;

class Admin_Recruitments {

	private static $instance = null;

	private function __construct() {

		if(is_admin()) {
			add_action( 'admin_enqueue_scripts', [$this, 'enqueue_scripts'] );

			add_action( 'add_meta_boxes', [$this, 'switch_boxes'] );
			
			add_filter( 'disable_months_dropdown', [$this, 'disable_months_dropdown'], 10, 2 );

			add_action( 'manage_recruitment_posts_custom_column', [ $this, 'custom_columns_value' ], 2, 2 );
			add_filter( 'manage_recruitment_posts_columns', [ $this, 'add_custom_columns_header' ] );

			if(unyson_exists()) {
				add_action( 'fw_save_post_options', [$this, 'save_recruitment_15'], 15, 2 );
			} else {
				add_action( 'save_post_recruitment', [$this, 'save_recruitment_15'], 15, 2 );
			}

			add_action( 'wp_ajax_check_recruitment_exists', [$this, 'ajax_check_recruitment_exists'] );
		}

	}

	public function ajax_check_recruitment_exists() {
		$id = isset($_POST['id']) ? absint($_POST['id']) : 0;
		$phone_number = isset($_POST['phone_number']) ? sanitize_phone_number($_POST['phone_number']) : '';

		$phone_number_exists = false;

		if(''!=$phone_number) {
			$phone_number_exists = self::check_recruitment_exists($phone_number, $id);
		}
		
		wp_send_json($phone_number_exists);

		die;
	}

	public static function check_recruitment_exists($phone_number, $id=0) {
		$args = [
			'post_type'=>'recruitment',
			'posts_per_page'=>1,
			'fields'=>'ids',
			'meta_key'=>'_recruitment_phone',
			'meta_value'=>$phone_number,
			'post_status'=>['publish']
		];
		if($id>0) {
			$args['post__not_in'] = [$id];
		}

		$check = new \WP_Query( $args );

		if($check->have_posts()) {
			return true;
		}

		return false;
	}

	public function save_recruitment_15($post_id, $post) {
		if ($post->post_type!='recruitment') return;

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_recruitment', $post_id ) ) {
			return;
		}


		if(isset($_POST['fw_options']['recruitment_note'])) {
			global $wpdb;
			$phone_number = sanitize_phone_number($_POST['fw_options']['recruitment_note']);

			update_post_meta( $post_id, '_recruitment_phone', $phone_number );
			
			if($post->post_status=='publish') {
				if( $phone_number!='' && self::check_recruitment_exists($phone_number, $post->ID) ) {
					$wpdb->update( $wpdb->posts, ['post_status' => 'draft'], ['ID' => $post_id] );
					wp_cache_delete( $post_id, 'posts' );
				}
			}
			
		}

	}


	public function custom_columns_value($column, $post_id) {
		switch ($column) {
			case 'phone_number':
				echo esc_html(fw_get_db_post_option($post_id, 'recruitment_note'));
				break;
			
		}
	}

	public function add_custom_columns_header($columns) {
		
		$columns['phone_number'] = 'Số điện thoại';
		
		return $columns;
	}

	public function disable_months_dropdown($disabled, $post_type) {
		if($post_type=='recruitment') {
			$disabled = true;
		}
		return $disabled;
	}


	public function switch_boxes() {

		remove_meta_box(
			'slugdiv',
			'recruitment',
			'normal'
		);

		remove_meta_box(
			'pageparentdiv',
			'recruitment',
			'side'
		);

	}

	public function enqueue_scripts($hook) {
		global $post_type;
		if(($hook=='post.php' || $hook=='edit.php') && $post_type=='recruitment') {
			wp_enqueue_style( 'recruitment', THEME_URI.'/assets/css/admin-recruitment.css', [], '' );
			wp_enqueue_script( 'recruitment', THEME_URI.'/assets/js/admin-recruitment.js', array('jquery'), '1.0', false );
			
		}
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Admin_Recruitments::instance();