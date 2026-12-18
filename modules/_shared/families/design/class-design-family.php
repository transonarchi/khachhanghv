<?php
/**
 * Lớp dùng chung cho nhóm module: design, expert (Quy cách hồ sơ, Chuyên gia).
 * Trước đây design là module riêng; expert giống hệt chỉ khác slug nên gom thành nhóm, slug lấy từ $this->slug.
 * Mỗi module chỉ còn modules/<slug>/module.php: return new HV_Design_Family_Module( '<slug>', [...] ).
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 *
 * Dữ liệu của 1 phần tử (post type <slug>):
 *  - Option Unyson (sửa ở trang admin): <slug>_stage_options, <slug>_phone, <slug>_zalo, <slug>_estimate_link,
 *    <slug>_pcpath, <slug>_content, <slug>_content_voice  (file framework-customizations/theme/options/posts/<slug>.php)
 *  - Post meta _data (sửa nhanh ở front-end): xem $default
 *  - Post meta _<slug>_removed, _<slug>_hide: cờ Loại bỏ / Ẩn
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Design_Family_Module extends \HomeViet\Modules\View_Module
{
	/** Số link nhóm Zalo và link dữ liệu trong form sửa nhanh. */
	const ZALO_COUNT = 5;
	const URL_COUNT  = 10;

	public $default = [
		'content'=>'',
		'proc1_label'=>'',
		'proc1'=>'',
		'proc2_label'=>'',
		'proc2'=>'',
		'proc3_label'=>'',
		'proc3'=>'',
		'proc4_label'=>'',
		'proc4'=>'',
		'zalo1'=>'',
		'zalo2'=>'',
		'zalo3'=>'',
		'zalo4'=>'',
		'zalo5'=>'',
		'url1'=>'',
		'url2'=>'',
		'url3'=>'',
		'url4'=>'',
		'url5'=>'',
		'url6'=>'',
		'url7'=>'',
		'url8'=>'',
		'url9'=>'',
		'url10'=>'',
	];

	/** View chung của nhóm (View_Module::render). */
	protected function view_file() {
		return __DIR__ . '/view.php';
	}

	public function rest_api_init() {
		$this->route( 'edit-form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [ $this->slug => $this->arg_id() ] );

		$this->route( 'get-info', WP_REST_Server::READABLE, [ $this, 'get_info' ], [ $this->slug => $this->arg_id() ] );

		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_item' ] );

		$this->route( 'toggle-hide', WP_REST_Server::CREATABLE, [ $this, 'item_toggle_hide' ], [ $this->slug => $this->arg_id() ] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'item_toggle' ], [ $this->slug => $this->arg_id() ] );

		$this->route( 'sort', WP_REST_Server::CREATABLE, [ $this, 'sort' ], [ 'ids' => $this->arg_ids() ] );

		$this->route( 'arrange-item', 'POST', [ $this, 'arrange_item' ], [
			'id' => $this->arg_id(),
			'ids' => $this->arg_ids(),
			'direction' => $this->arg_direction(),
		] );
	}

	public function item_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_post_meta( $request, 'removed' );
	}

	public function item_toggle_hide( \WP_REST_Request $request ) {
		return $this->rest_toggle_post_meta( $request, 'hide' );
	}

	/**
	 * Phần tử thuộc module này (đúng post type), hoặc null.
	 */
	protected function get_item_post( $id ) {
		$post = get_post( $id );
		return ( $post && $post->post_type === $this->slug ) ? $post : null;
	}

	protected function not_found_error() {
		return $this->error( 'rest_' . $this->slug . '_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
	}

	/**
	 * REST <slug>/update: lưu form sửa nhanh vào post meta _data.
	 * Tên trường trong form có tiền tố "<slug>_" (vd design_content, expert_zalo1).
	 */
	public function update_item(\WP_REST_Request $request) {
		$s  = $this->slug;
		$id = $request->has_param($s)?absint($request->get_param($s)):0;

		if ( ! $this->get_item_post( $id ) ) {
			return $this->not_found_error();
		}

		$new_data = [];
		foreach ( array_keys( $this->default ) as $key ) {
			$param = $s . '_' . $key;
			if ( 'content' === $key ) {
				$new_data[ $key ] = $request->has_param($param) ? wp_kses_post($request->get_param($param)) : '';
			} else {
				$new_data[ $key ] = $request->has_param($param) ? sanitize_text_field($request->get_param($param)) : '';
			}
		}

		$this->set_data($id, $new_data);

		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}

	/**
	 * HTML 1 ô mốc ngày (proc1..4) trên đầu thẻ.
	 */
	public function proc_html( $data, $n ) {
		$key = 'proc' . $n;
		if ( isset( $data[ $key ] ) && $data[ $key ] != '' ) {
			return '<div class="bg-danger" title="'.esc_attr($data[ $key . '_label' ]).'">'.esc_html(date('d/m', strtotime($data[ $key ]))).'</div>';
		}
		return '';
	}

	/**
	 * Nút "ÁP DỤNG" (popover nội dung áp dụng). Rỗng nếu chưa có nội dung.
	 */
	public function content_button_html( $data ) {
		if ( $data['content'] == '' ) {
			return '';
		}
		$content = '<div class="copy-text">'.wp_format_content($data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
		ob_start();
		?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
		<?php
		return ob_get_clean();
	}

	/**
	 * Phần thông tin dưới ảnh: nút giai đoạn, tiêu đề, (số điện thoại), link nhóm Zalo, link dữ liệu.
	 * Dùng chung cho view (vẽ trang) và REST get-info (vẽ lại sau khi sửa nhanh).
	 *
	 * @param bool $with_phone hiện ô số điện thoại (chỉ khi vẽ trang, như bản cũ)
	 */
	public function info_html( $id, $default, $data, $with_phone = false ) {
		$s = $this->slug;
		ob_start();

		if($default['stage_options']) {
			?>
			<div class="<?=$s?>-state-options mt-3 d-flex justify-content-center align-items-center flex-wrap">
			<?php
			foreach ($default['stage_options'] as $op) {
				if($op['images']) {
				?>
				<div class="m-1 pswp-gallery">
					<?php
					$shown_images = 0; // số ảnh hợp lệ đã in (ảnh đầu tiên là nút bấm)
					foreach ($op['images'] as $key => $value) {
						$src_full = wp_get_attachment_image_src( $value['attachment_id'], 'full' );
						if(empty($src_full)) {
							continue; // ảnh mất tệp (không lấy được kích thước)
						}
						if($shown_images++==0) {
						?>
						<a class="btn btn-sm btn-primary" href="<?=esc_url($src_full[0])?>" data-pswp-width="<?=$src_full[1]?>" data-pswp-height="<?=$src_full[2]?>"><?=esc_html($op['name'])?></a>
						<?php
						} else {
						?>
						<a class="d-none" href="<?=esc_url($src_full[0])?>" data-pswp-width="<?=$src_full[1]?>" data-pswp-height="<?=$src_full[2]?>"></a>
						<?php
						}
					}
					?>
				</div>
				<?php
				}
			}
			?>
			</div>
			<?php
		}
		?>
		<div class="<?=$s?>-title pt-3 mb-2 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $id )); ?>
		</div>
		<?php

		if($with_phone && $default['phone']) {
			$phone_number = sanitize_phone_number($default['phone']);
			?>
			<div class="<?=$s?>-phone mb-1 d-flex justify-content-center align-items-center">
				<div class="btn-group btn-group-sm m-1">
					<span class="btn btn-primary user-select"><?=esc_html($default['phone'])?></span>
					<?php if($phone_number!='') { ?>
					<a class="btn btn-warning d-flex align-items-center" href="<?=esc_url(zalo_chat_url($phone_number))?>" target="_blank">Zalo</a>
					<?php } ?>
				</div>
			</div>
			<?php
		}

		echo $this->links_html( $data, 'zalo', self::ZALO_COUNT, 'Zalo', 'advisory-zalos' ); // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape trong links_html
		echo $this->links_html( $data, 'url', self::URL_COUNT, 'Link', 'advisory-urls' ); // phpcs:ignore WordPress.Security.EscapeOutput

		return ob_get_clean();
	}

	/**
	 * Hàng nút link (zalo1..5 / url1..10). Rỗng nếu không có link nào.
	 */
	protected function links_html( $data, $prefix, $count, $label, $class ) {
		$links = '';
		for ( $i = 1; $i <= $count; $i++ ) {
			if ( ! empty( $data[ $prefix . $i ] ) ) {
				$links .= '<a class="btn btn-sm btn-danger my-1 mx-1" href="'.esc_url($data[ $prefix . $i ]).'" target="_blank">'.esc_html( $label . ' ' . $i ).'</a>';
			}
		}
		if ( $links === '' ) {
			return '';
		}
		return '<div class="d-flex flex-wrap justify-content-center '.esc_attr($class).' mb-2">'.$links.'</div>';
	}

	/**
	 * REST <slug>/get-info: HTML các phần thay đổi sau khi sửa nhanh (JS thay vào thẻ).
	 */
	public function get_info(\WP_REST_Request $request) {
		$id = $request->get_param($this->slug);

		if ( ! $this->get_item_post( $id ) ) {
			return $this->not_found_error();
		}

		$default = $this->get_default_data($id);
		$data    = $this->get_data($id);

		$response = [
			'content' => $this->content_button_html( $data ),
			'info'    => $this->info_html( $id, $default, $data ),
			'proc1'   => $this->proc_html( $data, 1 ),
			'proc2'   => $this->proc_html( $data, 2 ),
			'proc3'   => $this->proc_html( $data, 3 ),
			'proc4'   => $this->proc_html( $data, 4 ),
		];

		return $this->ok( $response );
	}

	/**
	 * REST <slug>/edit-form: form sửa nhanh trong modal.
	 */
	public function get_edit_form(\WP_REST_Request $request) {
		$s  = $this->slug;
		$id = $request->get_param($s);

		if ( ! $this->get_item_post( $id ) ) {
			return $this->not_found_error();
		}

		$data = $this->get_data($id);

		ob_start();
		?>
		<form id="frm-edit-<?=$s?>" method="POST" action="">
			<input type="hidden" id="<?=$s?>" name="<?=$s?>" value="<?=absint($id)?>">
			<div class="row mb-3">
				<div class="col-lg-7">
					<div class="h-100">
						<div class="sticky-top">
						<div class="mb-3">
							Nội dung áp dụng
							<?php
							$settings = [
								'media_buttons' => false,
								'teeny'         => false,
								'quicktags'     => false,
								'editor_height' => '560',
								'tinymce'       => [
									'toolbar1' => 'bold,italic,underline,alignleft,aligncenter,alignright,alignjustify,link,unlink,bullist,numlist,undo,redo,fullscreen',
									'toolbar2' => 'fontsizeselect,forecolor,pastetext,removeformat,charmap',
									'content_style' => 'body { font-family: Arial, Helvetica, sans-serif; font-size: 16px; }',
									'fontsize_formats' => "8px 10px 12px 14px 16px 18px 20px 22px 24px 26px 28px 30px 32px 34px 36px 38px 40px 48px"
								]
							];
							wp_editor( $data['content'], $s . '_content', $settings);
							?>
							<input type="hidden" id="<?=$s?>_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="sticky-top">
							<?php for ( $n = 1; $n <= 4; $n++ ) { ?>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($data['proc'.$n.'_label']!='')?esc_attr($data['proc'.$n.'_label']):''; ?>" name="<?=$s?>_proc<?=$n?>_label" id="<?=$s?>_proc<?=$n?>_label" placeholder="Ghi chú ngày <?=$n?>">
								<input class="form-control" type="date" value="<?php echo ($data['proc'.$n]!='')?esc_attr(date('Y-m-d', strtotime($data['proc'.$n]))):''; ?>" name="<?=$s?>_proc<?=$n?>" id="<?=$s?>_proc<?=$n?>">
							</div>
							<?php } ?>
							<?php for ( $n = 1; $n <= self::ZALO_COUNT; $n++ ) { ?>
							<div class="mb-3">
								Link nhóm zalo <?=$n?>

								<input type="text" id="<?=$s?>_zalo<?=$n?>" name="<?=$s?>_zalo<?=$n?>" class="form-control" value="<?php echo esc_attr($data['zalo'.$n]); ?>">
							</div>
							<?php } ?>
							<?php for ( $n = 1; $n <= self::URL_COUNT; $n++ ) { ?>
							<div class="mb-3">
								Link dữ liệu <?=$n?>

								<input type="text" id="<?=$s?>_url<?=$n?>" name="<?=$s?>_url<?=$n?>" class="form-control" value="<?php echo esc_attr($data['url'.$n]); ?>">
							</div>
							<?php } ?>
						</div>
					</div>
				</div>
			</div>
			<div id="edit-<?=$s?>-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-<?=$s?>-submit">Lưu lại</button>
			</div>
		</form>
		<?php
		$form = ob_get_clean();

		return $this->ok( [
					'form' => $form
				] );
	}

	/**
	 * Option Unyson của phần tử (nhập ở trang sửa trong admin).
	 */
	public function get_default_data($id) {
		$s = $this->slug;
		return [
			'stage_options' => fw_get_db_post_option($id, $s . '_stage_options'),
			'content' => fw_get_db_post_option($id, $s . '_content'),
			'content_voice' => fw_get_db_post_option($id, $s . '_content_voice'),
			'phone' => fw_get_db_post_option($id, $s . '_phone'),
			'zalo' => fw_get_db_post_option($id, $s . '_zalo'),
			'estimate_link' => fw_get_db_post_option($id, $s . '_estimate_link'),
			'pcpath' => fw_get_db_post_option($id, $s . '_pcpath'),
		];
	}

	public function set_data($id, $data) {
		return update_post_meta($id, '_data', $data);
	}

	public function get_data($id) {
		$data = get_post_meta($id, '_data', true);
		if(empty($data)) $data = [];
		$data += $this->default;
		return $data;
	}

	public function edit_modal() {
		$this->modal( 'edit-' . $this->slug . 's', [ 'static' => true, 'dialog' => 'modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable' ] );
	}

}
