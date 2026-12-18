<?php
namespace HomeViet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Màn hình admin post type "xuonggo" (Xưởng gỗ), chép từ Admin_Pprogresss.
 * Khác bản cũ: ô "Tiêu đề ảnh thumbnail" có nonce; khách hàng dùng chung taxonomy ppcustomer nên ẩn box chọn khách.
 */
class Admin_Xuonggo {

	private static $instance = null;

	private function __construct() {

		if(is_admin()) {
			add_action( 'admin_enqueue_scripts', [$this, 'enqueue_scripts'] );

			add_action( 'add_meta_boxes', [$this, 'switch_boxes'] );

			add_action( 'admin_menu', [$this, 'remove_customer_submenu'], 999 );

			add_filter( 'disable_months_dropdown', [$this, 'disable_months_dropdown'], 10, 2 );

		}

	}




	public function disable_months_dropdown($disabled, $post_type) {
		if($post_type=='xuonggo') {
			$disabled = true;
		}
		return $disabled;
	}


	public function switch_boxes() {

		remove_meta_box(
			'slugdiv',
			'xuonggo',
			'normal'
		);

		remove_meta_box(
			'pageparentdiv',
			'xuonggo',
			'side'
		);

		// khách hàng (ppcustomer) chỉ dùng làm ngữ cảnh trên trang, không gắn term vào bài
		remove_meta_box(
			'tagsdiv-ppcustomer',
			'xuonggo',
			'side'
		);

	}

	/**
	 * ppcustomer gắn vào cả xuonggo nên WordPress tự thêm mục "Khách hàng đồ gỗ" dưới menu Xưởng gỗ
	 * (cần edit_pprogresss); bỏ đi để người chỉ có quyền Thi công đồ gỗ không thấy menu Xưởng gỗ.
	 */
	public function remove_customer_submenu() {
		remove_submenu_page( 'edit.php?post_type=xuonggo', 'edit-tags.php?taxonomy=ppcustomer&amp;post_type=xuonggo' );
	}

	public function enqueue_scripts($hook) {
		global $post_type;
		if(($hook=='post.php' || $hook=='post-new.php' || $hook=='edit.php') && $post_type=='xuonggo') {
			wp_enqueue_style( 'xuonggo', THEME_URI.'/assets/css/admin-xuonggo.css', [], '' );
		}
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Admin_Xuonggo::instance();
