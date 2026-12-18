<?php
/**
 * Lớp dùng chung cho nhóm module: branding (Bộ thương hiệu), cservice (CSKH).
 * Trước đây mỗi module 1 bản chép (class + view + JS), chỉ khác slug và vài chi tiết; nay slug lấy từ $this->slug.
 * Mỗi module chỉ còn modules/<slug>/module.php: return new HV_Branding_Family_Module( '<slug>', [...] ).
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 *
 * Tên theo slug: REST theme-api/v1/<slug>/..., tham số <slug>, <slug>_<trường> (form), class/id HTML <slug>-*, modal #edit-<slug>s,
 * post type/taxonomy <slug>/<slug>_cat, quyền edit_<slug>s, option Unyson <slug>_*, post meta _<slug>_removed/_<slug>_hide.
 * Không có ngữ cảnh: dữ liệu sửa nhanh lưu ở post meta '_data' của chính phần tử (khác nhóm abi lưu ở term meta của mục ngữ cảnh).
 * JS/CSS: mẫu modules/_shared/js/branding-family.js (__SLUG__), CSS mẫu modules/_shared/css/branding-family.css (khóa 'assets').
 *
 * Khác biệt giữa các module khai báo ở khóa 'family' trong module.php (family_arg()), mặc định ở FAMILY_DEFAULTS.
 * Khóa lạ bị báo _doing_it_wrong (check_family_keys()).
 *   control_layout    bố cục nút "Gốc / Slides / Thư mục" ở góc dưới trái ảnh thẻ: 'inline' = một hàng, thứ tự Gốc, Slides, Thư mục (cservice);
 *                     'rows' = hai hàng, "Thư mục" ở hàng trên, nút to đậm có mt-2 (branding).
 *   content_formatter hàm định dạng nội dung "ÁP DỤNG" trong popover trên thẻ: 'format' = wp_format_content() (branding) |
 *                     'the_content' = wp_get_the_content() (cservice). (Nội dung "Đề bài" mặc định và khối get_info luôn dùng wp_format_content.)
 *   editor_height     chiều cao ô soạn "Nội dung áp dụng" của form sửa nhanh (chuỗi px, branding '560', cservice '600').
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Branding_Family_Module extends \HomeViet\Modules\View_Module
{
	/** Giá trị mặc định của khóa 'family' trong module.php. */
	const FAMILY_DEFAULTS = [
		'control_layout'    => 'inline',
		'content_formatter' => 'format',
		'editor_height'     => '600',
	];

	/** Trường văn bản (sanitize_text_field) của dữ liệu sửa nhanh, đúng thứ tự lưu. */
	const TEXT_FIELDS = [ 'proc1_label', 'proc1', 'proc2_label', 'proc2', 'proc3_label', 'proc3', 'proc4_label', 'proc4', 'phone', 'phone2', 'phone3', 'phone4', 'phone5', 'note', 'zalo', 'url' ];

	/** Trường tệp (absint), đứng sau các trường văn bản. */
	const FILE_FIELDS = [ 'file1', 'file2', 'file3', 'file4', 'file5' ];

	/** Dữ liệu sửa nhanh mặc định của phần tử (đầy đủ khóa, giá trị ''), gán ở __construct. */
	public $default = [];

	public function __construct( $slug, array $args = [] ) {
		parent::__construct( $slug, $args );

		$this->check_family_keys();

		// $default quyết định các khóa được ghi vào post meta '_data' (get_data), thứ tự khóa giữ như cũ.
		$this->default = array_fill_keys( array_merge( [ 'content' ], self::TEXT_FIELDS, self::FILE_FIELDS ), '' );
	}

	/** Báo lỗi cấu hình nếu khóa 'family' trong module.php có khóa lạ (gõ sai tên sẽ không có tác dụng nên cần báo). */
	private function check_family_keys() {
		$unknown = array_diff_key( (array) $this->arg( 'family', [] ), self::FAMILY_DEFAULTS );
		if ( $unknown ) {
			_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Module "%s": khóa family không hợp lệ: %s.', $this->slug, implode( ', ', array_keys( $unknown ) ) ) ), '4.22.0' );
		}
	}

	/** Giá trị cấu hình riêng của module (khóa 'family' trong module.php), có mặc định FAMILY_DEFAULTS. */
	protected function family_arg( $key ) {
		$family = array_merge( self::FAMILY_DEFAULTS, (array) $this->arg( 'family', [] ) );
		return $family[ $key ];
	}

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

	public function update_item(\WP_REST_Request $request) {
		$item = $request->get_param($this->slug);

		$item_post = get_post($item);

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		// Tham số form: <slug>_<trường>; vắng mặt thì lưu ''. Nội dung lọc wp_kses_post, trường văn bản sanitize_text_field, tệp absint.
		$read = function ($field, $sanitize) use ($request) {
			$key = $this->slug . '_' . $field;
			return $request->has_param($key) ? $sanitize($request->get_param($key)) : '';
		};

		$new_item_data = [ 'content' => $read('content', 'wp_kses_post') ];
		foreach (self::TEXT_FIELDS as $field) {
			$new_item_data[$field] = $read($field, 'sanitize_text_field');
		}
		foreach (self::FILE_FIELDS as $field) {
			$new_item_data[$field] = $read($field, 'absint');
		}

		$this->set_data($item, $new_item_data);

		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}
	public function get_info(\WP_REST_Request $request) {
		$item = $request->get_param($this->slug);

		$item_post = get_post($item);

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response = [
			'content' => '',
			'info' => '',
			'zalo' => '',
			'proc1' => '',
			'proc2' => '',
			'proc3' => '',
			'proc4' => '',
		];
		

		$default = $this->get_default_data($item);

		// File mặc định (trước đây biến $default_files chưa được khai báo ở đây => nút File xanh mất sau khi sửa nhanh)
		$default_files = [];
		if($default['file1']) $default_files['file1'] = $default['file1'];
		if($default['file2']) $default_files['file2'] = $default['file2'];
		if($default['file3']) $default_files['file3'] = $default['file3'];
		if($default['file4']) $default_files['file4'] = $default['file4'];
		if($default['file5']) $default_files['file5'] = $default['file5'];

		$item_data = $this->get_data($item);

		$response['zalo'] = ($item_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($item_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response['zalo'] .= ($default['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default['zalo']).'" target="_blank">Zalo</a>':'';
		
		$response['proc1'] = ($item_data['proc1']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['proc1_label']).'">'.esc_html(date('d/m', strtotime($item_data['proc1']))).'</div>':'';
		$response['proc2'] = ($item_data['proc2']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['proc2_label']).'">'.esc_html(date('d/m', strtotime($item_data['proc2']))).'</div>':'';
		$response['proc3'] = ($item_data['proc3']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['proc3_label']).'">'.esc_html(date('d/m', strtotime($item_data['proc3']))).'</div>':'';
		$response['proc4'] = ($item_data['proc4']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['proc4_label']).'">'.esc_html(date('d/m', strtotime($item_data['proc4']))).'</div>':'';

		ob_start();
		
		if($item_data['content']!='') {
			$content = '<div class="copy-text">'.wp_format_content($item_data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response['content'] = ob_get_clean();

		ob_start();
		?>
		<div class="<?=$this->slug?>-title pt-3 mb-2 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $item )); ?>
		</div>

		<?php
		
		if($default['phone']) {
			$phone_number_2 = sanitize_phone_number($default['phone']);
			?>
			<div class="<?=$this->slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-yellow fw-bold"><?php echo esc_html($default['phone']); ?></span>
				<?php
				if($phone_number_2!='') {
					?>
					<a href="<?=esc_url(zalo_chat_url($phone_number_2))?>" class="btn btn-sm btn-warning ms-2" target="_blank">Zalo</a>
					<?php
				}
				?>
			</div>
			<?php
		}

		if($item_data['phone']) {
			$phone_number_2 = sanitize_phone_number($item_data['phone']);
			?>
			<div class="<?=$this->slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($item_data['phone']); ?></span>
				<?php
				if($phone_number_2!='') {
					?>
					<a href="<?=esc_url(zalo_chat_url($phone_number_2))?>" class="btn btn-sm btn-warning ms-2" target="_blank">Zalo</a>
					<?php
				}
				?>
			</div>
			<?php
		}

		if($item_data['phone2']) {
			$phone_number_2 = sanitize_phone_number($item_data['phone2']);
			?>
			<div class="<?=$this->slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($item_data['phone2']); ?></span>
				<?php
				if($phone_number_2!='') {
					?>
					<a href="<?=esc_url(zalo_chat_url($phone_number_2))?>" class="btn btn-sm btn-warning ms-2" target="_blank">Zalo</a>
					<?php
				}
				?>
			</div>
			<?php
		}

		if($item_data['phone3']) {
			$phone_number_2 = sanitize_phone_number($item_data['phone3']);
			?>
			<div class="<?=$this->slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($item_data['phone3']); ?></span>
				<?php
				if($phone_number_2!='') {
					?>
					<a href="<?=esc_url(zalo_chat_url($phone_number_2))?>" class="btn btn-sm btn-warning ms-2" target="_blank">Zalo</a>
					<?php
				}
				?>
			</div>
			<?php
		}

		if($item_data['phone4']) {
			$phone_number_2 = sanitize_phone_number($item_data['phone4']);
			?>
			<div class="<?=$this->slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($item_data['phone4']); ?></span>
				<?php
				if($phone_number_2!='') {
					?>
					<a href="<?=esc_url(zalo_chat_url($phone_number_2))?>" class="btn btn-sm btn-warning ms-2" target="_blank">Zalo</a>
					<?php
				}
				?>
			</div>
			<?php
		}

		if($item_data['phone5']) {
			$phone_number_2 = sanitize_phone_number($item_data['phone5']);
			?>
			<div class="<?=$this->slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($item_data['phone5']); ?></span>
				<?php
				if($phone_number_2!='') {
					?>
					<a href="<?=esc_url(zalo_chat_url($phone_number_2))?>" class="btn btn-sm btn-warning ms-2" target="_blank">Zalo</a>
					<?php
				}
				?>
			</div>
			<?php
		}
		
		if($default['note']) {
		?>
		<div class="<?=$this->slug?>-note mt-2">
			<div class="text-yellow fw-bold"><?php echo esc_html($default['note']); ?></div>
		</div>
		<?php
		}

		if($item_data['note']) {
		?>
		<div class="<?=$this->slug?>-note mt-2">
			<div class="text-red fw-bold"><?php echo esc_html($item_data['note']); ?></div>
		</div>
		<?php
		}

		if($default_files) { ?>
		<div class="d-flex flex-wrap justify-content-center <?=$this->slug?>-files mt-2">
			<?php
			if(isset($default_files['file1'])) {
				$file_url = wp_get_attachment_url($default_files['file1']['attachment_id']);
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 1</a>
				<?php
			}
			if(isset($default_files['file2'])) {
				$file_url = wp_get_attachment_url($default_files['file2']['attachment_id']);
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 2</a>
				<?php
			}
			if(isset($default_files['file3'])) {
				$file_url = wp_get_attachment_url($default_files['file3']['attachment_id']);
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 3</a>
				<?php
			}
			if(isset($default_files['file4'])) {
				$file_url = wp_get_attachment_url($default_files['file4']['attachment_id']);
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 4</a>
				<?php
			}
			if(isset($default_files['file5'])) {
				$file_url = wp_get_attachment_url($default_files['file5']['attachment_id']);
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 5</a>
				<?php
			}
			?>
		</div>
		<?php } ?>

		<?php if($item_data['file1'] || $item_data['file2'] || $item_data['file3'] || $item_data['file4'] || $item_data['file5']) { ?>
		<div class="d-flex flex-wrap justify-content-center <?=$this->slug?>-files mt-2">
			<?php
			if($item_data['file1']) {
				$file_url = wp_get_attachment_url($item_data['file1']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 1</a>
				<?php
			}
			if($item_data['file2']) {
				$file_url = wp_get_attachment_url($item_data['file2']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 2</a>
				<?php
			}
			if($item_data['file3']) {
				$file_url = wp_get_attachment_url($item_data['file3']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 3</a>
				<?php
			}
			if($item_data['file4']) {
				$file_url = wp_get_attachment_url($item_data['file4']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 4</a>
				<?php
			}
			if($item_data['file5']) {
				$file_url = wp_get_attachment_url($item_data['file5']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 5</a>
				<?php
			}
			?>
		</div>
		<?php } ?>

		<div class="d-flex flex-wrap justify-content-center <?=$this->slug?>-urls mb-2">
			<?php
			if($item_data['url']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($item_data['url'])?>" target="_blank">Link dữ liệu</a>
				<?php
			}
			?>
		</div>
		<?php
		$response['info'] = ob_get_clean();
		
		return $this->ok( $response );
	}

	public function get_edit_form(\WP_REST_Request $request) {
		$item = $request->get_param($this->slug);

		$item_post = get_post($item);

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$item_data = $this->get_data($item);
		
		ob_start();
		?>
		<form id="frm-edit-<?=$this->slug?>" method="POST" action="">
			<input type="hidden" id="<?=$this->slug?>" name="<?=$this->slug?>" value="<?=$item?>">
			<div class="row">
				<div class="col-lg-7">
					<div class="h-100">
						<div class="mb-3 sticky-top">
							Nội dung áp dụng
							<?php
							$settings = [
								'media_buttons' => false,
								'teeny'         => false,
								'quicktags'     => false,
								'editor_height' => $this->family_arg('editor_height'),
								'tinymce'       => [
									'toolbar1' => 'bold,italic,underline,alignleft,aligncenter,alignright,alignjustify,link,unlink,bullist,numlist,undo,redo,fullscreen',
									'toolbar2' => 'fontsizeselect,forecolor,pastetext,removeformat,charmap',
									'content_style' => 'body { font-family: Arial, Helvetica, sans-serif; font-size: 16px; }',
									'fontsize_formats' => "8px 10px 12px 14px 16px 18px 20px 22px 24px 26px 28px 30px 32px 34px 36px 38px 40px 48px"
								]
							];
							wp_editor( $item_data['content'], $this->slug.'_content', $settings);
							?>
							<input type="hidden" id="<?=$this->slug?>_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
					</div>
				</div>
				<div class="col-lg-5 pb-3">
					<div class="h-100">
						<div class="sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($item_data['proc1_label']!='')?esc_html($item_data['proc1_label']):''; ?>" name="<?=$this->slug?>_proc1_label" id="<?=$this->slug?>_proc1_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo ($item_data['proc1']!='')?esc_html(date('Y-m-d', strtotime($item_data['proc1']))):''; ?>" name="<?=$this->slug?>_proc1" id="<?=$this->slug?>_proc1">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($item_data['proc2_label']!='')?esc_html($item_data['proc2_label']):''; ?>" name="<?=$this->slug?>_proc2_label" id="<?=$this->slug?>_proc2_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo ($item_data['proc2']!='')?esc_html(date('Y-m-d', strtotime($item_data['proc2']))):''; ?>" name="<?=$this->slug?>_proc2" id="<?=$this->slug?>_proc2">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($item_data['proc3_label']!='')?esc_html($item_data['proc3_label']):''; ?>" name="<?=$this->slug?>_proc3_label" id="<?=$this->slug?>_proc3_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo ($item_data['proc3']!='')?esc_html(date('Y-m-d', strtotime($item_data['proc3']))):''; ?>" name="<?=$this->slug?>_proc3" id="<?=$this->slug?>_proc3">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($item_data['proc4_label']!='')?esc_html($item_data['proc4_label']):''; ?>" name="<?=$this->slug?>_proc4_label" id="<?=$this->slug?>_proc4_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo ($item_data['proc4']!='')?esc_html(date('Y-m-d', strtotime($item_data['proc4']))):''; ?>" name="<?=$this->slug?>_proc4" id="<?=$this->slug?>_proc4">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 1
								<input type="text" id="<?=$this->slug?>_phone" name="<?=$this->slug?>_phone" class="form-control" value="<?php echo esc_attr($item_data['phone']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 2
								<input type="text" id="<?=$this->slug?>_phone2" name="<?=$this->slug?>_phone2" class="form-control" value="<?php echo esc_attr($item_data['phone2']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 3
								<input type="text" id="<?=$this->slug?>_phone3" name="<?=$this->slug?>_phone3" class="form-control" value="<?php echo esc_attr($item_data['phone3']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 4
								<input type="text" id="<?=$this->slug?>_phone4" name="<?=$this->slug?>_phone4" class="form-control" value="<?php echo esc_attr($item_data['phone4']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 5
								<input type="text" id="<?=$this->slug?>_phone5" name="<?=$this->slug?>_phone5" class="form-control" value="<?php echo esc_attr($item_data['phone5']); ?>">
							</div>
							<div class="mb-3">
								Người kết nối
								<input type="text" id="<?=$this->slug?>_note" name="<?=$this->slug?>_note" class="form-control" value="<?php echo esc_attr($item_data['note']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo
								<input type="text" id="<?=$this->slug?>_zalo" name="<?=$this->slug?>_zalo" class="form-control" value="<?php echo esc_attr($item_data['zalo']); ?>">
							</div>
							<div class="mb-3">
								Link dữ liệu
								<input type="text" id="<?=$this->slug?>_url" name="<?=$this->slug?>_url" class="form-control" value="<?php echo esc_attr($item_data['url']); ?>">
							</div>
			
							<div class="mb-3">
								File 1
								<div class="<?=$this->slug?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->slug?>_file" name="<?=$this->slug?>_file1" value="<?php echo ($item_data['file1'])?absint($item_data['file1']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file1']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file1'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file1'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->slug?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
								
							</div>
							<div class="mb-3">
								File 2
								<div class="<?=$this->slug?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->slug?>_file" name="<?=$this->slug?>_file2" value="<?php echo ($item_data['file2'])?absint($item_data['file2']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file2']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file2'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file2'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->slug?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
								
							</div>
							<div class="mb-3">
								File 3
								<div class="<?=$this->slug?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->slug?>_file" name="<?=$this->slug?>_file3" value="<?php echo ($item_data['file3'])?absint($item_data['file3']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file3']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file3'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file3'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->slug?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
								
							</div>
							<div class="mb-3">
								File 4
								<div class="<?=$this->slug?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->slug?>_file" name="<?=$this->slug?>_file4" value="<?php echo ($item_data['file4'])?absint($item_data['file4']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file4']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file4'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file4'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->slug?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
								
							</div>
							<div class="mb-3">
								File 5
								<div class="<?=$this->slug?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->slug?>_file" name="<?=$this->slug?>_file5" value="<?php echo ($item_data['file5'])?absint($item_data['file5']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file5']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file5'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file5'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->slug?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
								
							</div>
						</div>
					</div>
				</div>
			</div>
			<div id="edit-<?=$this->slug?>-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-<?=$this->slug?>-submit">Lưu lại</button>
			</div>
		</form>
		<?php
		$form = ob_get_clean();

		return $this->ok( [
					'form' => $form
				] );
	}

	public function get_default_data($item) {
		$data = [];
		foreach (array_merge(['content', 'content_voice', 'phone', 'zalo', 'note', 'url', 'pcpath', 'slides'], self::FILE_FIELDS) as $field) {
			$data[$field] = fw_get_db_post_option($item, $this->slug . '_' . $field);
		}
		return $data;
	}
	public function set_data($item, $data) {
		return update_post_meta($item, '_data', $data);
	}

	public function get_data($item) {
		$item_data = get_post_meta($item, '_data', true);
		if(empty($item_data)) $item_data = [];
		$item_data += $this->default;
		return $item_data;
	}

	public function edit_modal() {
		$this->modal( 'edit-' . $this->slug . 's', [ 'static' => true ] );
	}

}
