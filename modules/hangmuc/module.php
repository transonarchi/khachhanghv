<?php
/**
 * Nhóm module "HẠNG MỤC" (17 hạng mục, danh sách trong inc/class-building-items.php) - kiểu lưới thẻ giống MÁY 01.
 * File này trả về MẢNG Card_Module (Registry nhận cả 1 module lẫn mảng module).
 * Danh sách, post type, option admin, menu admin: inc/class-building-items.php (+ lớp cha inc/class-card-group.php).
 * Trang dùng page template "<slug>.php" (khai báo ảo trong Registry).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return \HomeViet\Building_Items::modules();
