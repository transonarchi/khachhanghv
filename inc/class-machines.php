<?php
namespace HomeViet;

/**
 * Nhóm module "MÁY 01" .. "MÁY 18" (slug may01 .. may18).
 *
 * Mỗi máy là 1 module kiểu thẻ cấu hình giống hệt "Bộ sưu tập" (collection). Toàn bộ post type, taxonomy,
 * option Unyson, menu admin, màn hình admin... dùng chung lớp cha Card_Group (inc/class-card-group.php),
 * file này chỉ khai báo danh sách máy. Muốn thêm MÁY 19: tăng COUNT.
 *
 * Các nơi dùng danh sách này:
 *  - modules/may/module.php       trả về 18 Card_Module (Registry nhận mảng module)
 *  - inc/class-header.php         dòng menu thứ 4 (Header::card_group_menu); thứ tự/mục hiện chọn ở
 *                                Theme Settings > Sắp xếp menu (menu_machines, "Menu máy tính"), để trống = tất cả
 *
 * Admin: 1 menu "MÁY", mỗi máy 2 menu con: "Máy NN" (danh sách) và "Nhóm Máy NN" (taxonomy).
 */
final class Machines extends Card_Group {

	/** Số máy. */
	const COUNT = 18;

	/** Tiền tố slug. */
	const PREFIX = 'may';

	const MENU_TITLE    = 'MÁY';
	const MENU_ICON     = 'dashicons-desktop';
	const MENU_POSITION = 3;
	const NONCE         = 'hv_machine_thumbnail_title';

	/**
	 * Danh sách máy: slug => tên hiển thị, vd 'may01' => 'Máy 01'.
	 *
	 * @return array<string,string>
	 */
	protected static function build_slugs() {
		$slugs = [];
		for ( $i = 1; $i <= self::COUNT; $i++ ) {
			$num                          = sprintf( '%02d', $i );
			$slugs[ self::PREFIX . $num ] = 'Máy ' . $num;
		}
		return $slugs;
	}

	public static function is_machine( $slug ) {
		return self::is_member( $slug );
	}
}

Machines::instance();
