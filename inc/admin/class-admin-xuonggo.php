<?php
namespace HomeViet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Phần riêng của post type "xuonggo" (Xưởng gỗ): gỡ menu con "Khách hàng đồ gỗ". Meta box (kể cả ẩn box chọn khách ppcustomer),
 * CSS và phần chung nằm ở Admin_Post_Types (khóa `extra` = `xuonggo` trong Type_Catalog::POST_TYPES).
 */
class Admin_Xuonggo {

	private static $instance = null;

	private function __construct() {

		if(is_admin()) {
			add_action( 'admin_menu', [$this, 'remove_customer_submenu'], 999 );
		}

	}

	/**
	 * ppcustomer gắn vào cả xuonggo nên WordPress tự thêm mục "Khách hàng đồ gỗ" dưới menu Xưởng gỗ
	 * (cần edit_pprogresss); bỏ đi để người chỉ có quyền Thi công đồ gỗ không thấy menu Xưởng gỗ.
	 */
	public function remove_customer_submenu() {
		remove_submenu_page( 'edit.php?post_type=xuonggo', 'edit-tags.php?taxonomy=ppcustomer&amp;post_type=xuonggo' );
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Admin_Xuonggo::instance();
