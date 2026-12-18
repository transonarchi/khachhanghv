<?php
/**
 * Module "pprogress" (chuyển từ shortcode Unyson [pprogress]). Khai báo trong modules/pprogress/module.php.
 * Lớp dùng chung cho module cùng kiểu: "xuonggo" (modules/xuonggo/module.php) dùng lại lớp này, view và JS.
 * Mọi tên theo slug (post type, tham số REST, term meta, id/class HTML) lấy từ $this->slug; ngữ cảnh khách hàng
 * (taxonomy ppcustomer, tham số ppcustomer) dùng chung giữa các module. Với slug "pprogress" mọi giá trị y như cũ.
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Pprogress_Module extends \HomeViet\Modules\View_Module
{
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
		'phone'=>'',
		'pconnect'=>'',
		'zalo'=>'',
		'media_link'=>'',
		'estimate'=>'',
		'progress'=>'',
		'file_id'=>'',
		'link1'=>'',
		'link2'=>'',
		'link3'=>'',
		'link4'=>'',
		'link5'=>'',
		'link6'=>'',
		'link7'=>'',
		'link8'=>'',
		'link9'=>'',
		'link10'=>'',
		'images' => '',
		'location' => '',
	];

	/**
	 * View và JS luôn nằm ở modules/pprogress/ dù slug là gì (module cùng kiểu như xuonggo chỉ có module.php).
	 */
	protected function view_file() {
		return __DIR__ . '/views/view.php';
	}

	/**
	 * CSS: theo 'css_template' như View_Module. JS: pprogress nạp file như cũ; module khác (slug khác) dùng chung
	 * file static/js/scripts.js, thay "pprogress" bằng slug (URL REST, class, id, data-*) rồi in inline.
	 */
	protected function enqueue_assets() {
		parent::enqueue_assets();

		$file = __DIR__ . '/static/js/scripts.js';
		if ( 'pprogress' === $this->slug || ! file_exists( $file ) ) {
			return;
		}

		$a      = array_merge( [
			'version'     => null,
			'js_version'  => null,
			'script_deps' => [ 'jquery', 'jquery-ui-sortable' ],
		], (array) $this->arg( 'assets', [] ) );
		$handle = 'fw-shortcode-' . $this->slug;

		wp_register_script( $handle, false, $a['script_deps'], null !== $a['js_version'] ? $a['js_version'] : $a['version'], true );
		wp_enqueue_script( $handle );
		// Mọi chuỗi 'pprogress' trong scripts.js đều bị thay bằng slug; thêm chuỗi dùng chung (vd ppcustomer) thì đừng chứa 'pprogress'.
		$js = str_replace( 'pprogress', $this->slug, file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		wp_add_inline_script( $handle, str_replace( '</', '<\\/', $js ) );
	}

	public function rest_api_init() {
		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_pprogress_data' ], [ 'id' => $this->arg_id() ] );

		$this->route( 'attachment-delete', WP_REST_Server::DELETABLE, [ $this, 'attachment_delete' ], [
			'ppcustomer' => $this->arg_id(),
			$this->post_type() => $this->arg_id(),
			'attachment' => $this->arg_id(),
		] );

		$this->route( 'edit-form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [
			'ppcustomer' => $this->arg_id(),
			$this->post_type() => $this->arg_id(),
		] );

		$this->route( 'get-info', WP_REST_Server::READABLE, [ $this, 'get_info' ], [
			'ppcustomer' => $this->arg_id(),
			$this->post_type() => $this->arg_id(),
		] );

		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_pprogress' ], [
			'ppcustomer' => $this->arg_id(),
			$this->post_type() => $this->arg_id(),
		] );

		$this->route( 'check-uploaded-chunks', WP_REST_Server::READABLE, [ $this, 'check_uploaded_chunks' ] );

		$this->route( 'chunk-upload', WP_REST_Server::CREATABLE, [ $this, 'chunk_upload' ], [
			'ppcustomer' => $this->arg_id(),
			$this->post_type() => $this->arg_id(),
		] );

		$this->route( 'toggle-hide', WP_REST_Server::CREATABLE, [ $this, 'pprogress_toggle_hide' ], [
			'ppcustomer' => $this->arg_id(),
			$this->post_type() => $this->arg_id(),
		] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'pprogress_toggle' ], [
			'ppcustomer' => $this->arg_id(),
			$this->post_type() => $this->arg_id(),
		] );

		$this->route( 'sort', WP_REST_Server::CREATABLE, [ $this, 'sort' ], [ 'ids' => $this->arg_ids() ] );

		$this->route( 'arrange-item', 'POST', [ $this, 'arrange_item' ], [
			'id' => $this->arg_id(),
			'ids' => $this->arg_ids(),
			'direction' => $this->arg_direction(),
		] );
	}

	public function pprogress_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, $this->slug . '_removed', [ 'param' => 'ppcustomer', 'taxonomy' => 'ppcustomer', 'error' => 'rest_ppcustomer_not_found' ] );
	}

	public function pprogress_toggle_hide( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, $this->slug . '_show', [ 'param' => 'ppcustomer', 'taxonomy' => 'ppcustomer', 'error' => 'rest_ppcustomer_not_found' ] );
	}

	public function chunk_upload(\WP_REST_Request $request) {
		$response = [
			'completed' => false,
			'url' => '',
			'file_id' => '',
			'filename' => '',
			'msg' => ''
		];

		$ppcustomer = $request->has_param('ppcustomer')?absint($request->get_param('ppcustomer')):0;
		$pprogress = $request->has_param($this->post_type())?absint($request->get_param($this->post_type())):0;

		$ppcustomer_term = get_term_by( 'term_id', $ppcustomer, 'ppcustomer' );
		$pprogress_post = get_post($pprogress);

		if ($ppcustomer_term === false) {
			return $this->error( 'rest_ppcustomer_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$pprogress_post || $pprogress_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_' . $this->post_type() . '_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$chunk = $this->receive_chunk($request);
		if (is_wp_error($chunk)) {
			return $chunk;
		}

		// Mảnh cuối: receive_chunk đã ghép và đưa tệp vào Media Library
		if ($chunk !== null) {
			$fileName = $chunk['file_name'];
			$attach_id = $chunk['attach_id'];

			if(!($attach_id instanceof \WP_Error)) {
				$data = $this->get_data($ppcustomer);
				$pprogress_data = $this->item_data_from_data($pprogress, $data);

				if($pprogress_data['file_id']) $this->maybe_delete_attachment($pprogress_data['file_id']);

				$pprogress_data['file_id'] = $attach_id;

				$data[$pprogress] = $pprogress_data;

				$this->set_data($ppcustomer, $data);

				// Trả về ID hoặc URL nếu bạn cần xử lý tiếp
				$file_url = wp_get_attachment_url($attach_id);
				$response['completed'] = true;
				$response['file_id'] = $attach_id;
				$response['url'] = $file_url;
				$response['filename'] = $fileName;
			} else {
				$response['msg'] = $attach_id->get_error_message();
			}
		}
		
		return $this->ok( $response );
	}

	public function update_pprogress(\WP_REST_Request $request) {
		$ppcustomer = $request->get_param('ppcustomer');
		$pprogress = $request->get_param($this->post_type());

		$ppcustomer_term = get_term_by( 'term_id', $ppcustomer, 'ppcustomer' );
		$pprogress_post = get_post($pprogress);

		if ($ppcustomer_term === false) {
			return $this->error( 'rest_ppcustomer_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$pprogress_post || $pprogress_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_' . $this->post_type() . '_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$pprogress_content = $request->has_param($this->slug.'_content')?wp_kses_post($request->get_param($this->slug.'_content')):'';
		$pprogress_phone = $request->has_param($this->slug.'_phone')?sanitize_text_field($request->get_param($this->slug.'_phone')):'';
		$pprogress_zalo = $request->has_param($this->slug.'_zalo')?sanitize_text_field($request->get_param($this->slug.'_zalo')):'';
		$pprogress_pconnect = $request->has_param($this->slug.'_pconnect')?sanitize_text_field($request->get_param($this->slug.'_pconnect')):'';
		$pprogress_estimate = $request->has_param($this->slug.'_estimate')?sanitize_url($request->get_param($this->slug.'_estimate')):'';
		$pprogress_progress = $request->has_param($this->slug.'_progress')?sanitize_url($request->get_param($this->slug.'_progress')):'';
		$pprogress_media_link = $request->has_param($this->slug.'_media_link')?sanitize_url($request->get_param($this->slug.'_media_link')):'';
		$pprogress_file_id = $request->has_param($this->slug.'_file_id')?absint($request->get_param($this->slug.'_file_id')):'';
		
		$pprogress_proc1_label = $request->has_param($this->slug.'_proc1_label')?sanitize_text_field($request->get_param($this->slug.'_proc1_label')):'';
		$pprogress_proc1 = $request->has_param($this->slug.'_proc1')?sanitize_text_field($request->get_param($this->slug.'_proc1')):'';
		$pprogress_proc2_label = $request->has_param($this->slug.'_proc2_label')?sanitize_text_field($request->get_param($this->slug.'_proc2_label')):'';
		$pprogress_proc2 = $request->has_param($this->slug.'_proc2')?sanitize_text_field($request->get_param($this->slug.'_proc2')):'';
		$pprogress_proc3_label = $request->has_param($this->slug.'_proc3_label')?sanitize_text_field($request->get_param($this->slug.'_proc3_label')):'';
		$pprogress_proc3 = $request->has_param($this->slug.'_proc3')?sanitize_text_field($request->get_param($this->slug.'_proc3')):'';
		$pprogress_proc4_label = $request->has_param($this->slug.'_proc4_label')?sanitize_text_field($request->get_param($this->slug.'_proc4_label')):'';
		$pprogress_proc4 = $request->has_param($this->slug.'_proc4')?sanitize_text_field($request->get_param($this->slug.'_proc4')):'';

		$pprogress_link1 = $request->has_param($this->slug.'_link1')?sanitize_text_field($request->get_param($this->slug.'_link1')):'';
		$pprogress_link2 = $request->has_param($this->slug.'_link2')?sanitize_text_field($request->get_param($this->slug.'_link2')):'';
		$pprogress_link3 = $request->has_param($this->slug.'_link3')?sanitize_text_field($request->get_param($this->slug.'_link3')):'';
		$pprogress_link4 = $request->has_param($this->slug.'_link4')?sanitize_text_field($request->get_param($this->slug.'_link4')):'';
		$pprogress_link5 = $request->has_param($this->slug.'_link5')?sanitize_text_field($request->get_param($this->slug.'_link5')):'';
		$pprogress_link6 = $request->has_param($this->slug.'_link6')?sanitize_text_field($request->get_param($this->slug.'_link6')):'';
		$pprogress_link7 = $request->has_param($this->slug.'_link7')?sanitize_text_field($request->get_param($this->slug.'_link7')):'';
		$pprogress_link8 = $request->has_param($this->slug.'_link8')?sanitize_text_field($request->get_param($this->slug.'_link8')):'';
		$pprogress_link9 = $request->has_param($this->slug.'_link9')?sanitize_text_field($request->get_param($this->slug.'_link9')):'';
		$pprogress_link10 = $request->has_param($this->slug.'_link10')?sanitize_text_field($request->get_param($this->slug.'_link10')):'';

		$pprogress_images = $request->has_param($this->slug.'_images')?$request->get_param($this->slug.'_images'):'';
		if(!empty($pprogress_images)) $pprogress_images = array_map('absint', $pprogress_images);
			
		$data = $this->get_data($ppcustomer);
		$pprogress_data = $this->item_data_from_data($pprogress, $data);

		$new_pprogress_data = [
			'content' => $pprogress_content,
			'proc1_label' => $pprogress_proc1_label,
			'proc1' => $pprogress_proc1,
			'proc2_label' => $pprogress_proc2_label,
			'proc2' => $pprogress_proc2,
			'proc3_label' => $pprogress_proc3_label,
			'proc3' => $pprogress_proc3,
			'proc4_label' => $pprogress_proc4_label,
			'proc4' => $pprogress_proc4,
			'phone' => $pprogress_phone,
			'pconnect' => $pprogress_pconnect,
			'zalo' => $pprogress_zalo,
			'media_link' => $pprogress_media_link,
			'estimate' => $pprogress_estimate,
			'progress' => $pprogress_progress,
			'file_id' => ($pprogress_file_id!=0)?$pprogress_file_id:'',
			'link1' => $pprogress_link1,
			'link2' => $pprogress_link2,
			'link3' => $pprogress_link3,
			'link4' => $pprogress_link4,
			'link5' => $pprogress_link5,
			'link6' => $pprogress_link6,
			'link7' => $pprogress_link7,
			'link8' => $pprogress_link8,
			'link9' => $pprogress_link9,
			'link10' => $pprogress_link10,
			'images' => $pprogress_images,
		];

		// B1: tệp chỉ nhận ID đang lưu / ID hợp lệ của chính người dùng, không nhận ID tùy ý từ request
		$new_pprogress_data = $this->guard_item_attachments($new_pprogress_data, $pprogress_data, ['file_id'], ['images']);

		if($new_pprogress_data['file_id']=='' || $new_pprogress_data['file_id']==0) {
			if(isset($pprogress_data['file_id']) && $pprogress_data['file_id']) $this->maybe_delete_attachment($pprogress_data['file_id']);
		}

		$data[$pprogress] = $new_pprogress_data;

		$this->set_data($ppcustomer, $data);

		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}

	public function get_info(\WP_REST_Request $request) {
		$slug = esc_attr($this->slug); // tiền tố id/class/tên trường HTML

		$ppcustomer = $request->get_param('ppcustomer');
		$pprogress = $request->get_param($this->post_type());

		$ppcustomer_term = get_term_by( 'term_id', $ppcustomer, 'ppcustomer' );
		$pprogress_post = get_post($pprogress);

		if ($ppcustomer_term === false) {
			return $this->error( 'rest_ppcustomer_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$pprogress_post || $pprogress_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_' . $this->post_type() . '_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response = [
			'content' => '',
			'info' => '',
			'zalo' => '',
			'proc1' => '',
			'proc2' => '',
			'proc3' => '',
			'proc4' => '',
			'file' => '',
			'media' => '',
			'images' => '',
		];

		$default = $this->get_default_data($pprogress);

		$pprogress_data = $this->get_pprogress_data($pprogress, $ppcustomer);

		$response['zalo'] = ($pprogress_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($pprogress_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response['zalo'] .= ($default['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default['zalo']).'" target="_blank">Zalo</a>':'';

		$response['file'] = ($pprogress_data['file_id'])?'<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="'.esc_url(wp_get_attachment_url($pprogress_data['file_id'])).'" target="_blank">TẢI FILE</a>':'';
		
		$response['proc1'] = (isset($pprogress_data['proc1']) && $pprogress_data['proc1']!='')?'<div class="bg-danger" title="'.esc_attr($pprogress_data['proc1_label']).'">'.esc_html(date('d/m', strtotime($pprogress_data['proc1']))).'</div>':'';
		$response['proc2'] = (isset($pprogress_data['proc2']) && $pprogress_data['proc2']!='')?'<div class="bg-danger" title="'.esc_attr($pprogress_data['proc2_label']).'">'.esc_html(date('d/m', strtotime($pprogress_data['proc2']))).'</div>':'';
		$response['proc3'] = (isset($pprogress_data['proc3']) && $pprogress_data['proc3']!='')?'<div class="bg-danger" title="'.esc_attr($pprogress_data['proc3_label']).'">'.esc_html(date('d/m', strtotime($pprogress_data['proc3']))).'</div>':'';
		$response['proc4'] = (isset($pprogress_data['proc4']) && $pprogress_data['proc4']!='')?'<div class="bg-danger" title="'.esc_attr($pprogress_data['proc4_label']).'">'.esc_html(date('d/m', strtotime($pprogress_data['proc4']))).'</div>':'';

		ob_start();
		
		if($pprogress_data['content']!='') {
			$content = '<div class="copy-text">'.wp_format_content($pprogress_data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response['content'] = ob_get_clean();

		if($pprogress_data['images']) {
			ob_start();
			$index = 0;
			foreach ($pprogress_data['images'] as $attachment_id) {
				$full_src = wp_get_attachment_image_src( $attachment_id, 'full' );
				if(!empty($full_src)) {
					?>
					<a class="<?php echo ($index>0)?'d-none':'d-block w-100 h-100'; ?>" href="<?php echo esc_url($full_src[0]); ?>" data-pswp-width="<?=absint($full_src[1])?>" data-pswp-height="<?=absint($full_src[2])?>">
						<?php if($index==0) echo wp_get_attachment_image( $attachment_id, 'large', false, ['class'=>'object-fit-cover w-100 h-100'] ); ?>
					</a>
					<?php
					$index++;
				}
			}
			$response['images'] = trim(ob_get_clean());
		}

		ob_start();
		?>
		<div class="<?=$slug?>-title pt-3 mb-1 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $pprogress )); ?>
		</div>
		<?php

		if($default['phone']) {
			$phone_number_2 = sanitize_phone_number($default['phone']);
			?>
			<div class="<?=$slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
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

		if($pprogress_data['phone']) {
			$phone_number_2 = sanitize_phone_number($pprogress_data['phone']);
			?>
			<div class="<?=$slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($pprogress_data['phone']); ?></span>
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

		if($default['pconnect']) {
			$phone_number_2 = sanitize_phone_number($default['pconnect']);
			?>
			<div class="<?=$slug?>-pconnect mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-yellow fw-bold"><?php echo esc_html($default['pconnect']); ?></span>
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

		if($pprogress_data['pconnect']) {
			$phone_number_2 = sanitize_phone_number($pprogress_data['pconnect']);
			?>
			<div class="<?=$slug?>-pconnect mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($pprogress_data['pconnect']); ?></span>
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

		?>
		<div class="<?=$slug?>-estimate d-flex justify-content-center align-items-center flex-wrap">
			<?php if($pprogress_data['estimate']) { ?>
			<a href="<?=esc_url($pprogress_data['estimate'])?>" class="btn btn-sm btn-danger m-1" target="_blank">Chi tiết</a>
			<?php } ?>
			<?php if($pprogress_data['progress']) { ?>
			<a href="<?=esc_url($pprogress_data['progress'])?>" class="btn btn-sm btn-danger m-1" target="_blank">Tiến độ</a>
			<?php } ?>
			<?php if($default['location']) { ?>
			<a href="<?=esc_url($default['location'])?>" class="btn btn-sm btn-primary m-1" target="_blank">Định vị</a>
			<?php } ?>
		</div>
		<div class="d-flex flex-wrap justify-content-center <?=$slug?>-links">
			<?php
			if($pprogress_data['link1']!='') {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link1'])?>" target="_blank">Link 1</a>
				<?php
			}
			if($pprogress_data['link2']!='') {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link2'])?>" target="_blank">Link 2</a>
				<?php
			}
			if($pprogress_data['link3']!='') {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link3'])?>" target="_blank">Link 3</a>
				<?php
			}
			if($pprogress_data['link4']!='') {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link4'])?>" target="_blank">Link 4</a>
				<?php
			}
			if($pprogress_data['link5']!='') {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link5'])?>" target="_blank">Link 5</a>
				<?php
			}
			if($pprogress_data['link6']!='') {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link6'])?>" target="_blank">Link 6</a>
				<?php
			}
			if($pprogress_data['link7']!='') {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link7'])?>" target="_blank">Link 7</a>
				<?php
			}
			if($pprogress_data['link8']!='') {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link8'])?>" target="_blank">Link 8</a>
				<?php
			}
			if($pprogress_data['link9']!='') {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link9'])?>" target="_blank">Link 9</a>
				<?php
			}
			if($pprogress_data['link10']!='') {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link10'])?>" target="_blank">Link 10</a>
				<?php
			}
			?>
		</div>
		<?php
		$response['info'] = ob_get_clean();

		return $this->ok( $response );
	}

	public function get_edit_form(\WP_REST_Request $request) {
		$slug = esc_attr($this->slug); // tiền tố id/class/tên trường HTML

		$ppcustomer = $request->get_param('ppcustomer');
		$pprogress = $request->get_param($this->post_type());

		$ppcustomer_term = get_term_by( 'term_id', $ppcustomer, 'ppcustomer' );
		$pprogress_post = get_post($pprogress);

		if ($ppcustomer_term === false) {
			return $this->error( 'rest_ppcustomer_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$pprogress_post || $pprogress_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_' . $this->post_type() . '_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$pprogress_data = $this->get_pprogress_data($pprogress, $ppcustomer);

		$file_url = (isset($pprogress_data['file_id']) && $pprogress_data['file_id']!='')?wp_get_attachment_url($pprogress_data['file_id']):'';

		ob_start();
		?>
		<form id="frm-edit-<?=$slug?>" method="POST" action="" enctype="multipart/form-data">
			<input type="hidden" id="ppcustomer" name="ppcustomer" value="<?=absint($ppcustomer)?>">
			<input type="hidden" id="<?=$slug?>" name="<?=$slug?>" value="<?=absint($pprogress)?>">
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
								'editor_height' => '600',
								'tinymce'       => [
									'toolbar1' => 'bold,italic,underline,alignleft,aligncenter,alignright,alignjustify,link,unlink,bullist,numlist,undo,redo,fullscreen',
									'toolbar2' => 'fontsizeselect,forecolor,pastetext,removeformat,charmap',
									'content_style' => 'body { font-family: Arial, Helvetica, sans-serif; font-size: 16px; }',
									'fontsize_formats' => "8px 10px 12px 14px 16px 18px 20px 22px 24px 26px 28px 30px 32px 34px 36px 38px 40px 48px"
								]
							];
							wp_editor( $pprogress_data['content'], $this->slug.'_content', $settings);
							?>
							<input type="hidden" id="<?=$slug?>_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="mb-3 sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($pprogress_data['proc1_label']!='')?esc_html($pprogress_data['proc1_label']):''; ?>" name="<?=$slug?>_proc1_label" id="<?=$slug?>_proc1_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo ($pprogress_data['proc1']!='')?esc_html(date('Y-m-d', strtotime($pprogress_data['proc1']))):''; ?>" name="<?=$slug?>_proc1" id="<?=$slug?>_proc1">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($pprogress_data['proc2_label']!='')?esc_html($pprogress_data['proc2_label']):''; ?>" name="<?=$slug?>_proc2_label" id="<?=$slug?>_proc2_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo ($pprogress_data['proc2']!='')?esc_html(date('Y-m-d', strtotime($pprogress_data['proc2']))):''; ?>" name="<?=$slug?>_proc2" id="<?=$slug?>_proc2">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($pprogress_data['proc3_label']!='')?esc_html($pprogress_data['proc3_label']):''; ?>" name="<?=$slug?>_proc3_label" id="<?=$slug?>_proc3_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo ($pprogress_data['proc3']!='')?esc_html(date('Y-m-d', strtotime($pprogress_data['proc3']))):''; ?>" name="<?=$slug?>_proc3" id="<?=$slug?>_proc3">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($pprogress_data['proc4_label']!='')?esc_html($pprogress_data['proc4_label']):''; ?>" name="<?=$slug?>_proc4_label" id="<?=$slug?>_proc4_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo ($pprogress_data['proc4']!='')?esc_html(date('Y-m-d', strtotime($pprogress_data['proc4']))):''; ?>" name="<?=$slug?>_proc4" id="<?=$slug?>_proc4">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại
								<input type="text" id="<?=$slug?>_phone" name="<?=$slug?>_phone" class="form-control" value="<?php echo esc_attr($pprogress_data['phone']); ?>">
							</div>
							<div class="mb-3">
								Người kết nối
								<input type="text" id="<?=$slug?>_pconnect" name="<?=$slug?>_pconnect" class="form-control" value="<?php echo esc_attr($pprogress_data['pconnect']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo
								<input type="text" id="<?=$slug?>_zalo" name="<?=$slug?>_zalo" class="form-control" value="<?php echo esc_attr($pprogress_data['zalo']); ?>">
							</div>
							<!-- <div class="mb-3">
								Link media
								<input type="text" id="<?=$slug?>_media_link" name="<?=$slug?>_media_link" class="form-control" value="<?php echo esc_attr($pprogress_data['media_link']); ?>">
							</div> -->
							<div class="mb-3">
								Link dữ liệu
								<input type="text" id="<?=$slug?>_estimate" name="<?=$slug?>_estimate" class="form-control" value="<?php echo esc_attr($pprogress_data['estimate']); ?>">
							</div>
							<div class="mb-3">
								Link tiến độ
								<input type="text" id="<?=$slug?>_progress" name="<?=$slug?>_progress" class="form-control" value="<?php echo esc_attr($pprogress_data['progress']); ?>">
							</div>
							<div class="mb-3">
								Link 1
								<input type="text" id="<?=$slug?>_link1" name="<?=$slug?>_link1" class="form-control" value="<?php echo esc_attr($pprogress_data['link1']); ?>">
							</div>
							<div class="mb-3">
								Link 2
								<input type="text" id="<?=$slug?>_link2" name="<?=$slug?>_link2" class="form-control" value="<?php echo esc_attr($pprogress_data['link2']); ?>">
							</div>
							<div class="mb-3">
								Link 3
								<input type="text" id="<?=$slug?>_link3" name="<?=$slug?>_link3" class="form-control" value="<?php echo esc_attr($pprogress_data['link3']); ?>">
							</div>
							<div class="mb-3">
								Link 4
								<input type="text" id="<?=$slug?>_link4" name="<?=$slug?>_link4" class="form-control" value="<?php echo esc_attr($pprogress_data['link4']); ?>">
							</div>
							<div class="mb-3">
								Link 5
								<input type="text" id="<?=$slug?>_link5" name="<?=$slug?>_link5" class="form-control" value="<?php echo esc_attr($pprogress_data['link5']); ?>">
							</div>
							<div class="mb-3">
								Link 6
								<input type="text" id="<?=$slug?>_link6" name="<?=$slug?>_link6" class="form-control" value="<?php echo esc_attr($pprogress_data['link6']); ?>">
							</div>
							<div class="mb-3">
								Link 7
								<input type="text" id="<?=$slug?>_link7" name="<?=$slug?>_link7" class="form-control" value="<?php echo esc_attr($pprogress_data['link7']); ?>">
							</div>
							<div class="mb-3">
								Link 8
								<input type="text" id="<?=$slug?>_link8" name="<?=$slug?>_link8" class="form-control" value="<?php echo esc_attr($pprogress_data['link8']); ?>">
							</div>
							<div class="mb-3">
								Link 9
								<input type="text" id="<?=$slug?>_link9" name="<?=$slug?>_link9" class="form-control" value="<?php echo esc_attr($pprogress_data['link9']); ?>">
							</div>
							<div class="mb-3">
								Link 10
								<input type="text" id="<?=$slug?>_link10" name="<?=$slug?>_link10" class="form-control" value="<?php echo esc_attr($pprogress_data['link10']); ?>">
							</div>
						</div>
					</div>
				</div>
				<div class="mb-3">
					Slice ảnh
					<div class="upload_images_wrap border p-1">
						<div class="upload_images d-flex flex-wrap">
						<?php
						if($pprogress_data['images']) {
							foreach ($pprogress_data['images'] as $attachment_id) {
								?>
								<div class="upload_image border m-1 position-relative">
									<input type="hidden" class="upload_image_input" data-name="<?=$slug?>_images[]" name="<?=$slug?>_images[]" value="<?=absint($attachment_id)?>">
									<div class="upload_image_preview">
									<?php echo wp_get_attachment_image( $attachment_id, 'thumbnail' ); ?>
									</div>
									<a href="#" class="upload_image_remove text-red position-absolute top-0 end-0"><span class="dashicons dashicons-dismiss"></span></a>
								</div>
								<?php
							}
						}
						?>
						</div>
						<div class="upload_image border m-1 position-relative upload_image_template d-none">
							<input type="hidden" class="upload_image_input" data-name="<?=$slug?>_images[]" value="">
							<div class="upload_image_preview"></div>
							<a href="#" class="upload_image_remove text-red position-absolute top-0 end-0"><span class="dashicons dashicons-dismiss"></span></a>
						</div>
						<div class="mt-3 text-center"><button type="button" class="btn btn-sm btn-danger upload_images_button text-nowrap">Tải lên</button></div>
					</div>
				</div>
				<div class="mb-3">
					<div class="form-label mb-1">File dữ liệu</div>
					<div class="row row-cols-2 g-0 p-2 border rounded-2">
						<div class="col">
							<div id="attachment-uploaded">
								<input type="hidden" id="<?=$slug?>_file_id" name="<?=$slug?>_file_id" value="<?=esc_attr($pprogress_data['file_id'])?>">
								<div class="input-group input-group-sm">
									<div class="form-control text-truncate">
										<?php
										if($file_url) {
											echo esc_html(basename($file_url));
										}
										?>	
									</div>
									<button class="btn btn-sm btn-warning" id="<?=$slug?>_remove_file" type="button" <?php disabled( '', $file_url, true ); ?>>Xóa file</button>
								</div>
								
							</div>
							<div id="attachment-uploaded-error" class="d-none"></div>
							<div id="attachment-upload-bar" class="d-none">
								<div class="progress flex-grow-1 position-relative" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="height: 31px;">
									<div class="progress-bar"></div>
									<div class="percent position-absolute start-50 top-50 translate-middle text-danger"></div>
								</div>
								<button type="button" class="abort btn btn-sm btn-danger ms-2">Hủy</button>
							</div>
						</div>
						<label class="col d-block ps-5" for="<?=$slug?>_file">
							<div class="input-group input-group-sm">
								<div class="form-control text-nowrap text-truncate">Chọn file cần tải lên</div>
								<span class="btn btn-primary">Bấm tải lên</span>
							</div>
							<div style="width: 0;height: 0;overflow: hidden;">
								<input type="file" id="<?=$slug?>_file" name="<?=$slug?>_file" class="form-control">
							</div>
						</label>
					</div>
				</div>
			</div>
			<div id="edit-<?=$slug?>-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-<?=$slug?>-submit">Lưu lại</button>
			</div>
			
		</form>
		<?php
		$form = ob_get_clean();

		return $this->ok( [
					'form' => $form
				] );
	}

	public function attachment_delete(\WP_REST_Request $request) {
		$option = $request->has_param('option')?sanitize_key($request->get_param('option')):'';
		$ppcustomer = $request->has_param('ppcustomer')?absint($request->get_param('ppcustomer')):0;
		$pprogress = $request->has_param($this->post_type())?absint($request->get_param($this->post_type())):0;
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['images', 'file_id'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$ppcustomer_term = get_term_by( 'term_id', $ppcustomer, 'ppcustomer' );
		$pprogress_post = get_post($pprogress);

		if ($ppcustomer_term === false) {
			return $this->error( 'rest_ppcustomer_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$pprogress_post || $pprogress_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_' . $this->post_type() . '_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$attachment_id) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$data = $this->get_data($ppcustomer);
		$pprogress_data = $this->item_data_from_data($pprogress, $data);

		// Chỉ xóa tệp đang thuộc đúng phần tử này, tránh xóa nhầm tệp bất kỳ trong Media
		if (!$this->attachment_in_item($attachment_id, $pprogress_data, $option)) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không thuộc phần tử này hoặc đã bị xóa trước đó.', 404 );
		}

		$deleted = $this->maybe_delete_attachment($attachment_id);
		if($option=='file_id') {
			$pprogress_data[$option] = '';
		}elseif($option=='images') {
			$images = $pprogress_data[$option];
			$ikey = array_search($attachment_id, $images);
			if($ikey!==false) {
				unset($images[$ikey]);
			}
			$pprogress_data[$option] = array_values($images);
		}
		$data[$pprogress] = $pprogress_data;
		
		$this->set_data($ppcustomer, $data);

		return $this->ok( $deleted );
	}

	public function fetch_pprogress_data(\WP_REST_Request $request) {
		$slug = esc_attr($this->slug); // tiền tố id/class/tên trường HTML
		$id = ($request->has_param('id'))?absint($request->get_param('id')):0;

		if (!$id) {
			return $this->error( 'rest_' . $this->post_type() . '_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$pprogress = get_post($id);

		if (!$pprogress || $pprogress->post_type !== $this->post_type()) {
			return $this->error( 'rest_' . $this->post_type() . '_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$ppcustomers = get_terms([
			'taxonomy' => 'ppcustomer',
			'hide_empty' => false,
		]);

		$has_data = false;
		
		ob_start();
		echo '<table class="' . $slug . '-data table table-striped table-hover table-bordered">';
		foreach ($ppcustomers as $ppcustomer) {
			$pprogress_data = $this->get_pprogress_data($id, $ppcustomer->term_id);

			// 'zalo'=>'',
			// 'media_link'=>'',
			// 'estimate'=>'',
			// 'progress'=>'',
			// 'file_id'=>'',
			// 'link1'=>'',
			// 'link2'=>'',
			// 'link3'=>'',
			// 'link4'=>'',
			// 'link5'=>'',
			// 'link6'=>'',
			// 'link7'=>'',
			// 'link8'=>'',
			// 'link9'=>'',
			// 'link10'=>'',
			// 'images' => '',

			if(
				empty($pprogress_data['zalo']) && 
				empty($pprogress_data['estimate']) && 
				empty($pprogress_data['progress']) && 
				empty($pprogress_data['link1']) &&
				empty($pprogress_data['link2']) &&
				empty($pprogress_data['link3']) &&
				empty($pprogress_data['link4']) &&
				empty($pprogress_data['link5']) &&
				empty($pprogress_data['link6']) &&
				empty($pprogress_data['link7']) &&
				empty($pprogress_data['link8']) &&
				empty($pprogress_data['link9']) &&
				empty($pprogress_data['link10']) &&
				empty($pprogress_data['images']) &&
				!($pprogress_data['file_id']>0)
			) {
				continue;
			}

			$has_data = true;
			?>
			<tr class="table-dark">
				<td colspan="2"><h6 class="text-uppercase fw-bold p-0 m-0"><?=esc_html($ppcustomer->name)?></h6></td>
			</tr>
			<tr>
				<td width="150">Link nhóm zalo:</td>
				<td><a href="<?=esc_url($pprogress_data['zalo'])?>" target="_blank"><?=esc_url($pprogress_data['zalo'])?></a></td>
			</tr>
			<tr>
				<td>Link dữ liệu:</td>
				<td><a href="<?=esc_url($pprogress_data['estimate'])?>" target="_blank"><?=esc_url($pprogress_data['estimate'])?></a></td>
			</tr>
			<tr>
				<td>Link tiến độ:</td>
				<td><a href="<?=esc_url($pprogress_data['progress'])?>" target="_blank"><?=esc_url($pprogress_data['progress'])?></a></td>
			</tr>
			<tr>
				<td>Link 1:</td>
				<td><a href="<?=esc_url($pprogress_data['link1'])?>" target="_blank"><?=esc_url($pprogress_data['link1'])?></a></td>
			</tr>
			<tr>
				<td>Link 2:</td>
				<td><a href="<?=esc_url($pprogress_data['link2'])?>" target="_blank"><?=esc_url($pprogress_data['link2'])?></a></td>
			</tr>
			<tr>
				<td>Link 3:</td>
				<td><a href="<?=esc_url($pprogress_data['link3'])?>" target="_blank"><?=esc_url($pprogress_data['link3'])?></a></td>
			</tr>
			<tr>
				<td>Link 4:</td>
				<td><a href="<?=esc_url($pprogress_data['link4'])?>" target="_blank"><?=esc_url($pprogress_data['link4'])?></a></td>
			</tr>
			<tr>
				<td>Link 5:</td>
				<td><a href="<?=esc_url($pprogress_data['link5'])?>" target="_blank"><?=esc_url($pprogress_data['link5'])?></a></td>
			</tr>
			<tr>
				<td>Link 6:</td>
				<td><a href="<?=esc_url($pprogress_data['link6'])?>" target="_blank"><?=esc_url($pprogress_data['link6'])?></a></td>
			</tr>
			<tr>
				<td>Link 7:</td>
				<td><a href="<?=esc_url($pprogress_data['link7'])?>" target="_blank"><?=esc_url($pprogress_data['link7'])?></a></td>
			</tr>
			<tr>
				<td>Link 8:</td>
				<td><a href="<?=esc_url($pprogress_data['link8'])?>" target="_blank"><?=esc_url($pprogress_data['link8'])?></a></td>
			</tr>
			<tr>
				<td>Link 9:</td>
				<td><a href="<?=esc_url($pprogress_data['link9'])?>" target="_blank"><?=esc_url($pprogress_data['link9'])?></a></td>
			</tr>
			<tr>
				<td>Link 10:</td>
				<td><a href="<?=esc_url($pprogress_data['link10'])?>" target="_blank"><?=esc_url($pprogress_data['link10'])?></a></td>
			</tr>
			<?php
			if(!empty($pprogress_data['images'])) {
				foreach ($pprogress_data['images'] as $key => $attachment_id) {
					$attachment_url = wp_get_attachment_url($attachment_id);
					$basename = $attachment_url ? basename($attachment_url) : '-';
					?>
					<tr>
						<?php
						if($key==0) {
							?>
							<td rowspan="<?=count($pprogress_data['images'])?>" class="align-middle">Các ảnh:</td>
							<?php
						}
						?>
						
						<td>
							<div class="attachment-wrap attachment-wrap-<?=$attachment_id?>">
								<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
								<button type="button" data-ppcustomer="<?=$ppcustomer->term_id?>" data-option="images" data-<?=$slug?>="<?=$id?>" data-attachment="<?=$attachment_id?>" data-basename="<?=esc_attr($basename)?>" class="<?=$slug?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
							</div>
						</td>
					</tr>
					<?php
				}
			}
			?>
			<tr>
				<td>File dữ liệu:</td>
				<td>
					<?php
					if($pprogress_data['file_id']>0) {
						$attachment_url = wp_get_attachment_url($pprogress_data['file_id']);
						$basename = $attachment_url ? basename($attachment_url) : '-';
						?>
						<div class="attachment-wrap attachment-wrap-<?=esc_attr($pprogress_data['file_id'])?>">
							<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
							<button type="button" data-ppcustomer="<?=$ppcustomer->term_id?>" data-option="file_id" data-<?=$slug?>="<?=$id?>" data-attachment="<?=$pprogress_data['file_id']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$slug?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
						</div>
						<?php
					}
					?>
				</td>
			</tr>
			<tr><td colspan="2" class="border-0 bg-white" style="box-shadow: unset;"></td></tr>
			<?php
		}

		if(!$has_data) {
			echo '<tr><td class="text-secondary">Không có dữ liệu</td></tr>';
		}

		echo '</table>';

		$html = ob_get_clean();

		return $this->ok( [
					'html' => $html
				] );
	}

	public function get_default_data($pprogress) {
		return [
			'content' => fw_get_db_post_option($pprogress, 'required_content'),
			'content_voice' => fw_get_db_post_option($pprogress, 'required_content_voice'),
			'phone' => fw_get_db_post_option($pprogress, 'phone'),
			'pconnect' => fw_get_db_post_option($pprogress, 'pconnect'),
			'zalo' => fw_get_db_post_option($pprogress, 'zalo'),
			'location' => fw_get_db_post_option($pprogress, 'location'),
			'estimate' => fw_get_db_post_option($pprogress, 'estimate'),
			'media_link' => fw_get_db_post_option($pprogress, 'media_link'),
			'pcpath' => fw_get_db_post_option($pprogress, 'pcpath'),
		];
	}

	public function get_data($ppcustomer) {
		$data = get_term_meta($ppcustomer, $this->slug, true);
		if(!is_array($data)) $data = [];
		return $data;
	}

	public function set_data($ppcustomer, $data) {
		return update_term_meta( $ppcustomer, $this->slug, $data );
	}

	public function get_pprogress_data($pprogress, $ppcustomer) {
		$data = $this->get_data($ppcustomer);
		return $this->item_data_from_data($pprogress, $data);
	}

	public function edit_modal() {
		$this->modal( 'edit-' . $this->slug, [ 'static' => true ] );
		$this->modal( $this->slug . '-data', [ 'body' => 'Đang tải...' ] );
	}

}
