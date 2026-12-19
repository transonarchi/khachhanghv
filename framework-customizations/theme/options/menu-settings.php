<?php
if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

// Danh sách menu header (slug => nhãn) lấy từ bảng khai báo Type_Catalog::MENUS (thứ tự trong bảng = thứ tự lựa chọn);
// class_exists để không lỗi trang Theme Settings nếu lớp chưa nạp
$menus = class_exists( '\\HomeViet\\Type_Catalog' ) ? wp_list_pluck( \HomeViet\Type_Catalog::MENUS, 'label' ) : [];

// Danh sách MÁY 01..18 và HẠNG MỤC (nhóm Card_Group); class_exists để không lỗi trang Theme Settings nếu lớp chưa nạp
$machine_menus = class_exists( '\\HomeViet\\Machines' ) ? \HomeViet\Machines::slugs() : [];
$item_menus    = class_exists( '\\HomeViet\\Building_Items' ) ? \HomeViet\Building_Items::slugs() : [];

$options = array(
	'menu-arrage' => array(
		'type' => 'tab',
		'title' => 'Sắp xếp menu',
		'options' => array(
			'menu_top' => array(
				'label'   => 'Menu dòng đầu',
				'type'    => 'multi-select',
				'population'  => 'array',
				'choices' => $menus,
				'limit'       => 150,
			),
			'menu_middle' => array(
				'label'   => 'Menu dòng giữa',
				'type'    => 'multi-select',
				'population'  => 'array',
				'choices' => $menus,
				'limit'       => 150,
			),
			'menu_bottom' => array(
				'label'   => 'Menu dòng dưới',
				'type'    => 'multi-select',
				'population'  => 'array',
				'choices' => $menus,
				'limit'       => 150,
			),
			'menu_machines' => array(
				'label'   => 'Menu máy tính',
				'desc'    => 'Để trống = hiện tất cả máy theo thứ tự mặc định.',
				'type'    => 'multi-select',
				'population'  => 'array',
				'choices' => $machine_menus,
				'limit'       => 100,
			),
			'menu_items' => array(
				'label'   => 'Menu AI',
				'desc'    => 'Để trống = hiện tất cả hạng mục theo thứ tự mặc định.',
				'type'    => 'multi-select',
				'population'  => 'array',
				'choices' => $item_menus,
				'limit'       => 100,
			),
		),
	),
);