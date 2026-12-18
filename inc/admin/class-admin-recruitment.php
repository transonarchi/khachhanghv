<?php
namespace HomeViet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Phần riêng của post type "recruitment" (Tuyển dụng): chống trùng số điện thoại khi lưu, AJAX `check_recruitment_exists`
 * và JS admin. Meta box, cột, CSS và phần chung nằm ở Admin_Post_Types (khóa `extra` = `recruitment` trong Type_Catalog::POST_TYPES).
 */
class Admin_Recruitments {

	private static $instance = null;

	private function __construct() {

		if(is_admin()) {
			add_action( 'admin_enqueue_scripts', [$this, 'enqueue_scripts'] );

			if(unyson_exists()) {
				add_action( 'fw_save_post_options', [$this, 'save_recruitment_15'], 15, 2 );
			} else {
				add_action( 'save_post_recruitment', [$this, 'save_recruitment_15'], 15, 2 );
			}

			add_action( 'wp_ajax_check_recruitment_exists', [$this, 'ajax_check_recruitment_exists'] );
		}

	}

	public function ajax_check_recruitment_exists() {
		check_ajax_referer( 'check_recruitment_exists', 'nonce' );

		if ( ! current_user_can( 'edit_recruitments' ) ) {
			wp_send_json_error( null, 403 );
		}

		$id = isset($_POST['id']) ? absint($_POST['id']) : 0;
		$phone_number = isset($_POST['phone_number']) && is_string($_POST['phone_number']) ? sanitize_phone_number(wp_unslash($_POST['phone_number'])) : '';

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

		if(!Admin_Post_Types::verify_nonce('recruitment', $post_id)) {
			return;
		}

		if(isset($_POST['fw_options']['recruitment_note']) && is_string($_POST['fw_options']['recruitment_note'])) {
			global $wpdb;
			$phone_number = sanitize_phone_number(wp_unslash($_POST['fw_options']['recruitment_note']));

			update_post_meta( $post_id, '_recruitment_phone', $phone_number );
			
			if($post->post_status=='publish') {
				if( $phone_number!='' && self::check_recruitment_exists($phone_number, $post->ID) ) {
					$wpdb->update( $wpdb->posts, ['post_status' => 'draft'], ['ID' => $post_id] );
					wp_cache_delete( $post_id, 'posts' );
				}
			}
			
		}

	}


	public function enqueue_scripts($hook) {
		global $post_type;
		if(($hook=='post.php' || $hook=='post-new.php' || $hook=='edit.php') && $post_type=='recruitment') {
			wp_enqueue_script( 'recruitment', THEME_URI.'/assets/js/admin-recruitment.js', array('jquery'), '1.0', false );
			wp_localize_script( 'recruitment', 'hvRecruitment', [ 'nonce' => wp_create_nonce( 'check_recruitment_exists' ) ] );
		}
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Admin_Recruitments::instance();