<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}
/**
 * Framework options
 *
 * @var array $options Fill this array with options to generate framework settings form in backend
 */

$options = array(
	'xuonggo' => array(
		'context' => 'advanced',
		'title'   => 'Thông tin',
		'type'    => 'box',
        'options' => array(
        	'phone' => array(
				'label' => 'Tên - Số điện thoại',
				'type' => 'text',
				'value' => ''
			),
			'pconnect' => array(
				'label' => 'Người kết nối',
				'type' => 'text'
			),
			'zalo' => array(
				'label' => 'Link nhóm zalo',
				'type' => 'text'
			),
			'location' => array(
				'label' => 'Link định vị',
				'type' => 'text'
			),
			'estimate' => array(
				'label' => 'Link dự toán gốc',
				'type' => 'text'
			),
			'media_link' => array(
				'label' => 'Link thư mục media',
				'type' => 'text'
			),
			'pcpath' => array(
				'label' => 'Thư mục',
				'type' => 'text',
			),
		),
	),
	'required_content' => array(
		'context' => 'advanced',
		'title'   => 'Đề bài yêu cầu',
		'type'    => 'box',
        'options' => array(
        	'required_content' => array(
				'label' => '',
				'desc'  => '',
				'type'  => 'wp-editor',
				'value' => '',
				'size' => 'large',
				'editor_height' => '400',
				'media_buttons' => false
			),
			'required_content_voice' => array(
				'label' => 'File voice',
				'type' => 'upload',
				'images_only' => false,
				'files_ext' => array( 'mp3', 'wav' ),
			),
		),
	),

);
