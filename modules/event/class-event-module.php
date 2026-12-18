<?php
/**
 * Module "event" (chuyển từ shortcode Unyson [event]). Khai báo trong modules/event/module.php.
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Event_Module extends \HomeViet\Modules\View_Module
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
		'note'=>'',
		'zalo'=>'',
		'url1'=>'',
		'url2'=>'',
		'url3'=>'',
		'url4'=>'',
		'url5'=>'',
		'file_id'=>'',
	];


	public function rest_api_init() {
		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_event_data' ], [ 'id' => $this->arg_id() ] );

		$this->route( 'attachment-delete', WP_REST_Server::DELETABLE, [ $this, 'attachment_delete' ], [ 'attachment' => $this->arg_id() ] );

		$this->route( 'edit-form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [
			'customer' => $this->arg_id(),
			'event' => $this->arg_id(),
		] );

		$this->route( 'get-info', WP_REST_Server::READABLE, [ $this, 'get_info' ], [
			'customer' => $this->arg_id(),
			'event' => $this->arg_id(),
		] );

		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_event' ] );

		$this->route( 'check_uploaded_chunks', WP_REST_Server::CREATABLE, [ $this, 'check_uploaded_chunks' ] );

		$this->route( 'chunk_upload', WP_REST_Server::CREATABLE, [ $this, 'chunk_upload' ] );

		$this->route( 'toggle-show', WP_REST_Server::CREATABLE, [ $this, 'event_toggle_show' ], [
			'customer' => $this->arg_id(),
			'event' => $this->arg_id(),
		] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'event_toggle' ], [
			'customer' => $this->arg_id(),
			'event' => $this->arg_id(),
		] );

		$this->route( 'sort', WP_REST_Server::CREATABLE, [ $this, 'sort' ], [ 'ids' => $this->arg_ids() ] );

		$this->route( 'arrange-item', 'POST', [ $this, 'arrange_item' ], [
			'id' => $this->arg_id(),
			'ids' => $this->arg_ids(),
			'direction' => $this->arg_direction(),
		] );
	}

	public function event_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'event_removed', [ 'param' => 'customer', 'taxonomy' => 'customer', 'error' => 'rest_customer_not_found' ] );
	}

	public function event_toggle_show( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'event_show', [ 'param' => 'customer', 'taxonomy' => 'customer', 'error' => 'rest_customer_not_found' ] );
	}

	public function chunk_upload(\WP_REST_Request $request) {
		$response = [
			'completed' => false,
			'file_id' => '',
			'url' => '',
			'filename' => '',
			'msg' => ''
		];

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
			//debug_log($attach_id);

			if(!($attach_id instanceof \WP_Error)) {
				$data = $this->get_data($customer);
				$event_data = $this->item_data_from_data($event, $data);

				if($event_data['file_id']) wp_delete_attachment($event_data['file_id'], true);

				$event_data['file_id'] = $attach_id;

				$data[$event] = $event_data;

				$this->set_data($customer, $data);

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

	public function update_event(\WP_REST_Request $request) {
		$customer = $request->has_param('customer')?absint($request->get_param('customer')):0;
		$event = $request->has_param('event')?absint($request->get_param('event')):0;

		$customer_term = get_term_by( 'term_id', $customer, 'customer' );
		$event_post = get_post($event);
		
		if ($customer_term === false) {
			return $this->error( 'rest_customer_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$event_post || $event_post->post_type !== 'event') {
			return $this->error( 'rest_event_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$event_content = $request->has_param('event_content')?wp_kses_post($request->get_param('event_content')):'';
		$event_note = $request->has_param('event_note')?sanitize_text_field($request->get_param('event_note')):'';
		$event_zalo = $request->has_param('event_zalo')?sanitize_text_field($request->get_param('event_zalo')):'';
		$event_url1 = $request->has_param('event_url1')?sanitize_url($request->get_param('event_url1')):'';
		$event_url2 = $request->has_param('event_url2')?sanitize_url($request->get_param('event_url2')):'';
		$event_url3 = $request->has_param('event_url3')?sanitize_url($request->get_param('event_url3')):'';
		$event_url4 = $request->has_param('event_url4')?sanitize_url($request->get_param('event_url4')):'';
		$event_url5 = $request->has_param('event_url5')?sanitize_url($request->get_param('event_url5')):'';
		
		$event_file_id = $request->has_param('event_file_id')?absint($request->get_param('event_file_id')):'';
		
		$event_proc1_label = $request->has_param('event_proc1_label')?sanitize_text_field($request->get_param('event_proc1_label')):'';
		$event_proc1 = $request->has_param('event_proc1')?sanitize_text_field($request->get_param('event_proc1')):'';
		$event_proc2_label = $request->has_param('event_proc2_label')?sanitize_text_field($request->get_param('event_proc2_label')):'';
		$event_proc2 = $request->has_param('event_proc2')?sanitize_text_field($request->get_param('event_proc2')):'';
		$event_proc3_label = $request->has_param('event_proc3_label')?sanitize_text_field($request->get_param('event_proc3_label')):'';
		$event_proc3 = $request->has_param('event_proc3')?sanitize_text_field($request->get_param('event_proc3')):'';
		$event_proc4_label = $request->has_param('event_proc4_label')?sanitize_text_field($request->get_param('event_proc4_label')):'';
		$event_proc4 = $request->has_param('event_proc4')?sanitize_text_field($request->get_param('event_proc4')):'';
		

		$data = $this->get_data($customer);
		$event_data = $this->item_data_from_data($event, $data);

		$new_event_data = [
			'content' => $event_content,
			'proc1_label' => $event_proc1_label,
			'proc1' => $event_proc1,
			'proc2_label' => $event_proc2_label,
			'proc2' => $event_proc2,
			'proc3_label' => $event_proc3_label,
			'proc3' => $event_proc3,
			'proc4_label' => $event_proc4_label,
			'proc4' => $event_proc4,
			'note' => $event_note,
			'zalo' => $event_zalo,
			'url1' => $event_url1,
			'url2' => $event_url2,
			'url3' => $event_url3,
			'url4' => $event_url4,
			'url5' => $event_url5,
			'file_id' => ($event_file_id!=0)?$event_file_id:'',
		];

		if($new_event_data['file_id']=='' || $new_event_data['file_id']==0) {
			if(isset($event_data['file_id']) && $event_data['file_id']) wp_delete_attachment($event_data['file_id'], true);
		}

		$data[$event] = $new_event_data;

		$this->set_data($customer, $data);

		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}

	public function get_info(\WP_REST_Request $request) {
		$customer = $request->has_param('customer')?absint($request->get_param('customer')):0;
		$event = $request->has_param('event')?absint($request->get_param('event')):0;

		$customer_term = get_term_by( 'term_id', $customer, 'customer' );
		$event_post = get_post($event);
		
		if ($customer_term === false) {
			return $this->error( 'rest_customer_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$event_post || $event_post->post_type !== 'event') {
			return $this->error( 'rest_event_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response = [
			'content' => '',
			'info' => '',
			'zalo' => '',
			'proc1' => '',
			'proc2' => '',
			'proc3' => '',
			'proc4' => '',
			'file_id' => '',
		];
		
		
		$default_data = $this->get_default_data($event);

		$event_data = $this->get_event_data($event, $customer);

		$response['zalo'] = ($event_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($event_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response['zalo'] .= ($default_data['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default_data['zalo']).'" target="_blank">Zalo</a>':'';

		$response['file'] = ($event_data['file_id'])?'<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="'.esc_url(wp_get_attachment_url($event_data['file_id'])).'" target="_blank">TẢI FILE</a>':'';
		
		$response['proc1'] = (isset($event_data['proc1']) && $event_data['proc1']!='')?'<div class="bg-danger" title="'.esc_attr($event_data['proc1_label']).'">'.esc_html(date('d/m', strtotime($event_data['proc1']))).'</div>':'';
		$response['proc2'] = (isset($event_data['proc2']) && $event_data['proc2']!='')?'<div class="bg-danger" title="'.esc_attr($event_data['proc2_label']).'">'.esc_html(date('d/m', strtotime($event_data['proc2']))).'</div>':'';
		$response['proc3'] = (isset($event_data['proc3']) && $event_data['proc3']!='')?'<div class="bg-danger" title="'.esc_attr($event_data['proc3_label']).'">'.esc_html(date('d/m', strtotime($event_data['proc3']))).'</div>':'';
		$response['proc4'] = (isset($event_data['proc4']) && $event_data['proc4']!='')?'<div class="bg-danger" title="'.esc_attr($event_data['proc4_label']).'">'.esc_html(date('d/m', strtotime($event_data['proc4']))).'</div>':'';

		ob_start();
		
		if($event_data['content']!='') {
			$content = '<div class="copy-text">'.wp_format_content($event_data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response['content'] = ob_get_clean();

		ob_start();
		?>
		<div class="event-title pt-3 mb-1 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $event )); ?>
		</div>
		
		<?php
		$event_note = ($event_data['note'])?$event_data['note']:$default_data['note'];
		if($event_note) {
		?>
		<div class="event-note mb-1">
			<div class="text-<?php echo ($event_data['note'])?'red':'yellow'; ?> fw-bold"><?php echo esc_html($event_note); ?></div>
		</div>
		<?php
		}
		?>

		<div class="d-flex flex-wrap justify-content-center event-url1 mb-3">
			<?php
			if($event_data['url1']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($event_data['url1'])?>" target="_blank">Link 1</a>
				<?php
			}

			if($event_data['url2']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($event_data['url2'])?>" target="_blank">Link 2</a>
				<?php
			}

			if($event_data['url3']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($event_data['url3'])?>" target="_blank">Link 3</a>
				<?php
			}

			if($event_data['url4']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($event_data['url4'])?>" target="_blank">Link 4</a>
				<?php
			}

			if($event_data['url5']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($event_data['url5'])?>" target="_blank">Link 5</a>
				<?php
			}
			?>
		</div>
		<?php
		$response['info'] = ob_get_clean();
		
		return $this->ok( $response );
	}

	public function get_edit_form(\WP_REST_Request $request) {
		$customer = $request->has_param('customer')?absint($request->get_param('customer')):0;
		$event = $request->has_param('event')?absint($request->get_param('event')):0;

		$customer_term = get_term_by( 'term_id', $customer, 'customer' );
		$event_post = get_post($event);
		
		if ($customer_term === false) {
			return $this->error( 'rest_customer_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$event_post || $event_post->post_type !== 'event') {
			return $this->error( 'rest_event_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$event_data = $this->get_event_data($event, $customer);

		$file_url = (isset($event_data['file_id']) && $event_data['file_id']!='')?wp_get_attachment_url($event_data['file_id']):'';

		ob_start();
		?>
		<form id="frm-edit-event" method="POST" action="" enctype="multipart/form-data">
			<input type="hidden" id="customer" name="customer" value="<?=$customer?>">
			<input type="hidden" id="event" name="event" value="<?=$event?>">
			<div class="row">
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
								wp_editor( $event_data['content'], 'event_content', $settings);
								?>
								<input type="hidden" id="event_content_settings" value="<?=esc_attr(json_encode($settings))?>">
							</div>
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($event_data['proc1_label']!='')?esc_html($event_data['proc1_label']):''; ?>" name="event_proc1_label" id="event_proc1_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo ($event_data['proc1']!='')?esc_html(date('Y-m-d', strtotime($event_data['proc1']))):''; ?>" name="event_proc1" id="event_proc1">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($event_data['proc2_label']!='')?esc_html($event_data['proc2_label']):''; ?>" name="event_proc2_label" id="event_proc2_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo ($event_data['proc2']!='')?esc_html(date('Y-m-d', strtotime($event_data['proc2']))):''; ?>" name="event_proc2" id="event_proc2">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($event_data['proc3_label']!='')?esc_html($event_data['proc3_label']):''; ?>" name="event_proc3_label" id="event_proc3_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo ($event_data['proc3']!='')?esc_html(date('Y-m-d', strtotime($event_data['proc3']))):''; ?>" name="event_proc3" id="event_proc3">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($event_data['proc4_label']!='')?esc_html($event_data['proc4_label']):''; ?>" name="event_proc4_label" id="event_proc4_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo ($event_data['proc4']!='')?esc_html(date('Y-m-d', strtotime($event_data['proc4']))):''; ?>" name="event_proc4" id="event_proc4">
							</div>
							<div class="mb-3">
								Ghi chú
								<input type="text" id="event_note" name="event_note" class="form-control" value="<?php echo esc_attr($event_data['note']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo
								<input type="text" id="event_zalo" name="event_zalo" class="form-control" value="<?php echo esc_attr($event_data['zalo']); ?>">
							</div>
							<div class="mb-3">
								Link công việc 1
								<input type="text" id="event_url1" name="event_url1" class="form-control" value="<?php echo ($event_data['url1'])?esc_url($event_data['url1']):''; ?>">
							</div>
							<div class="mb-3">
								Link công việc 2
								<input type="text" id="event_url2" name="event_url2" class="form-control" value="<?php echo ($event_data['url2'])?esc_url($event_data['url2']):''; ?>">
							</div>
							<div class="mb-3">
								Link công việc 3
								<input type="text" id="event_url3" name="event_url3" class="form-control" value="<?php echo ($event_data['url3'])?esc_url($event_data['url3']):''; ?>">
							</div>
							<div class="mb-3">
								Link công việc 4
								<input type="text" id="event_url4" name="event_url4" class="form-control" value="<?php echo ($event_data['url4'])?esc_url($event_data['url4']):''; ?>">
							</div>
							<div class="mb-3">
								Link công việc 5
								<input type="text" id="event_url5" name="event_url5" class="form-control" value="<?php echo ($event_data['url5'])?esc_url($event_data['url5']):''; ?>">
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="mb-3">
				<div class="form-label mb-1">File công việc</div>
				<div class="row row-cols-2 g-0 p-2 border rounded-2">
					<div class="col">
						<div id="attachment-uploaded">
							<input type="hidden" id="event_file_id" name="event_file_id" value="<?=esc_attr($event_data['file_id'])?>">
							<div class="input-group input-group-sm">
								<div class="form-control text-truncate">
									<?php
									if($file_url) {
										echo esc_html(basename($file_url));
									}
									?>	
								</div>
								<button class="btn btn-sm btn-warning" id="event_remove_file" type="button" <?php disabled( '', $file_url, true ); ?>>Xóa file</button>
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
					<label class="col d-block ps-5" for="event_file">
						<div class="input-group input-group-sm">
							<div class="form-control text-nowrap text-truncate">Chọn file cần tải lên</div>
							<span class="btn btn-primary">Bấm tải lên</span>
						</div>
						<div style="width: 0;height: 0;overflow: hidden;">
							<input type="file" id="event_file" name="event_file" class="form-control">
						</div>
					</label>
				</div>
			</div>
			<div id="edit-event-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-event-submit">Lưu lại</button>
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
		$customer = $request->has_param('customer')?absint($request->get_param('customer')):0;
		$event = $request->has_param('event')?absint($request->get_param('event')):0;
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['file_id'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$customer_term = get_term_by( 'term_id', $customer, 'customer' );
		$event_post = get_post($event);

		if ($customer_term === false) {
			return $this->error( 'rest_customer_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$event_post || $event_post->post_type !== 'event') {
			return $this->error( 'rest_event_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$attachment_id) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$data = $this->get_data($customer);
		$event_data = $this->item_data_from_data($event, $data);

		// Chỉ xóa tệp đang thuộc đúng phần tử này, tránh xóa nhầm tệp bất kỳ trong Media
		if (!$this->attachment_in_item($attachment_id, $event_data, $option)) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không thuộc phần tử này hoặc đã bị xóa trước đó.', 404 );
		}

		$deleted = wp_delete_attachment( $attachment_id, true );
		$event_data[$option] = '';
		$data[$event] = $event_data;
		$this->set_data($customer, $data);

		return $this->ok( $deleted );
	}

	public function fetch_event_data(\WP_REST_Request $request) {
		$id = ($request->has_param('id'))?absint($request->get_param('id')):0;

		if (!$id) {
			return $this->error( 'rest_event_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$event = get_post($id);

		if (!$event || $event->post_type !== 'event') {
			return $this->error( 'rest_event_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$customers = get_terms([
			'taxonomy' => 'customer',
			'hide_empty' => false,
		]);
		
		$has_data = false;

		ob_start();
		echo '<table class="event-data table table-striped table-hover table-bordered">';
		foreach ($customers as $customer) {
			$event_data = $this->get_event_data($id, $customer->term_id);

			// 'zalo'=>'',
			// 'url1'=>'',
			// 'url2'=>'',
			// 'url3'=>'',
			// 'url4'=>'',
			// 'url5'=>'',
			// 'file_id'=>'',

			if(
				empty($event_data['zalo']) && 
				empty($event_data['url1']) && 
				empty($event_data['url2']) &&
				empty($event_data['url3']) &&
				empty($event_data['url4']) &&
				empty($event_data['url5']) &&
				!($event_data['file_id']>0)
			) {
				continue;
			}

			$has_data = true;
			?>
			<tr class="table-dark">
				<td colspan="2"><h6 class="text-uppercase fw-bold p-0 m-0"><?=esc_html($customer->name)?></h6></td>
			</tr>
			<tr>
				<td width="150">Link nhóm zalo:</td>
				<td><a href="<?=esc_url($event_data['zalo'])?>" target="_blank"><?=esc_url($event_data['zalo'])?></a></td>
			</tr>
			<tr>
				<td>Link công việc 1:</td>
				<td><a href="<?=esc_url($event_data['url1'])?>" target="_blank"><?=esc_url($event_data['url1'])?></a></td>
			</tr>
			<tr>
				<td>Link công việc 2:</td>
				<td><a href="<?=esc_url($event_data['url2'])?>" target="_blank"><?=esc_url($event_data['url2'])?></a></td>
			</tr>
			<tr>
				<td>Link công việc 3:</td>
				<td><a href="<?=esc_url($event_data['url3'])?>" target="_blank"><?=esc_url($event_data['url3'])?></a></td>
			</tr>
			<tr>
				<td>Link công việc 4:</td>
				<td><a href="<?=esc_url($event_data['url4'])?>" target="_blank"><?=esc_url($event_data['url4'])?></a></td>
			</tr>
			<tr>
				<td>Link công việc 5:</td>
				<td><a href="<?=esc_url($event_data['url5'])?>" target="_blank"><?=esc_url($event_data['url5'])?></a></td>
			</tr>
			<tr>
				<td>File dữ liệu:</td>
				<td>
				<?php
				if($event_data['file_id']>0) {
					$attachment_url = wp_get_attachment_url($event_data['file_id']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$event_data['file_id']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-customer="<?=$customer->term_id?>" data-option="file_id" data-event="<?=$id?>" data-attachment="<?=$event_data['file_id']?>" data-basename="<?=esc_attr($basename)?>" class="event-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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

	public function get_default_data($event) {
		return [
			'content' => fw_get_db_post_option($event, 'event_content'),
			'content_voice' => fw_get_db_post_option($event, 'event_content_voice'),
			'note' => fw_get_db_post_option($event, 'event_note'),
			'zalo' => fw_get_db_post_option($event, 'event_zalo'),
			'url' => fw_get_db_post_option($event, 'event_url'),
			'pcpath' => fw_get_db_post_option($event, 'event_pcpath'),
		];
	}

	public function get_data($customer) {
		$data = get_term_meta($customer, 'event', true);
		if(!is_array($data)) $data = [];
		return $data;
	}

	public function set_data($customer, $data) {
		return update_term_meta( $customer, 'event', $data );
	}

	public function get_event_data($event, $customer) {
		$data = $this->get_data($customer);
		return $this->item_data_from_data($event, $data);
	}

	public function edit_modal() {
		$this->modal( 'edit-event', [ 'static' => true ] );
		$this->modal( 'event-data', [ 'body' => 'Đang tải...' ] );
	}

}
