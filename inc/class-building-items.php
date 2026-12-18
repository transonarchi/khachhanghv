<?php
namespace HomeViet;

/**
 * Nhóm module "HẠNG MỤC" (23 hạng mục nội thất, danh sách trong build_slugs()).
 *
 * Mỗi hạng mục là 1 module kiểu thẻ giống hệt MÁY 01 (cấu hình như "Bộ sưu tập" - collection): post type <slug>,
 * taxonomy <slug>_cat, quyền read_<slug>s / edit_<slug>s, option admin <slug>_*, template trang "<slug>.php".
 * Toàn bộ dùng chung lớp cha Card_Group (inc/class-card-group.php), file này chỉ khai báo danh sách.
 *
 * Slug "dtuong" (Diện tường) vì "dientuong" đã là module "Diện tường + Đồ" (nhóm dconstruction).
 *
 * Các nơi dùng danh sách này:
 *  - modules/hangmuc/module.php   trả về các Card_Module (Registry nhận mảng module)
 *  - inc/class-header.php         dòng menu thứ 5 (Header::card_group_menu); thứ tự/mục hiện chọn ở
 *                                Theme Settings > Sắp xếp menu (menu_items, "Menu AI"), để trống = tất cả
 *
 * Admin: 1 menu "HẠNG MỤC", mỗi hạng mục 2 menu con: "<Tên>" (danh sách) và "Nhóm <Tên>" (taxonomy).
 * Thêm hạng mục: thêm 1 dòng vào build_slugs() (slug chưa trùng post type/taxonomy nào).
 */
final class Building_Items extends Card_Group {

	const MENU_TITLE    = 'HẠNG MỤC';
	const MENU_ICON     = 'dashicons-admin-home';
	const MENU_POSITION = 4;
	const NONCE         = 'hv_building_item_thumbnail_title';

	/** @return array<string,string> slug => tên hiển thị, theo thứ tự hiện trên menu */
	protected static function build_slugs() {
		return [
			'sofa'          => 'Sofa',
			'tutrangtri'    => 'Tủ trang trí',
			'ketivi'        => 'Kệ tivi',
			'thangbo'       => 'Thang bộ',
			'thangmay'      => 'Thang máy',
			'cuachinh'      => 'Cửa chính',
			'cuanhomkinh'   => 'Cửa nhôm kính',
			'cuathongphong' => 'Cửa thông phòng',
			'tubep'         => 'Tủ bếp',
			'bansoan'       => 'Bàn soạn',
			'banan'         => 'Bàn ăn',
			'lavabo'        => 'Lavabo',
			'trannha'       => 'Trần nhà',
			'nennha'        => 'Nền nhà',
			'dtuong'        => 'Diện tường',
			'anhsang'       => 'Ánh sáng',
			'camera'        => 'Camera',
			'giuongngu'     => 'Giường ngủ',
			'tuquanao'      => 'Tủ quần áo',
			'dao'           => 'Đảo',
			'tulung'        => 'Tủ lửng',
			'xonghoi'       => 'Xông hơi',
			'matbang'       => 'Mặt bằng',
		];
	}
}

Building_Items::instance();
