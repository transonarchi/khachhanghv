<?php
namespace HomeViet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Màn hình admin chung của các taxonomy khai báo trong Type_Catalog::TAXONOMIES:
 * đổi/bỏ cột danh sách, tự đặt slug khi tạo term, nạp CSS/JS `manage-<taxonomy>`.
 * Taxonomy có màn hình riêng: class-admin-passwords.php, class-admin-province.php, class-admin-hotel_project.php.
 */
class Admin_Taxonomies {

	private static $instance = null;

	private function __construct() {

		if(is_admin()) {

			add_action( 'admin_enqueue_scripts', [$this, 'enqueue_scripts'] );

			foreach(Type_Catalog::TAXONOMIES as $taxonomy => $def) {
				add_filter( "manage_edit-{$taxonomy}_columns", function($columns) use ($def) {
					return self::custom_column_header($columns, $def);
				} );
				add_action( "created_{$taxonomy}", [$this, 'auto_slug'] );
			}

		}

	}

	/**
	 * Cột danh sách theo kind (xem Type_Catalog::TAXONOMIES).
	 */
	private static function custom_column_header($columns, $def) {
		unset($columns['slug']);
		switch($def['kind']) {
			case 'count':
				unset($columns['description']);
				if(isset($columns['posts'])) {
					$columns['posts'] = 'Đếm';
				}
				break;
			case 'named':
				if(isset($columns['name'])) {
					$columns['name'] = $def['name'] ?? '';
				}
				unset($columns['description'], $columns['posts']);
				break;
			case 'phone':
				if(isset($columns['name'])) {
					$columns['name'] = 'Tên gọi';
				}
				if(isset($columns['description'])) {
					$columns['description'] = 'Số điện thoại';
				}
				unset($columns['posts']);
				break;
			case 'plain':
				unset($columns['posts']);
				break;
			default:
				if(defined('WP_DEBUG') && WP_DEBUG) {
					error_log('Admin_Taxonomies: kind lạ trong Type_Catalog::TAXONOMIES: '.print_r($def['kind'] ?? null, true));
				}
				unset($columns['posts']);
		}
		return $columns;
	}

	public function auto_slug($term_id) {
		global $wpdb;
		$wpdb->update( $wpdb->terms, ['slug' => current_time( 'U' )], ['term_id' => $term_id] );
		wp_cache_delete( $term_id, 'terms' );
	}

	public function enqueue_scripts($hook) {
		global $taxonomy;

		if(($hook=='edit-tags.php' || $hook=='term.php') && is_string($taxonomy) && isset(Type_Catalog::TAXONOMIES[$taxonomy])) {
			$def = Type_Catalog::TAXONOMIES[$taxonomy];
			wp_enqueue_style( 'manage-'.$taxonomy, THEME_URI.'/assets/css/'.($def['css'] ?? 'manage-'.$taxonomy.'.css'), [], '' );
			if($def['kind'] == 'named' || $def['kind'] == 'phone') {
				// Lưu ý: manage-espec_cat.js, manage-estyle.js chưa có file (404 như trước khi gom)
				wp_enqueue_script('manage-'.$taxonomy, THEME_URI.'/assets/js/manage-'.$taxonomy.'.js', array('jquery'), '');
			}
		}
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Admin_Taxonomies::instance();
