<?php
/**
 * Module "work" (chuyển từ shortcode Unyson [work]). Khai báo trong modules/work/module.php.
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Work_Module extends \HomeViet\Modules\View_Module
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
		'url0'=>'',
		'url1'=>'',
		'url2'=>'',
		'url3'=>'',
		'url4'=>'',
		'url5'=>'',
		'url6'=>'',
		'url7'=>'',
		'url8'=>'',
		'url9'=>'',
		'file_id'=>'',
	];


	public function rest_api_init() {
		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_work_data' ], [ 'id' => $this->arg_id() ] );

		$this->route( 'attachment-delete', WP_REST_Server::DELETABLE, [ $this, 'attachment_delete' ], [ 'attachment' => $this->arg_id() ] );

		$this->route( 'edit-form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [
			'employee' => $this->arg_id(),
			'work' => $this->arg_id(),
		] );

		$this->route( 'get-info', WP_REST_Server::READABLE, [ $this, 'get_info' ], [
			'employee' => $this->arg_id(),
			'work' => $this->arg_id(),
		] );

		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_work' ] );

		$this->route( 'check_uploaded_chunks', WP_REST_Server::CREATABLE, [ $this, 'check_uploaded_chunks' ] );

		$this->route( 'chunk_upload', WP_REST_Server::CREATABLE, [ $this, 'chunk_upload' ] );

		$this->route( 'toggle-hide', WP_REST_Server::CREATABLE, [ $this, 'work_toggle_hide' ], [
			'employee' => $this->arg_id(),
			'work' => $this->arg_id(),
		] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'work_toggle' ], [
			'employee' => $this->arg_id(),
			'work' => $this->arg_id(),
		] );

		$this->route( 'sort', WP_REST_Server::CREATABLE, [ $this, 'sort' ], [ 'ids' => $this->arg_ids() ] );

		$this->route( 'arrange-item', 'POST', [ $this, 'arrange_item' ], [
			'id' => $this->arg_id(),
			'ids' => $this->arg_ids(),
			'direction' => $this->arg_direction(),
		] );
	}

	
	public function work_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'work_removed', [ 'param' => 'employee', 'taxonomy' => 'employee', 'error' => 'rest_employee_not_found' ] );
	}

	public function work_toggle_hide( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'work_show', [ 'param' => 'employee', 'taxonomy' => 'employee', 'error' => 'rest_employee_not_found' ] );
	}

	public function chunk_upload(\WP_REST_Request $request) {
		$response = [
			'completed' => false,
			'file_id' => '',
			'url' => '',
			'filename' => '',
			'msg' => ''
		];

		$employee = $request->get_param('employee');
		$work = $request->get_param('work');

		$employee_term = get_term_by( 'term_id', $employee, 'employee' );
		$work_post = get_post($work);

		if ($employee_term === false) {
			return $this->error( 'rest_employee_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$work_post || $work_post->post_type !== 'work') {
			return $this->error( 'rest_work_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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
				$data = $this->get_data($employee);
				$work_data = $this->item_data_from_data($work, $data);

				if($work_data['file_id']) wp_delete_attachment($work_data['file_id'], true);

				$work_data['file_id'] = $attach_id;

				$data[$work] = $work_data;

				$this->set_data($employee, $data);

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

	public function update_work(\WP_REST_Request $request) {
		$employee = $request->get_param('employee');
		$work = $request->get_param('work');

		$employee_term = get_term_by( 'term_id', $employee, 'employee' );
		$work_post = get_post($work);

		if ($employee_term === false) {
			return $this->error( 'rest_employee_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$work_post || $work_post->post_type !== 'work') {
			return $this->error( 'rest_work_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$work_content = $request->has_param('work_content')?wp_kses_post($request->get_param('work_content')):'';
		$work_note = $request->has_param('work_note')?sanitize_text_field($request->get_param('work_note')):'';
		$work_zalo = $request->has_param('work_zalo')?sanitize_text_field($request->get_param('work_zalo')):'';
		$work_url0 = $request->has_param('work_url0')?sanitize_url($request->get_param('work_url0')):'';
		$work_url1 = $request->has_param('work_url1')?sanitize_url($request->get_param('work_url1')):'';
		$work_url2 = $request->has_param('work_url2')?sanitize_url($request->get_param('work_url2')):'';
		$work_url3 = $request->has_param('work_url3')?sanitize_url($request->get_param('work_url3')):'';
		$work_url4 = $request->has_param('work_url4')?sanitize_url($request->get_param('work_url4')):'';
		$work_url5 = $request->has_param('work_url5')?sanitize_url($request->get_param('work_url5')):'';
		$work_url6 = $request->has_param('work_url6')?sanitize_url($request->get_param('work_url6')):'';
		$work_url7 = $request->has_param('work_url7')?sanitize_url($request->get_param('work_url7')):'';
		$work_url8 = $request->has_param('work_url8')?sanitize_url($request->get_param('work_url8')):'';
		$work_url9 = $request->has_param('work_url9')?sanitize_url($request->get_param('work_url9')):'';
		
		$work_file_id = $request->has_param('work_file_id')?absint($request->get_param('work_file_id')):'';
		
		$work_proc1_label = $request->has_param('work_proc1_label')?sanitize_text_field($request->get_param('work_proc1_label')):'';
		$work_proc1 = $request->has_param('work_proc1')?sanitize_text_field($request->get_param('work_proc1')):'';
		$work_proc2_label = $request->has_param('work_proc2_label')?sanitize_text_field($request->get_param('work_proc2_label')):'';
		$work_proc2 = $request->has_param('work_proc2')?sanitize_text_field($request->get_param('work_proc2')):'';
		$work_proc3_label = $request->has_param('work_proc3_label')?sanitize_text_field($request->get_param('work_proc3_label')):'';
		$work_proc3 = $request->has_param('work_proc3')?sanitize_text_field($request->get_param('work_proc3')):'';
		$work_proc4_label = $request->has_param('work_proc4_label')?sanitize_text_field($request->get_param('work_proc4_label')):'';
		$work_proc4 = $request->has_param('work_proc4')?sanitize_text_field($request->get_param('work_proc4')):'';
		
		$data = $this->get_data($employee);
		$work_data = $this->item_data_from_data($work, $data);

		$new_work_data = [
			'content' => $work_content,
			'proc1_label' => $work_proc1_label,
			'proc1' => $work_proc1,
			'proc2_label' => $work_proc2_label,
			'proc2' => $work_proc2,
			'proc3_label' => $work_proc3_label,
			'proc3' => $work_proc3,
			'proc4_label' => $work_proc4_label,
			'proc4' => $work_proc4,
			'note' => $work_note,
			'zalo' => $work_zalo,
			'url0' => $work_url0,
			'url1' => $work_url1,
			'url2' => $work_url2,
			'url3' => $work_url3,
			'url4' => $work_url4,
			'url5' => $work_url5,
			'url6' => $work_url6,
			'url7' => $work_url7,
			'url8' => $work_url8,
			'url9' => $work_url9,
			'file_id' => ($work_file_id!=0)?$work_file_id:'',
		];

		if($new_work_data['file_id']=='' || $new_work_data['file_id']==0) {
			if(isset($work_data['file_id']) && $work_data['file_id']) wp_delete_attachment($work_data['file_id'], true);
		}

		$data[$work] = $new_work_data;

		$this->set_data($employee, $data);
		
		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}

	public function get_info(\WP_REST_Request $request) {
		$employee = $request->get_param('employee');
		$work = $request->get_param('work');

		$employee_term = get_term_by( 'term_id', $employee, 'employee' );
		$work_post = get_post($work);

		if ($employee_term === false) {
			return $this->error( 'rest_employee_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$work_post || $work_post->post_type !== 'work') {
			return $this->error( 'rest_work_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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
		

		$default_data = $this->get_default_data($work);

		$work_data = $this->get_work_data($work, $employee);

		$response['zalo'] = ($work_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($work_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response['zalo'] .= ($default_data['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default_data['zalo']).'" target="_blank">Zalo</a>':'';

		$response['file'] = ($work_data['file_id'])?'<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="'.esc_url(wp_get_attachment_url($work_data['file_id'])).'" target="_blank">TẢI FILE</a>':'';
		
		$response['proc1'] = (isset($work_data['proc1']) && $work_data['proc1']!='')?'<div class="bg-danger" title="'.esc_attr($work_data['proc1_label']).'">'.esc_html(date('d/m', strtotime($work_data['proc1']))).'</div>':'';
		$response['proc2'] = (isset($work_data['proc2']) && $work_data['proc2']!='')?'<div class="bg-danger" title="'.esc_attr($work_data['proc2_label']).'">'.esc_html(date('d/m', strtotime($work_data['proc2']))).'</div>':'';
		$response['proc3'] = (isset($work_data['proc3']) && $work_data['proc3']!='')?'<div class="bg-danger" title="'.esc_attr($work_data['proc3_label']).'">'.esc_html(date('d/m', strtotime($work_data['proc3']))).'</div>':'';
		$response['proc4'] = (isset($work_data['proc4']) && $work_data['proc4']!='')?'<div class="bg-danger" title="'.esc_attr($work_data['proc4_label']).'">'.esc_html(date('d/m', strtotime($work_data['proc4']))).'</div>':'';

		ob_start();
		
		if($work_data['content']!='') {
			$content = '<div class="copy-text">'.wp_format_content($work_data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response['content'] = ob_get_clean();

		ob_start();
		?>
		<div class="work-title pt-3 mb-1 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $work )); ?>
		</div>
		<?php
		$work_note = ($work_data['note'])?$work_data['note']:$default_data['note'];
		if($work_note) {
		?>
		<div class="work-note mb-1">
			<div class="text-<?php echo ($work_data['note'])?'red':'yellow'; ?> fw-bold"><?php echo esc_html($work_note); ?></div>
		</div>
		<?php
		}
		?>
		<div class="d-flex flex-wrap justify-content-center work-urls mb-3">
			<?php
			if($work_data['url0']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($work_data['url0'])?>" target="_blank">Hợp đồng</a>
				<?php
			}

			if($work_data['url1']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($work_data['url1'])?>" target="_blank">Link 1</a>
				<?php
			}

			if($work_data['url2']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($work_data['url2'])?>" target="_blank">Link 2</a>
				<?php
			}

			if($work_data['url3']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($work_data['url3'])?>" target="_blank">Link 3</a>
				<?php
			}

			if($work_data['url4']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($work_data['url4'])?>" target="_blank">Link 4</a>
				<?php
			}

			if($work_data['url5']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($work_data['url5'])?>" target="_blank">Link 5</a>
				<?php
			}

			if($work_data['url6']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($work_data['url6'])?>" target="_blank">Link 6</a>
				<?php
			}

			if($work_data['url7']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($work_data['url7'])?>" target="_blank">Link 7</a>
				<?php
			}

			if($work_data['url8']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($work_data['url8'])?>" target="_blank">Link 8</a>
				<?php
			}

			if($work_data['url9']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($work_data['url9'])?>" target="_blank">Link 9</a>
				<?php
			}
			?>
		</div>
		<?php
		$response['info'] = ob_get_clean();
		
		return $this->ok( $response );
	}

	public function get_edit_form(\WP_REST_Request $request) {
		$employee = $request->has_param('employee')?absint($request->get_param('employee')):0;
		$work = $request->has_param('work')?absint($request->get_param('work')):0;

		$employee_term = get_term_by( 'term_id', $employee, 'employee' );
		$work_post = get_post($work);
		
		if ($employee_term === false) {
			return $this->error( 'rest_employee_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$work_post || $work_post->post_type !== 'work') {
			return $this->error( 'rest_work_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$work_data = $this->get_work_data($work, $employee);

		$file_url = (isset($work_data['file_id']) && $work_data['file_id']!='')?wp_get_attachment_url($work_data['file_id']):'';

		ob_start();
		?>
		<form id="frm-edit-work" method="POST" action="" enctype="multipart/form-data">
			<input type="hidden" id="employee" name="employee" value="<?=$employee?>">
			<input type="hidden" id="work" name="work" value="<?=$work?>">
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
								'editor_height' => '560',
								'tinymce'       => [
									'toolbar1' => 'bold,italic,underline,alignleft,aligncenter,alignright,alignjustify,link,unlink,bullist,numlist,undo,redo,fullscreen',
									'toolbar2' => 'fontsizeselect,forecolor,pastetext,removeformat,charmap',
									'content_style' => 'body { font-family: Arial, Helvetica, sans-serif; font-size: 16px; }',
									'fontsize_formats' => "8px 10px 12px 14px 16px 18px 20px 22px 24px 26px 28px 30px 32px 34px 36px 38px 40px 48px"
								]
							];
							wp_editor( $work_data['content'], 'work_content', $settings);
							?>
							<input type="hidden" id="work_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($work_data['proc1_label']!='')?esc_html($work_data['proc1_label']):''; ?>" name="work_proc1_label" id="work_proc1_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo ($work_data['proc1']!='')?esc_html(date('Y-m-d', strtotime($work_data['proc1']))):''; ?>" name="work_proc1" id="work_proc1">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($work_data['proc2_label']!='')?esc_html($work_data['proc2_label']):''; ?>" name="work_proc2_label" id="work_proc2_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo ($work_data['proc2']!='')?esc_html(date('Y-m-d', strtotime($work_data['proc2']))):''; ?>" name="work_proc2" id="work_proc2">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($work_data['proc3_label']!='')?esc_html($work_data['proc3_label']):''; ?>" name="work_proc3_label" id="work_proc3_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo ($work_data['proc3']!='')?esc_html(date('Y-m-d', strtotime($work_data['proc3']))):''; ?>" name="work_proc3" id="work_proc3">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($work_data['proc4_label']!='')?esc_html($work_data['proc4_label']):''; ?>" name="work_proc4_label" id="work_proc4_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo ($work_data['proc4']!='')?esc_html(date('Y-m-d', strtotime($work_data['proc4']))):''; ?>" name="work_proc4" id="work_proc4">
							</div>
							<div class="mb-3">
								Ghi chú
								<input type="text" id="work_note" name="work_note" class="form-control" value="<?php echo esc_attr($work_data['note']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo
								<input type="text" id="work_zalo" name="work_zalo" class="form-control" value="<?php echo esc_attr($work_data['zalo']); ?>">
							</div>
							<div class="mb-3">
								Link Hợp đồng
								<input type="text" id="work_url0" name="work_url0" class="form-control" value="<?php echo ($work_data['url0'])?esc_url($work_data['url0']):''; ?>">
							</div>
							<div class="mb-3">
								Link công việc 1
								<input type="text" id="work_url1" name="work_url1" class="form-control" value="<?php echo ($work_data['url1'])?esc_url($work_data['url1']):''; ?>">
							</div>
							<div class="mb-3">
								Link công việc 2
								<input type="text" id="work_url2" name="work_url2" class="form-control" value="<?php echo ($work_data['url2'])?esc_url($work_data['url2']):''; ?>">
							</div>
							<div class="mb-3">
								Link công việc 3
								<input type="text" id="work_url3" name="work_url3" class="form-control" value="<?php echo ($work_data['url3'])?esc_url($work_data['url3']):''; ?>">
							</div>
							<div class="mb-3">
								Link công việc 4
								<input type="text" id="work_url4" name="work_url4" class="form-control" value="<?php echo ($work_data['url4'])?esc_url($work_data['url4']):''; ?>">
							</div>
							<div class="mb-3">
								Link công việc 5
								<input type="text" id="work_url5" name="work_url5" class="form-control" value="<?php echo ($work_data['url5'])?esc_url($work_data['url5']):''; ?>">
							</div>
							<div class="mb-3">
								Link công việc 6
								<input type="text" id="work_url6" name="work_url6" class="form-control" value="<?php echo ($work_data['url6'])?esc_url($work_data['url6']):''; ?>">
							</div>
							<div class="mb-3">
								Link công việc 7
								<input type="text" id="work_url7" name="work_url7" class="form-control" value="<?php echo ($work_data['url7'])?esc_url($work_data['url7']):''; ?>">
							</div>
							<div class="mb-3">
								Link công việc 8
								<input type="text" id="work_url8" name="work_url8" class="form-control" value="<?php echo ($work_data['url8'])?esc_url($work_data['url8']):''; ?>">
							</div>
							<div class="mb-3">
								Link công việc 9
								<input type="text" id="work_url9" name="work_url9" class="form-control" value="<?php echo ($work_data['url9'])?esc_url($work_data['url9']):''; ?>">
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
							<input type="hidden" id="work_file_id" name="work_file_id" value="<?=esc_attr($work_data['file_id'])?>">
							<div class="input-group input-group-sm">
								<div class="form-control text-truncate">
									<?php
									if($file_url) {
										echo esc_html(basename($file_url));
									}
									?>	
								</div>
								<button class="btn btn-sm btn-warning" id="work_remove_file" type="button" <?php disabled( '', $file_url, true ); ?>>Xóa file</button>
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
					<label class="col d-block ps-5" for="work_file">
						<div class="input-group input-group-sm">
							<div class="form-control text-nowrap text-truncate">Chọn file cần tải lên</div>
							<span class="btn btn-primary">Bấm tải lên</span>
						</div>
						<div style="width: 0;height: 0;overflow: hidden;">
							<input type="file" id="work_file" name="work_file" class="form-control">
						</div>
					</label>
				</div>
			</div>
			<div id="edit-work-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-work-submit">Lưu lại</button>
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
		$employee = $request->has_param('employee')?absint($request->get_param('employee')):0;
		$work = $request->has_param('work')?absint($request->get_param('work')):0;
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['file_id'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$employee_term = get_term_by( 'term_id', $employee, 'employee' );
		$work_post = get_post($work);

		if ($employee_term === false) {
			return $this->error( 'rest_employee_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$work_post || $work_post->post_type !== 'work') {
			return $this->error( 'rest_work_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$attachment_id) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$data = $this->get_data($employee);
		$work_data = $this->item_data_from_data($work, $data);

		// Chỉ xóa tệp đang thuộc đúng phần tử này, tránh xóa nhầm tệp bất kỳ trong Media
		if (!$this->attachment_in_item($attachment_id, $work_data, $option)) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không thuộc phần tử này hoặc đã bị xóa trước đó.', 404 );
		}

		$deleted = wp_delete_attachment( $attachment_id, true );
		$work_data[$option] = '';
		$data[$work] = $work_data;
		$this->set_data($employee, $data);

		return $this->ok( $deleted );
	}

	public function fetch_work_data(\WP_REST_Request $request) {
		$id = ($request->has_param('id'))?absint($request->get_param('id')):0;

		if (!$id) {
			return $this->error( 'rest_work_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$work = get_post($id);

		if (!$work || $work->post_type !== 'work') {
			return $this->error( 'rest_work_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$employees = get_terms([
			'taxonomy' => 'employee',
			'hide_empty' => false,
		]);
		
		$has_data = false;

		ob_start();
		echo '<table class="work-data table table-striped table-hover table-bordered">';
		foreach ($employees as $employee) {
			$work_data = $this->get_work_data($id, $employee->term_id);

			// 'zalo'=>'',
			// 'url0'=>'',
			// 'url1'=>'',
			// 'url2'=>'',
			// 'url3'=>'',
			// 'url4'=>'',
			// 'url5'=>'',
			// 'url6'=>'',
			// 'url7'=>'',
			// 'url8'=>'',
			// 'url9'=>'',
			// 'file_id'=>'',
			if(
				empty($work_data['zalo']) && 
				empty($work_data['url0']) && 
				empty($work_data['url1']) && 
				empty($work_data['url2']) &&
				empty($work_data['url3']) &&
				empty($work_data['url4']) &&
				empty($work_data['url5']) &&
				empty($work_data['url6']) &&
				empty($work_data['url7']) &&
				empty($work_data['url8']) &&
				empty($work_data['url9']) &&
				!($work_data['file_id']>0)
			) {
				continue;
			}

			$has_data = true;
			?>
			<tr class="table-dark">
				<td colspan="2"><h6 class="text-uppercase fw-bold p-0 m-0"><?=esc_html($employee->name)?></h6></td>
			</tr>
			<tr>
				<td width="150">Link nhóm zalo:</td>
				<td><a href="<?=esc_url($work_data['zalo'])?>" target="_blank"><?=esc_url($work_data['zalo'])?></a></td>
			</tr>
			<tr>
				<td>Link hợp đồng:</td>
				<td><a href="<?=esc_url($work_data['url0'])?>" target="_blank"><?=esc_url($work_data['url0'])?></a></td>
			</tr>
			<tr>
				<td>Link công việc 1:</td>
				<td><a href="<?=esc_url($work_data['url1'])?>" target="_blank"><?=esc_url($work_data['url1'])?></a></td>
			</tr>
			<tr>
				<td>Link công việc 2:</td>
				<td><a href="<?=esc_url($work_data['url2'])?>" target="_blank"><?=esc_url($work_data['url2'])?></a></td>
			</tr>
			<tr>
				<td>Link công việc 3:</td>
				<td><a href="<?=esc_url($work_data['url3'])?>" target="_blank"><?=esc_url($work_data['url3'])?></a></td>
			</tr>
			<tr>
				<td>Link công việc 4:</td>
				<td><a href="<?=esc_url($work_data['url4'])?>" target="_blank"><?=esc_url($work_data['url4'])?></a></td>
			</tr>
			<tr>
				<td>Link công việc 5:</td>
				<td><a href="<?=esc_url($work_data['url5'])?>" target="_blank"><?=esc_url($work_data['url5'])?></a></td>
			</tr>
			<tr>
				<td>Link công việc 6:</td>
				<td><a href="<?=esc_url($work_data['url6'])?>" target="_blank"><?=esc_url($work_data['url6'])?></a></td>
			</tr>
			<tr>
				<td>Link công việc 7:</td>
				<td><a href="<?=esc_url($work_data['url7'])?>" target="_blank"><?=esc_url($work_data['url7'])?></a></td>
			</tr>
			<tr>
				<td>Link công việc 8:</td>
				<td><a href="<?=esc_url($work_data['url8'])?>" target="_blank"><?=esc_url($work_data['url8'])?></a></td>
			</tr>
			<tr>
				<td>Link công việc 9:</td>
				<td><a href="<?=esc_url($work_data['url9'])?>" target="_blank"><?=esc_url($work_data['url9'])?></a></td>
			</tr>
			<tr>
				<td>File dữ liệu:</td>
				<td>
				<?php
				if($work_data['file_id']>0) {
					$attachment_url = wp_get_attachment_url($work_data['file_id']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$work_data['file_id']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-employee="<?=$employee->term_id?>" data-option="file_id" data-work="<?=$id?>" data-attachment="<?=$work_data['file_id']?>" data-basename="<?=esc_attr($basename)?>" class="work-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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

	public function get_default_data($work) {
		return [
			'content' => fw_get_db_post_option($work,'work_content'),
			'content_voice' => fw_get_db_post_option($work,'work_content_voice'),
			'url' => fw_get_db_post_option($work,'work_url'),
			'note' => fw_get_db_post_option($work,'work_note'),
			'zalo' => fw_get_db_post_option($work,'work_zalo'),
			'pcpath' => fw_get_db_post_option($work,'work_pcpath'),
		];
	}

	public function get_data($employee) {
		$data = get_term_meta($employee, 'work', true);
		if(!is_array($data)) $data = [];
		return $data;
	}

	public function set_data($employee, $data) {
		return update_term_meta( $employee, 'work', $data );
	}

	public function get_work_data($work, $employee) {
		$data = $this->get_data($employee);
		return $this->item_data_from_data($work, $data);
	}

	public function edit_modal() {
		$this->modal( 'edit-work', [ 'static' => true, 'dialog' => 'modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable' ] );
		$this->modal( 'work-data', [ 'body' => 'Đang tải...' ] );
	}

}
