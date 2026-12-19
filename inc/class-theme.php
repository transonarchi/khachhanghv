<?php
namespace HomeViet;

class Theme {

	private static $instance = null;

	private function __construct() {

		include_once THEME_DIR.'/inc/class-authentication.php';
	
		include_once THEME_DIR.'/inc/global-functions.php';
		include_once THEME_DIR.'/inc/unyson/class-unyson.php';
		include_once THEME_DIR.'/inc/class-api.php';
		include_once THEME_DIR.'/inc/class-type-catalog.php'; // Bảng khai báo loại nội dung (admin taxonomy, post type, menu header, Sắp xếp menu)
		include_once THEME_DIR.'/inc/admin/class-admin.php';

		include_once THEME_DIR.'/inc/class-custom-types.php';
		// Nhóm module kiểu thẻ sinh từ danh sách: post type, option admin, menu admin (lớp cha Card_Group)
		include_once THEME_DIR.'/inc/class-card-group.php';
		include_once THEME_DIR.'/inc/class-machines.php';       // MÁY 01..18 (modules/may/module.php)
		include_once THEME_DIR.'/inc/class-building-items.php'; // HẠNG MỤC (modules/hangmuc/module.php)
		//include_once THEME_DIR.'/inc/class-background-process.php';
		include_once THEME_DIR.'/inc/class-scheduler.php';

		if(class_exists('\\FileBird\\Plugin')) {
			include_once THEME_DIR.'/inc/filebird/class-filebird.php';
		}

		if(defined('CUSTOMTAXORDER_VER')) {
			include_once THEME_DIR.'/inc/custom-taxonomy-order-ne/custom-taxonomy-order-ne.php';
		}
		
		if(unyson_exists()) {

			include_once THEME_DIR.'/inc/class-common.php';
			include_once THEME_DIR.'/inc/class-template-tags.php';
			include_once THEME_DIR.'/inc/class-setup.php';
			include_once THEME_DIR.'/inc/class-query.php';
			include_once THEME_DIR.'/inc/class-assets.php';
			include_once THEME_DIR.'/inc/class-ajax.php';
			include_once THEME_DIR.'/inc/class-head.php';
			include_once THEME_DIR.'/inc/class-body.php';
			include_once THEME_DIR.'/inc/class-header.php';
			include_once THEME_DIR.'/inc/class-footer.php';

			// Hệ thống module nghiệp vụ (mỗi chức năng = 1 thư mục trong modules/). Xem inc/modules/class-registry.php
			// Chuyển đổi dữ liệu một lần khi cập nhật theme (xem inc/class-migrations.php)
			include_once THEME_DIR.'/inc/class-migrations.php';

			include_once THEME_DIR.'/inc/modules/class-module.php';
			include_once THEME_DIR.'/inc/modules/class-card-module.php';
			include_once THEME_DIR.'/inc/modules/class-view-module.php';
			include_once THEME_DIR.'/inc/modules/class-registry.php';
			include_once THEME_DIR.'/inc/modules/trait-item-decorator.php';
			include_once THEME_DIR.'/inc/modules/class-custom-links.php';
			include_once THEME_DIR.'/inc/modules/class-applied-contents.php';
			\HomeViet\Modules\Registry::instance();
			// Link tùy ý (nhãn + url) cho phần tử của mọi module: admin + sửa nhanh + hiển thị
			\HomeViet\Modules\Custom_Links::instance()->boot();
			// Nút nội dung áp dụng 1..5 cạnh "ÁP DỤNG" cho module View / nhóm (module thẻ dùng cấu hình 'contents')
			\HomeViet\Modules\Applied_Contents::instance()->boot();

		}

		add_action('after_switch_theme', [$this, 'theme_activation']);
		add_action('switch_theme', [$this, 'theme_deactivation']);

		// add_action('after_setup_theme', [$this, 'theme_deactivation']);
		// add_action('after_setup_theme', [$this, 'theme_activation']);
	}

	public function theme_activation() {
		add_role(
			'manager', // Slug của quyền (viết thường, không dấu, không khoảng trắng)
			'Thành viên quản lý', // Tên hiển thị của quyền trong trang Admin
			array(
				'level_0'         => true,
				'read'         => true,
				'copy_posts'         => true,
				'edit_posts'         => true,
				'manage_categories'         => true,
				//'upload_files' => true,  // Cho phép tải lên tệp tin/hình ảnh
			)
		);
	}

	public function theme_deactivation() {
		remove_role( 'manager' );
		// Gỡ lịch WP-Cron dọn tệp tạm để không còn sự kiện mồ côi khi đổi theme
		wp_clear_scheduled_hook( 'cleanup_temp_files' );
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}

}

