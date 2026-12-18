<?php
/**
 * Module "Xưởng gỗ" - giống "Thi công đồ gỗ", dùng chung lớp, view và JS ở modules/pprogress/ (chỉ khác slug).
 * Dùng chung danh sách khách hàng với Thi công đồ gỗ (taxonomy ppcustomer, tham số trang ?ppc=, biến current_ppcustomer);
 * dữ liệu sửa nhanh lưu ở term meta xuonggo, xuonggo_show, xuonggo_removed của term khách, tách khỏi pprogress.
 * Trang: chọn page template "Xưởng gỗ" (xuonggo.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/pprogress/class-pprogress-module.php';

return new HV_Pprogress_Module( 'xuonggo', [
	'title'           => 'Xưởng gỗ',
	'template_file'   => 'xuonggo.php',
	'assets'          => [ // CSS/JS, xem View_Module::enqueue_assets() và HV_Pprogress_Module::enqueue_assets()
		'version'      => '0.2',
		'css_template' => 'concept-family.css',
	],
	'sub_term_global' => 'current_ppcustomer', // mục con hiện trên tiêu đề trang (khách hàng dùng chung)
] );
