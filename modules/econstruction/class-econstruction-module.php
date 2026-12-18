<?php
/**
 * Module "econstruction" (chuyển từ shortcode Unyson [econstruction]). Khai báo trong modules/econstruction/module.php.
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Econstruction_Module extends \HomeViet\Modules\View_Module
{
	public $default = [
		'required_content' => '',
		'required_label'=>'',
		'required'=>'',
		'received_label'=>'',
		'received'=>'',
		'completed_label'=>'',
		'completed'=>'',
		'sent_label'=>'',
		'sent'=>'',
		'value'=>'',
		'unit'=>'',
		'zalo'=>'',
		'url'=>'',
		'url2'=>'',
		'url3'=>'',
		'file_id'=>'',
	];


	public function rest_api_init() {
		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_econstruction_data' ], [ 'id' => $this->arg_id() ] );

		$this->route( 'edit-form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [
			'client' => $this->arg_id(),
			'econstruction' => $this->arg_id(),
		] );

		$this->route( 'get-info', WP_REST_Server::READABLE, [ $this, 'get_info' ], [
			'client' => $this->arg_id(),
			'econstruction' => $this->arg_id(),
		] );

		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_econstruction' ] );

		$this->route( 'chunk-upload', WP_REST_Server::CREATABLE, [ $this, 'chunk_upload' ] );

		$this->route( 'check-uploaded-chunks', WP_REST_Server::READABLE, [ $this, 'check_uploaded_chunks' ] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'econstruction_toggle' ], [
			'client' => $this->arg_id(),
			'econstruction' => $this->arg_id(),
		] );

		$this->route( 'toggle-hide', WP_REST_Server::CREATABLE, [ $this, 'econstruction_toggle_hide' ], [
			'client' => $this->arg_id(),
			'econstruction' => $this->arg_id(),
		] );

		$this->route( 'attachment-delete', WP_REST_Server::DELETABLE, [ $this, 'attachment_delete' ], [ 'attachment' => $this->arg_id() ] );

		$this->route( 'sort', WP_REST_Server::CREATABLE, [ $this, 'sort' ], [ 'ids' => $this->arg_ids() ] );

		$this->route( 'arrange-item', 'POST', [ $this, 'arrange_item' ], [
			'id' => $this->arg_id(),
			'ids' => $this->arg_ids(),
			'direction' => $this->arg_direction(),
		] );
	}

	public function attachment_delete(\WP_REST_Request $request) {
		$option = $request->has_param('option')?sanitize_key($request->get_param('option')):'';
		$client = $request->has_param('client')?absint($request->get_param('client')):0;
		$econstruction = $request->has_param('econstruction')?absint($request->get_param('econstruction')):0;
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['file_id'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$econstruction_post = get_post($econstruction);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$econstruction_post || $econstruction_post->post_type !== 'econstruction') {
			return $this->error( 'rest_econstruction_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$attachment_id) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$data = $this->get_data($client);
		$econstruction_data = $this->item_data_from_data($econstruction, $data);

		// Chỉ xóa tệp đang thuộc đúng phần tử này, tránh xóa nhầm tệp bất kỳ trong Media
		if (!$this->attachment_in_item($attachment_id, $econstruction_data, $option)) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không thuộc phần tử này hoặc đã bị xóa trước đó.', 404 );
		}

		$deleted = wp_delete_attachment( $attachment_id, true );
		$econstruction_data[$option] = '';
		$data[$econstruction] = $econstruction_data;
		$this->set_data($client, $data);

		return $this->ok( $deleted );
	}

	public function econstruction_toggle_hide( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'econstruction_hide' );
	}

	public function econstruction_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'econstruction_removed' );
	}

	public function chunk_upload( \WP_REST_Request $request ) {
		$option_id = preg_replace('/[^a-zA-Z0-9_]/', '', $request->get_param('option_id'));

		$response_data = [
			'completed' => false,
			$option_id => 0,
			'url' => '',
			'filename' => '',
			'msg' => ''
		];

		$client = $request->has_param('client')?absint($request->get_param('client')):0;
		$econstruction = $request->has_param('econstruction')?absint($request->get_param('econstruction')):0;

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$econstruction_post = get_post($econstruction);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$econstruction_post || $econstruction_post->post_type !== 'econstruction') {
			return $this->error( 'rest_econstruction_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$uploadId = preg_replace('/[^a-zA-Z0-9_]/', '', $request->get_param('uploadId'));
		$chunkIndex = intval($request->get_param('chunkIndex'));
		$totalChunks = intval($request->get_param('totalChunks'));
		$fileName = sanitize_file_name($request->get_param('fileName'));
		// BẢO MẬT: kiểm tra đuôi file TRƯỚC khi ghép. File ghép nằm trong uploads/combine/ (public),
		// nếu nhận cả .php thì có thể bị thực thi. wp_check_filetype dùng danh sách MIME WordPress cho phép.
		$hv_filetype = wp_check_filetype( $fileName );
		if ( empty( $hv_filetype['ext'] ) ) {
			return $this->error( 'rest_invalid_file_type', 'Định dạng tệp không được phép tải lên.', 415 );
		}

		$target = CHUNK_TEMP_DIR.$uploadId.'.part'.$chunkIndex;
		@move_uploaded_file($request->get_file_params()['file']['tmp_name'], $target);

		// Ghép nếu là chunk cuối
		if ($chunkIndex + 1 == $totalChunks) {
			$final_path = COMBINE_DIR.$fileName;
			$out = fopen($final_path, 'wb');
			for ($i = 0; $i < $totalChunks; $i++) {
				$chunk_path = CHUNK_TEMP_DIR.$uploadId.'.part'.$i;
				fwrite($out, file_get_contents($chunk_path));
				unlink($chunk_path);
			}
			fclose($out);

			// ĐĂNG KÝ FILE VÀO MEDIA LIBRARY
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';

			$filetype = wp_check_filetype($fileName, null);

			$file = [
				'name'     => $fileName, // ex: wp-header-logo.png
				'type'     => $filetype['type'],
				'tmp_name' => $final_path,
				'error'    => 0,
				'size'     => filesize( $final_path ),
			];

			// Move the temporary file into the uploads directory.
			$attach_id = media_handle_sideload( $file, 0 );
			if ( is_wp_error( $attach_id ) && isset( $final_path ) && file_exists( $final_path ) ) {
				@unlink( $final_path ); // không để file rác/nguy hiểm nằm lại trong combine/
			}

			if(!($attach_id instanceof \WP_Error)) {
				$data = $this->get_data($client);
				$econstruction_data = $this->item_data_from_data($econstruction, $data);

				if($econstruction_data[$option_id]) wp_delete_attachment($econstruction_data[$option_id], true);

				$econstruction_data[$option_id] = $attach_id;

				$data[$econstruction] = $econstruction_data;

				$this->set_data($client, $data);

				// Trả về ID hoặc URL nếu bạn cần xử lý tiếp
				$file_url = wp_get_attachment_url($attach_id);
				$response_data['completed'] = true;
				$response_data[$option_id] = $attach_id;
				$response_data['url'] = $file_url;
				$response_data['filename'] = $fileName;
			} else {
				$response_data['msg'] = $attach_id->get_error_message();
			}
		}

		return $this->ok( $response_data );
	}

	public function update_econstruction( \WP_REST_Request $request ) {
		
		$client = $request->has_param('client')?absint($request->get_param('client')):0;
		$econstruction = $request->has_param('econstruction')?absint($request->get_param('econstruction')):0;

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$econstruction_post = get_post($econstruction);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$econstruction_post || $econstruction_post->post_type !== 'econstruction') {
			return $this->error( 'rest_econstruction_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$required_content = $request->has_param('required_content')?wp_kses_post($request->get_param('required_content')):'';
		$econstruction_value = $request->has_param('econstruction_value')?sanitize_text_field($request->get_param('econstruction_value')):'';
		$econstruction_unit = $request->has_param('econstruction_unit')?sanitize_text_field($request->get_param('econstruction_unit')):'';
		$econstruction_zalo = $request->has_param('econstruction_zalo')?sanitize_text_field($request->get_param('econstruction_zalo')):'';
		$econstruction_url = $request->has_param('econstruction_url')?sanitize_url($request->get_param('econstruction_url')):'';
		$econstruction_url2 = $request->has_param('econstruction_url2')?sanitize_url($request->get_param('econstruction_url2')):'';
		$econstruction_url3 = $request->has_param('econstruction_url3')?sanitize_url($request->get_param('econstruction_url3')):'';
		$econstruction_file_id = $request->has_param('econstruction_file_id')?absint($request->get_param('econstruction_file_id')):0;

		$econstruction_required_label = $request->has_param('econstruction_required_label')?sanitize_text_field($request->get_param('econstruction_required_label')):'';
		$econstruction_required = $request->has_param('econstruction_required')?sanitize_text_field($request->get_param('econstruction_required')):'';
		$econstruction_received_label = $request->has_param('econstruction_received_label')?sanitize_text_field($request->get_param('econstruction_received_label')):'';
		$econstruction_received = $request->has_param('econstruction_received')?sanitize_text_field($request->get_param('econstruction_received')):'';
		$econstruction_completed_label = $request->has_param('econstruction_completed_label')?sanitize_text_field($request->get_param('econstruction_completed_label')):'';
		$econstruction_completed = $request->has_param('econstruction_completed')?sanitize_text_field($request->get_param('econstruction_completed')):'';
		$econstruction_sent_label = $request->has_param('econstruction_sent_label')?sanitize_text_field($request->get_param('econstruction_sent_label')):'';
		$econstruction_sent = $request->has_param('econstruction_sent')?sanitize_text_field($request->get_param('econstruction_sent')):'';
		
		$data = $this->get_data($client);
		$econstruction_data = $this->item_data_from_data($econstruction, $data);

		$new_econstruction_data = [
			'required_content' => $required_content,
			'required_label' => $econstruction_required_label,
			'required' => $econstruction_required,
			'received_label' => $econstruction_received_label,
			'received' => $econstruction_received,
			'completed_label' => $econstruction_completed_label,
			'completed' => $econstruction_completed,
			'sent_label' => $econstruction_sent_label,
			'sent' => $econstruction_sent,
			'value' => $econstruction_value,
			'unit' => $econstruction_unit,
			'zalo' => $econstruction_zalo,
			'url' => $econstruction_url,
			'url2' => $econstruction_url2,
			'url3' => $econstruction_url3,
			'file_id' => ($econstruction_file_id!=0)?$econstruction_file_id:'',
		];

		if($new_econstruction_data['file_id']=='' || $new_econstruction_data['file_id']==0) {
			if($econstruction_data['file_id']) wp_delete_attachment($econstruction_data['file_id'], true);
		}

		$data[$econstruction] = $new_econstruction_data;

		$this->set_data($client, $data);

		// 4. Trả về kết quả thành công chuẩn RESTful JSON
		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}

	public function get_info(\WP_REST_Request $request) {
		$client = $request->get_param('client');
		$econstruction = $request->get_param('econstruction');

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$econstruction_post = get_post($econstruction);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$econstruction_post || $econstruction_post->post_type !== 'econstruction') {
			return $this->error( 'rest_econstruction_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response_data = [
			'required_content' => '',
			'info' => '',
			'zalo' => '',
			'required' => '',
			'received' => '',
			'completed' => '',
			'sent' => '',
			'file' => '',
		];

		$default_data = $this->get_default_data($econstruction);

		$econstruction_data = $this->get_econstruction_data($econstruction, $client);

		$response_data['zalo'] = ($econstruction_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($econstruction_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response_data['zalo'] .= ($default_data['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default_data['zalo']).'" target="_blank">Zalo</a>':'';

		if($econstruction_data['file_id']) {
			$attachment_url = wp_get_attachment_url($econstruction_data['file_id']);
			if($attachment_url) {
				$response_data['file'] .= '<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="'.esc_url(wp_get_attachment_url($econstruction_data['file_id'])).'" target="_blank">DỰ TOÁN</a>';
			}
		} else if($default_data['file']) {
			$attachment_url = wp_get_attachment_url($default_data['file']['attachment_id']);
			if($attachment_url) {
				$response_data['file'] .= '<a class="btn-shadow btn btn-sm btn-primary fw-bold me-1" href="'.esc_url($attachment_url).'" target="_blank">DỰ TOÁN</a>';
			}
		}
		
		$response_data['required'] = (isset($econstruction_data['required']) && $econstruction_data['required']!='')?'<div class="bg-danger" title="'.esc_attr($econstruction_data['required_label']).'">'.esc_html(date('d/m', strtotime($econstruction_data['required']))).'</div>':'';
		$response_data['received'] = (isset($econstruction_data['received']) && $econstruction_data['received']!='')?'<div class="bg-danger" title="'.esc_attr($econstruction_data['received_label']).'">'.esc_html(date('d/m', strtotime($econstruction_data['received']))).'</div>':'';
		$response_data['completed'] = (isset($econstruction_data['completed']) && $econstruction_data['completed']!='')?'<div class="bg-danger" title="'.esc_attr($econstruction_data['completed_label']).'">'.esc_html(date('d/m', strtotime($econstruction_data['completed']))).'</div>':'';
		$response_data['sent'] = (isset($econstruction_data['sent']) && $econstruction_data['sent']!='')?'<div class="bg-danger" title="'.esc_attr($econstruction_data['sent_label']).'">'.esc_html(date('d/m', strtotime($econstruction_data['sent']))).'</div>':'';

		ob_start();
		
		if($econstruction_data['required_content']!='') {
			$required_content = '<div class="copy-text">'.wp_format_content($econstruction_data['required_content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($required_content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response_data['required_content'] = ob_get_clean();

		ob_start();
		?>
		<div class="econstruction-title pt-3 mb-1 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $econstruction )); ?>
		</div>
		<?php
		if($default_data['value']!='') {
			$phone_number_2 = sanitize_phone_number($default_data['value']);
			?>
			<div class="econstruction-value mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-yellow fw-bold"><?php echo esc_html($default_data['value']); ?></span>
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

		if($econstruction_data['value']!='') {
			$phone_number_2 = sanitize_phone_number($econstruction_data['value']);
			?>
			<div class="econstruction-value mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($econstruction_data['value']); ?></span>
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

		if($default_data['unit']) {
		?>
		<div class="econstruction-unit mb-1">
			<div class="text-yellow fw-bold"><?php echo esc_html($default_data['unit']); ?></div>
		</div>
		<?php
		}

		if($econstruction_data['unit']) {
		?>
		<div class="econstruction-unit mb-1">
			<div class="text-red fw-bold"><?php echo esc_html($econstruction_data['unit']); ?></div>
		</div>
		<?php
		}
		?>

		<div class="d-flex flex-wrap justify-content-center econstruction-url mb-3">
			<?php
			if($econstruction_data['url']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($econstruction_data['url'])?>" target="_blank">Dự toán 1</a>
				<?php
			}
			if($econstruction_data['url2']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($econstruction_data['url2'])?>" target="_blank">Dự toán 2</a>
				<?php
			}
			if($econstruction_data['url3']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($econstruction_data['url3'])?>" target="_blank">Dự toán 3</a>
				<?php
			}
			?>
		</div>
		<?php
		$response_data['info'] = ob_get_clean();

		return $this->ok( $response_data );
	}

	public function get_edit_form(\WP_REST_Request $request) {
		$client = $request->get_param('client');
		$econstruction = $request->get_param('econstruction');

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$econstruction_post = get_post($econstruction);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$econstruction_post || $econstruction_post->post_type !== 'econstruction') {
			return $this->error( 'rest_econstruction_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$econstruction_data = $this->get_econstruction_data($econstruction, $client);

		$file_url = (isset($econstruction_data['file_id']) && $econstruction_data['file_id']!='')?wp_get_attachment_url($econstruction_data['file_id']):'';

		ob_start();
		?>
		<form id="frm-edit-econstruction" method="POST" action="" enctype="multipart/form-data">
			<input type="hidden" id="client" name="client" value="<?=$client?>">
			<input type="hidden" id="econstruction" name="econstruction" value="<?=$econstruction?>">
			<div class="row">
				<div class="col-lg-7">
					<div class="mb-3">
						Nội dung áp dụng
						<?php
						$settings = [
							'media_buttons' => false,
							'teeny'         => false,
							'quicktags'     => false,
							'editor_height' => '730',
							'tinymce'       => [
								'toolbar1' => 'bold,italic,underline,alignleft,aligncenter,alignright,alignjustify,link,unlink,bullist,numlist,undo,redo,fullscreen',
								'toolbar2' => 'fontsizeselect,forecolor,pastetext,removeformat,charmap',
								'content_style' => 'body { font-family: Arial, Helvetica, sans-serif; font-size: 16px; }',
								'fontsize_formats' => "8px 10px 12px 14px 16px 18px 20px 22px 24px 26px 28px 30px 32px 34px 36px 38px 40px 48px"
							]
						];
						wp_editor( $econstruction_data['required_content'], 'required_content', $settings);
						?>
						<input type="hidden" id="required_content_settings" value="<?=esc_attr(json_encode($settings))?>">
					</div>
				</div>
				<div class="col-lg-5">
					<div class="mb-3">
						<input class="form-control mb-2" type="text" value="<?php echo (isset($econstruction_data['required_label'])&&$econstruction_data['required_label']!='')?esc_html($econstruction_data['required_label']):''; ?>" name="econstruction_required_label" id="econstruction_required_label" placeholder="Ghi chú ngày 1">
						<input class="form-control" type="date" value="<?php echo (isset($econstruction_data['required'])&&$econstruction_data['required']!='')?esc_html(date('Y-m-d', strtotime($econstruction_data['required']))):''; ?>" name="econstruction_required" id="econstruction_required">
					</div>
					<div class="mb-3">
						<input class="form-control mb-2" type="text" value="<?php echo (isset($econstruction_data['received_label'])&&$econstruction_data['received_label']!='')?esc_html($econstruction_data['received_label']):''; ?>" name="econstruction_received_label" id="econstruction_received_label" placeholder="Ghi chú ngày 2">
						<input class="form-control" type="date" value="<?php echo (isset($econstruction_data['received'])&&$econstruction_data['received']!='')?esc_html(date('Y-m-d', strtotime($econstruction_data['received']))):''; ?>" name="econstruction_received" id="econstruction_received">
					</div>
					<div class="mb-3">
						<input class="form-control mb-2" type="text" value="<?php echo (isset($econstruction_data['completed_label'])&&$econstruction_data['completed_label']!='')?esc_html($econstruction_data['completed_label']):''; ?>" name="econstruction_completed_label" id="econstruction_completed_label" placeholder="Ghi chú ngày 3">
						<input class="form-control" type="date" value="<?php echo (isset($econstruction_data['completed'])&&$econstruction_data['completed']!='')?esc_html(date('Y-m-d', strtotime($econstruction_data['completed']))):''; ?>" name="econstruction_completed" id="econstruction_completed">
					</div>
					<div class="mb-3">
						<input class="form-control mb-2" type="text" value="<?php echo (isset($econstruction_data['sent_label'])&&$econstruction_data['sent_label']!='')?esc_html($econstruction_data['sent_label']):''; ?>" name="econstruction_sent_label" id="econstruction_sent_label" placeholder="Ghi chú ngày 4">
						<input class="form-control" type="date" value="<?php echo (isset($econstruction_data['sent'])&&$econstruction_data['sent']!='')?esc_html(date('Y-m-d', strtotime($econstruction_data['sent']))):''; ?>" name="econstruction_sent" id="econstruction_sent">
					</div>
					<div class="mb-3">
						Tên - Số điện thoại
						<input type="text" id="econstruction_value" name="econstruction_value" class="form-control" value="<?php echo esc_attr($econstruction_data['value']); ?>">
					</div>
					<div class="mb-3">
						Người kết nối
						<input type="text" id="econstruction_unit" name="econstruction_unit" class="form-control" value="<?php echo esc_attr($econstruction_data['unit']); ?>">
					</div>

					<div class="mb-3">
						Link nhóm zalo
						<input type="text" id="econstruction_zalo" name="econstruction_zalo" class="form-control" value="<?php echo esc_attr($econstruction_data['zalo']); ?>">
					</div>
					<div class="mb-3">
						Dự toán phiên bản 1
						<input type="text" id="econstruction_url" name="econstruction_url" placeholder="" class="form-control" value="<?php echo ($econstruction_data['url'])?esc_url($econstruction_data['url']):''; ?>">
					</div>
					<div class="mb-3">
						Dự toán phiên bản 2
						<input type="text" id="econstruction_url" name="econstruction_url2" placeholder="" class="form-control" value="<?php echo ($econstruction_data['url'])?esc_url($econstruction_data['url2']):''; ?>">
					</div>
					<div class="mb-3">
						Dự toán phiên bản 3
						<input type="text" id="econstruction_url" name="econstruction_url3" placeholder="" class="form-control" value="<?php echo ($econstruction_data['url'])?esc_url($econstruction_data['url3']):''; ?>">
					</div>
				</div>
				<div class="col-lg-12">
					<div class="mb-3">
						<div class="form-label mb-1">File dữ liệu</div>
						<div class="row row-cols-2 g-0 p-2 border rounded-2">
							<div class="col">
								<div id="attachment-uploaded">
									<input type="hidden" id="econstruction_file_id" name="econstruction_file_id" value="<?=esc_attr($econstruction_data['file_id'])?>">
									<div class="input-group input-group-sm">
										<div class="form-control text-truncate">
											<?php
											if($file_url) {
												echo esc_html(basename($file_url));
											}
											?>	
										</div>
										<button class="btn btn-sm btn-warning" id="econstruction_remove_file" type="button" <?php disabled( '', $file_url, true ); ?>>Xóa file</button>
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
							<label class="col d-block ps-5" for="econstruction_file">
								<div class="input-group input-group-sm">
									<div class="form-control text-nowrap text-truncate">Chọn file cần tải lên</div>
									<span class="btn btn-primary">Bấm tải lên</span>
								</div>
								<div style="width: 0;height: 0;overflow: hidden;">
									<input type="file" id="econstruction_file" class="form-control">
								</div>
							</label>
						</div>
					</div>
				</div>
			</div>
			<div id="edit-econstruction-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-econstruction-submit">Lưu lại</button>
			</div>
		</form>
		<?php

		$form = ob_get_clean();

		// 4. Trả về kết quả thành công chuẩn RESTful JSON
		return $this->ok( [
					'form' => $form
				] );
	}

	public function fetch_econstruction_data(\WP_REST_Request $request) {
		$id = ($request->has_param('id'))?absint($request->get_param('id')):0;

		if (!$id) {
			return $this->error( 'rest_econstruction_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$econstruction = get_post($id);

		if (!$econstruction || $econstruction->post_type !== 'econstruction') {
			return $this->error( 'rest_econstruction_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$clients = get_terms([
			'taxonomy' => 'passwords',
			'hide_empty' => false,
		]);
		
		$has_data = false;

		ob_start();
		echo '<table class="econstruction-data table table-striped table-hover table-bordered">';
		foreach ($clients as $client) {
			$econstruction_data = $this->get_econstruction_data($id, $client->term_id);
			if(
				empty($econstruction_data['zalo']) && 
				empty($econstruction_data['url']) && 
				empty($econstruction_data['url2']) &&
				empty($econstruction_data['url3']) &&
				!($econstruction_data['file_id']>0)
			) {
				continue;
			}

			if(!$has_data) $has_data = true;
			?>
			<tr class="table-dark">
				<td colspan="2"><h6 class="text-uppercase fw-bold p-0 m-0"><?=esc_html($client->name)?></h6></td>
			</tr>
			<tr>
				<td width="150">Link nhóm zalo:</td>
				<td><a href="<?=esc_url($econstruction_data['zalo'])?>"><?=esc_url($econstruction_data['zalo'])?></a></td>
			</tr>
			<tr>
				<td>Link dự toán 1:</td>
				<td><a href="<?=esc_url($econstruction_data['url'])?>"><?=esc_url($econstruction_data['url'])?></a></td>
			</tr>
			<tr>
				<td>Link dự toán 2:</td>
				<td><a href="<?=esc_url($econstruction_data['url2'])?>"><?=esc_url($econstruction_data['url2'])?></a></td>
			</tr>
			<tr>
				<td>Link dự toán 3:</td>
				<td><a href="<?=esc_url($econstruction_data['url3'])?>"><?=esc_url($econstruction_data['url3'])?></a></td>
			</tr>
			<tr>
				<td>File dữ liệu:</td>
				<td>
				<?php
				if($econstruction_data['file_id']>0) {
					$attachment_url = wp_get_attachment_url($econstruction_data['file_id']);
					$basename = ($attachment_url)?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$econstruction_data['file_id']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file_id" data-econstruction="<?=$id?>" data-attachment="<?=$econstruction_data['file_id']?>" data-basename="<?=esc_attr($basename)?>" class="econstruction-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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

		// 4. Trả về kết quả thành công chuẩn RESTful JSON
		return $this->ok( [
					'html' => $html
				] );
	}

	public function get_default_data($econstruction) {
		return [
			'content' => fw_get_db_post_option($econstruction,'econstruction_content'),
			'content_voice' => fw_get_db_post_option($econstruction,'econstruction_content_voice'),
			'value' => fw_get_db_post_option($econstruction,'econstruction_value'),
			'unit' => fw_get_db_post_option($econstruction,'econstruction_unit'),
			'zalo' => fw_get_db_post_option($econstruction,'econstruction_zalo'),
			'url' => fw_get_db_post_option($econstruction,'econstruction_url'),
			'pcpath' => fw_get_db_post_option($econstruction,'econstruction_pcpath'),
			'file' => fw_get_db_post_option($econstruction,'econstruction_file'),
			'profile' => fw_get_db_post_option($econstruction,'econstruction_profile'),
			'sample' => fw_get_db_post_option($econstruction,'econstruction_sample'),
			'contract' => fw_get_db_post_option($econstruction,'econstruction_contract'),
		];
	}

	public function get_data($client) {
		$data = get_term_meta($client, 'econstruction', true);
		if(!is_array($data)) $data = [];
		return $data;
	}

	public function set_data($client, $data) {
		return update_term_meta( $client, 'econstruction', $data );
	}

	public function get_econstruction_data($econstruction, $client) {
		$data = $this->get_data($client);
		return $this->item_data_from_data($econstruction, $data);
	}

	public function edit_modal() {
		$this->modal( 'edit-econstruction', [ 'static' => true ] );
		$this->modal( 'econstruction-data', [ 'body' => 'Đang tải...' ] );
	}

}
