<?php
namespace HomeViet;

/**
 * Nhóm module "HẠNG MỤC": Tủ bếp, Thang bộ, Thang máy, Sofa, Nền nhà, Trần nhà, Diện tường.
 *
 * Mỗi hạng mục là 1 module kiểu thẻ giống hệt MÁY 01 (cấu hình như "Bộ sưu tập" - collection): post type <slug>,
 * taxonomy <slug>_cat, quyền read_<slug>s / edit_<slug>s, option admin <slug>_*, template trang "<slug>.php".
 * Toàn bộ dùng chung lớp cha Card_Group (inc/class-card-group.php), file này chỉ khai báo danh sách.
 *
 * Slug "dtuong" (Diện tường) vì "dientuong" đã là module "Diện tường + Đồ" (nhóm dconstruction).
 *
 * Các nơi dùng danh sách này:
 *  - modules/hangmuc/module.php   trả về các Card_Module (Registry nhận mảng module)
 *  - inc/class-header.php         dòng menu thứ 5 (Header::card_group_menu)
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
			'tubep'    => 'Tủ bếp',
			'thangbo'  => 'Thang bộ',
			'thangmay' => 'Thang máy',
			'sofa'     => 'Sofa',
			'nennha'   => 'Nền nhà',
			'trannha'  => 'Trần nhà',
			'dtuong'   => 'Diện tường',
		];
	}
}

Building_Items::instance();
