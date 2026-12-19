<?php
namespace HomeViet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Chống trùng URL web / URL Facebook khi lưu bài của 3 module Ảnh (media, mexterior, mconstruction): bài trùng bị chuyển nháp,
 * redirect kèm `?duplicate=1` và in thông báo. Mỗi post type có 1 đối tượng (Admin_Post_Types tạo theo khóa `extra` =
 * `duplicate_web_fb` trong Type_Catalog::POST_TYPES); mỗi đối tượng tự gắn `admin_notices` nên `?duplicate=1` in 3 thông báo
 * giống nhau (lỗi vụn A3, giữ nguyên, sửa ở PR riêng).
 */
class Admin_Duplicate_Web_Fb {

	private $slug;

	public function __construct($slug) {
		$this->slug = $slug;

		if(is_admin()) {

			add_action( 'admin_notices', [$this, 'check_duplicate_notice'] );

			if(unyson_exists()) {
				add_action( 'fw_save_post_options', [$this, 'save_15'], 15, 2 );
			} else {
				add_action( 'save_post_'.$slug, [$this, 'save_15'], 15, 2 );
			}
		}

	}

	public function check_duplicate_notice() {
		if (!isset($_GET['duplicate'])) {
			return;
		}

		echo '<div class="notice notice-error is-dismissible">
				<p>Trùng lặp URL web hoặc URL facebook.</p>
			</div>';
	}

	public function save_15($post_id, $post) {
		if ($post->post_type!=$this->slug) return;

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_'.$this->slug, $post_id ) ) {
			return;
		}


		if(isset($_POST['fw_options']['web']) && isset($_POST['fw_options']['fb'])) {
			global $wpdb;
			//$domain_web = get_domain($_POST['fw_options']['web']);
			$domain_web = untrailingslashit($_POST['fw_options']['web']);
			$fb_page_url = normalize_facebook_page_url($_POST['fw_options']['fb']);
			
			$web_exists = ($domain_web!='' && $this->web_exists($domain_web, $post_id));
			$fb_exists = ($fb_page_url!='' && $this->fb_exists($fb_page_url, $post_id));

			if($web_exists || $fb_exists) {
				$wpdb->update( $wpdb->posts, ['post_status'=>'draft'], ['ID'=>$post_id] );
				wp_cache_delete( $post_id, 'posts' );
				// Thêm query ?duplicate=1 khi redirect sau khi lưu
				add_filter('redirect_post_location', function($location) {
					return add_query_arg('duplicate', 1, $location);
				});
			}

			update_post_meta($post_id, '_domain_web', $domain_web);
			update_post_meta($post_id, '_fb_page_url', $fb_page_url);
		}

	}

	public function fb_exists($fb_page_url, $exclude=0) {
		return $this->meta_exists('_fb_page_url', $fb_page_url, $exclude);
	}

	public function web_exists($domain_web, $exclude=0) {
		return $this->meta_exists('_domain_web', $domain_web, $exclude);
	}

	private function meta_exists($meta_key, $meta_value, $exclude=0) {
		$args = [
			'post_type'=>$this->slug,
			'posts_per_page'=>1,
			'fields'=>'ids',
			'meta_key'=>$meta_key,
			'meta_value'=>$meta_value,
			'post_status'=>['publish']
		];
		if($exclude) {
			$args['post__not_in'] = [$exclude];
		}

		$check = new \WP_Query( $args );

		if($check->have_posts()) {
			return true;
		}

		return false;
	}
}
