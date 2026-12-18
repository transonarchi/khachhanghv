<?php
/**
 * Module "task" (chuyển từ shortcode Unyson [task]). Khai báo trong modules/task/module.php.
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Task_Module extends \HomeViet\Modules\View_Module
{
	public $default = [
		'required_content'=>'',
		'required_label'=>'',
		'required'=>'',
		'received_label'=>'',
		'received'=>'',
		'completed_label'=>'',
		'completed'=>'',
		'sent_label'=>'',
		'sent'=>'',
		'processing_request'=>'',
		'processing_request_text'=>'',
		'value'=>'',
		'unit'=>'',
		'zalo'=>'',
		'pcpath'=>'',
		'url'=>'',
		'url2'=>'',
		'url3'=>'',
		'url4'=>'',
		'url5'=>'',
		'url6'=>'',
		'url7'=>'',
		'url8'=>'',
		'url9'=>'',
		'url10'=>'',
		'file_id'=>'',
		'images'=>'',
	];


	public function rest_api_init() {
		$this->route( 'sort', WP_REST_Server::CREATABLE, [ $this, 'sort' ], [ 'ids' => $this->arg_ids() ] );

		$this->route( 'get_edit_form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [
			'client' => $this->arg_id(),
			'task' => $this->arg_id(),
		] );

		$this->route( 'info', WP_REST_Server::READABLE, [ $this, 'get_task_info' ], [
			'client' => $this->arg_id(),
			'task' => $this->arg_id(),
		] );

		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_task' ] );

		$this->route( 'fetchmore', 'POST', [ $this, 'fetchmore_items' ] );

		$this->route( 'arrange-item', 'POST', [ $this, 'arrange_item' ], [
			'id' => $this->arg_id(),
			'ids' => $this->arg_ids(),
			'direction' => $this->arg_direction(),
		] );

		$this->route( 'check-uploaded-chunks', WP_REST_Server::READABLE, [ $this, 'check_uploaded_chunks' ] );

		$this->route( 'chunk-upload', WP_REST_Server::CREATABLE, [ $this, 'chunk_upload' ] );

		$this->route( 'toggle-hide', WP_REST_Server::CREATABLE, [ $this, 'task_toggle_hide' ], [
			'client' => $this->arg_id(),
			'task' => $this->arg_id(),
		] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'task_toggle' ], [
			'client' => $this->arg_id(),
			'task' => $this->arg_id(),
		] );

		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_task_data' ], [ 'id' => $this->arg_id() ] );

		$this->route( 'attachment-delete', WP_REST_Server::DELETABLE, [ $this, 'attachment_delete' ], [ 'attachment' => $this->arg_id() ] );
	}

	public function attachment_delete(\WP_REST_Request $request) {
		$option = $request->has_param('option')?sanitize_key($request->get_param('option')):'';
		$client = $request->has_param('client')?absint($request->get_param('client')):0;
		$task = $request->has_param('task')?absint($request->get_param('task')):0;
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['file_id', 'images'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$task_post = get_post($task);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$task_post || $task_post->post_type !== 'task') {
			return $this->error( 'rest_task_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$attachment_id) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$data = $this->get_data($client);
		$task_data = $this->item_data_from_data($task, $data);

		// Chỉ xóa tệp đang thuộc đúng phần tử này, tránh xóa nhầm tệp bất kỳ trong Media
		if (!$this->attachment_in_item($attachment_id, $task_data, $option)) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không thuộc phần tử này hoặc đã bị xóa trước đó.', 404 );
		}

		$deleted = wp_delete_attachment( $attachment_id, true );

		if ($option=='file_id') {
			$task_data['file_id'] = '';	
		} elseif ($option=='images') {
			$images = $task_data['images'];
			$key = array_search($attachment_id, $images);
			if ($key !== false) {
				unset($images[$key]);
			}
			$task_data['images'] = array_values($images);
		}

		$data[$task] = $task_data;
		$this->set_data($client, $data);

		return $this->ok( $deleted );
	}

	public function fetch_task_data(\WP_REST_Request $request) {
		$id = ($request->has_param('id'))?absint($request->get_param('id')):0;

		if (!$id) {
			return $this->error( 'rest_task_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$task = get_post($id);

		if (!$task || $task->post_type !== 'task') {
			return $this->error( 'rest_task_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$clients = get_terms([
			'taxonomy' => 'passwords',
			'hide_empty' => false,
			//'fields' => 'ids',
		]);
		
		// 'zalo'=>'',
		// 'pcpath'=>'',
		// 'url'=>'',
		// 'url2'=>'',
		// 'url3'=>'',
		// 'url4'=>'',
		// 'url5'=>'',
		// 'url6'=>'',
		// 'url7'=>'',
		// 'url8'=>'',
		// 'url9'=>'',
		// 'url10'=>'',
		// 'file_id'=>'',
		// 'images'=>'',
		
		$has_data = false;

		ob_start();
		echo '<table class="task-data table table-striped table-hover table-bordered">';
		foreach ($clients as $client) {
			$task_data = $this->get_task_data($id, $client->term_id);

			if(
				empty($task_data['zalo']) && 
				empty($task_data['pcpath']) && 
				empty($task_data['url']) && 
				empty($task_data['url2']) &&
				empty($task_data['url3']) &&
				empty($task_data['url4']) &&
				empty($task_data['url5']) &&
				empty($task_data['url6']) &&
				empty($task_data['url7']) &&
				empty($task_data['url8']) &&
				empty($task_data['url9']) &&
				empty($task_data['url10']) &&
				empty($task_data['images']) &&
				!($task_data['file_id']>0)
			) {
				continue;
			}

			$has_data = true;
			?>
			<tr class="table-dark">
				<td colspan="2"><h6 class="text-uppercase fw-bold p-0 m-0"><?=esc_html($client->name)?></h6></td>
			</tr>
			<tr>
				<td width="150">Link nhóm zalo:</td>
				<td><a href="<?=esc_url($task_data['zalo'])?>" target="_blank"><?=esc_url($task_data['zalo'])?></a></td>
			</tr>
			<tr>
				<td>Thư mục:</td>
				<td><a href="openfolder://open?path=<?=esc_attr($task_data['pcpath'])?>" target="_blank"><?=esc_html($task_data['pcpath'])?></a></td>
			</tr>
			<tr>
				<td>Link 1:</td>
				<td><a href="<?=esc_url($task_data['url'])?>" target="_blank"><?=esc_url($task_data['url'])?></a></td>
			</tr>
			<tr>
				<td>Link 2:</td>
				<td><a href="<?=esc_url($task_data['url2'])?>" target="_blank"><?=esc_url($task_data['url2'])?></a></td>
			</tr>
			<tr>
				<td>Link 3:</td>
				<td><a href="<?=esc_url($task_data['url3'])?>" target="_blank"><?=esc_url($task_data['url3'])?></a></td>
			</tr>
			<tr>
				<td>Link 4:</td>
				<td><a href="<?=esc_url($task_data['url4'])?>" target="_blank"><?=esc_url($task_data['url4'])?></a></td>
			</tr>
			<tr>
				<td>Link 5:</td>
				<td><a href="<?=esc_url($task_data['url5'])?>" target="_blank"><?=esc_url($task_data['url5'])?></a></td>
			</tr>
			<tr>
				<td>Link 6:</td>
				<td><a href="<?=esc_url($task_data['url6'])?>" target="_blank"><?=esc_url($task_data['url6'])?></a></td>
			</tr>
			<tr>
				<td>Link 7:</td>
				<td><a href="<?=esc_url($task_data['url7'])?>" target="_blank"><?=esc_url($task_data['url7'])?></a></td>
			</tr>
			<tr>
				<td>Link 8:</td>
				<td><a href="<?=esc_url($task_data['url8'])?>" target="_blank"><?=esc_url($task_data['url8'])?></a></td>
			</tr>
			<tr>
				<td>Link 9:</td>
				<td><a href="<?=esc_url($task_data['url9'])?>" target="_blank"><?=esc_url($task_data['url9'])?></a></td>
			</tr>
			<tr>
				<td>Link 10:</td>
				<td><a href="<?=esc_url($task_data['url10'])?>" target="_blank"><?=esc_url($task_data['url10'])?></a></td>
			</tr>
			<tr>
				<td>File dữ liệu:</td>
				<td>
				<?php
				if($task_data['file_id']>0) {
					$attachment_url = wp_get_attachment_url($task_data['file_id']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap attachment-wrap-<?=$task_data['file_id']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file_id" data-task="<?=$id?>" data-attachment="<?=$task_data['file_id']?>" data-basename="<?=esc_attr($basename)?>" class="task-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<?php
			if($task_data['images']!='') {
				foreach ($task_data['images'] as $key => $attachment_id) {
					$attachment_url = wp_get_attachment_url($attachment_id);
					$basename = ($attachment_url) ? basename($attachment_url) : '-';
					?>
					<tr>
						<?php
						if($key==0) {
							?>
							<td rowspan="<?=count($task_data['images'])?>" class="align-middle">Các ảnh:</td>
							<?php
						}
						?>
						
						<td>
							<div class="attachment-wrap attachment-wrap-<?=$attachment_id?>">
								<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
								<button type="button" data-client="<?=$client->term_id?>" data-option="images" data-task="<?=$id?>" data-attachment="<?=$attachment_id?>" data-basename="<?=esc_attr($basename)?>" class="task-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
							</div>
						</td>
					</tr>
					<?php
				}
			}
			?>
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

	public function task_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'task_removed' );
	}

	public function task_toggle_hide( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'task_hide' );
	}

	public function chunk_upload( \WP_REST_Request $request ) {
		$response_data = [
			'completed' => false,
			'file_id' => 0,
			'url' => '',
			'filename' => '',
			'msg' => ''
		];

		$client = $request->has_param('client')?absint($request->get_param('client')):0;
		$task = $request->has_param('task')?absint($request->get_param('task')):0;

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$task_post = get_post($task);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$task_post || $task_post->post_type !== 'task') {
			return $this->error( 'rest_task_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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
				$task_data = $this->item_data_from_data($task, $data);

				if($task_data['file_id']) wp_delete_attachment($task_data['file_id'], true);

				$task_data['file_id'] = $attach_id;

				$data[$task] = $task_data;

				$this->set_data($client, $data);

				// Trả về ID hoặc URL nếu bạn cần xử lý tiếp
				$file_url = wp_get_attachment_url($attach_id);
				$response_data['completed'] = true;
				$response_data['file_id'] = $attach_id;
				$response_data['url'] = $file_url;
				$response_data['filename'] = $fileName;
			} else {
				$response_data['msg'] = $attach_id->get_error_message();
			}
		}

		return $this->ok( $response_data );
	}

	public function fetchmore_items( \WP_REST_Request $request ) {
		$args = ($request->has_param('query'))?$request->get_param('query'):[];
		$client = ($request->has_param('client'))?absint($request->get_param('client')):0;
		$per = ($request->has_param('per'))?absint($request->get_param('per')):-1;
		$paged = ($request->has_param('paged'))?absint($request->get_param('paged')):1;

		$current_client = get_term_by( 'id', $client, 'passwords' );

		if(!($current_client instanceof \WP_Term)) {
			return $this->error( 'rest_fetch_incorrect', 'Truy vấn không hợp lệ.', 404 );
		}

		if (empty($args)) {
			return $this->error( 'rest_query_not_null', 'Truy vấn không hợp lệ.', 404 );
		}

		if ($per<1 || $paged<1) {
			return $this->error( 'rest_fetch_incorrect', 'Tải thêm không hợp lệ.', 404 );
		}
		
		// BẢO MẬT: không tin mảng query từ trình duyệt, dựng lại phía server
		$args = hv_fetchmore_query_args( $args, 'task', 'task_cat', $per );
		if ( ! $args ) {
			return $this->error( 'rest_fetch_incorrect', 'Truy vấn không hợp lệ.', 404 );
		}

		$calculated_offset = ( $paged - 1 ) * $per;
		$args['offset'] = $calculated_offset;

		ob_start();

		$query = new \WP_Query($args);

		$has_more = $query->post_count > $per;

		if($query->have_posts()) {
			$task_cat = get_term_by( 'id', $args['tax_query']['cat']['terms'][0], 'task_cat' );

			$task_hide = get_term_meta($current_client->term_id, 'task_hide', true);
			if(empty($task_hide)) $task_hide = [];

			$task_removed = get_term_meta($current_client->term_id, 'task_removed', true);
			if(empty($task_removed)) $task_removed = [];

			$data = get_term_meta($current_client->term_id, 'task', true);
			if(empty($data)) $data = [];

			foreach($query->posts  as $i => $task_id) {
				if($i>=$per) break;
				$this->display_item($task_id, $current_client, $data, $task_cat, $task_hide, $task_removed);
			}
			
		}

		$items_html = ob_get_clean();

		$response = [
			'success' => true,
			'message' => 'Kết quả đã sẵn sàng',
			'data'    => [
				'items' => $items_html,
				'more' => $has_more?true:false,
			],
		];

		// 4. Trả về kết quả thành công chuẩn RESTful JSON
		return new WP_REST_Response(
			$response,
			200
		);
	}

	public function display_item($task_id, $current_client, $data, $task_cat, $task_hide, $task_removed) {
	
		$default_data = $this->get_default_data($task_id);

		$task_data = $this->item_data_from_data($task_id, $data);

		$item_class = '';

		if(in_array($task_id, $task_hide)) {
			$item_class .= ' active';
		}

		if(in_array($task_id, $task_removed)) {
			$item_class .= ' removed';
		}
		?>
		<div class="col-lg-3 col-md-6 estimate-item task-item task-item-<?=$task_id?> mb-4<?=$item_class?>" data-id="<?=$task_id?>">
			<div class="task task-<?=$task_id?> border border-dark h-100 bg-black position-relative pb-5">
				<div class="row g-0 progressing-bar task-progress text-center text-yellow">
					<div class="col estimate-required task-required">
					<?php
					if($task_data['required']!='') {
						?>
						<div class="bg-danger" title="<?=esc_attr($task_data['required_label'])?>">
							<?php echo esc_html(date('d/m', strtotime($task_data['required']))); ?>
						</div>
						<?php
					}
					?>
					</div>
					<div class="col estimate-received task-received">
						<?php
						if($task_data['received']!='') {
							?>
							<div class="bg-danger" title="<?=esc_attr($task_data['received_label'])?>">
								<?php echo esc_html(date('d/m', strtotime($task_data['received']))); ?>
							</div>
							<?php
						}
						?>
					</div>
					<div class="col estimate-completed task-completed">
						<?php
						if($task_data['completed']!='') {
							?>
							<div class="bg-danger" title="<?=esc_attr($task_data['completed_label'])?>">
								<?php echo esc_html(date('d/m', strtotime($task_data['completed']))); ?>
							</div>
							<?php
						}
						?>
					</div>
					<div class="col estimate-sent task-sent">
						<?php
						if($task_data['sent']!='') {
							?>
							<div class="bg-danger" title="<?=esc_attr($task_data['sent_label'])?>">
								<?php echo esc_html(date('d/m', strtotime($task_data['sent']))); ?>
							</div>
							<?php
						}
						?>
					</div>	
				</div>
				<div class="task-thumbnail position-relative">
					<div class="task-images position-absolute w-100 h-100<?php echo ($task_data['images'])?' z-2':''; ?>">
						<?php
						if($task_data['images']) {
							foreach ($task_data['images'] as $index => $attachment_id) {
								$full_src = wp_get_attachment_image_src( $attachment_id, 'full' );

								?>
								<a class="<?php echo ($index>0)?'d-none':'d-block w-100 h-100'; ?>" href="<?php echo esc_url($full_src[0]); ?>" data-pswp-width="<?=absint($full_src[1])?>" data-pswp-height="<?=absint($full_src[2])?>">
									<?php if($index==0) echo wp_get_attachment_image( $attachment_id, 'large', false, ['class'=>'object-fit-cover w-100 h-100'] ); ?>
								</a>
								<?php
							}
						}
						?>
					</div>
					<div class="task-control position-absolute top-0 start-0 p-1 z-3 d-flex flex-wrap">
						<div class="task-require-content">
						<?php
						if($default_data['content']!='') {
							$task_content = '<div class="copy-text">'.wp_format_content($default_data['content']).'</div><div class="text-end mb-3">';

							if(isset($default_data['content_voice']['attachment_id'])) {
								$task_content .= '<div class="require-content-voice d-flex">'.wp_audio_shortcode(['src'=>$default_data['content_voice']['url'], 'preload'  => 'none', 'class'=>'wp-audio-shortcode', 'style'=>'width: 300px;']);

								$task_content .= '<a href="'.admin_url("admin-ajax.php").'?action=force_download_attachment&id='.$default_data['content_voice']['attachment_id'].'" download class="audio-download d-flex align-items-center px-2 text-white"><span class="dashicons dashicons-download" target="_blank"></span></a></div>';
							}

							$task_content .= '<a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
							?>
							<button type="button" class="btn-shadow btn btn-sm btn-primary fw-bold me-1" data-bs-toggle="popover"<?php echo (isset($default_data['content_voice']['attachment_id']))?' data-bs-custom-class="popover-has-voice"':''?> data-bs-placement="bottom" data-bs-title="Nội dung yêu cầu" data-bs-content="<?=esc_attr($task_content)?>" data-bs-html="true" data-bs-sanitize="false">Đề bài</button>
							<?php
						}
						?>
						</div>
						<div class="required-content">
						<?php
						if($task_data['required_content']!='') {
							$required_content = '<div class="copy-text">'.wp_format_content($task_data['required_content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
							?>
							<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-placement="bottom" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($required_content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
							<?php
						}
						?>
						</div>

						<div class="w-100 pt-1">
							<div class="file-download d-flex">
							<?php
							if(isset($default_data['file']['attachment_id'])) {
								$attachment_url = wp_get_attachment_url($default_data['file']['attachment_id']);
								if($attachment_url) {
								?>
								<a class="btn-shadow btn btn-sm btn-primary fw-bold me-1 mb-1" href="<?=esc_url($attachment_url)?>" target="_blank">File gốc</a>
								<?php
								}
							}
							if($task_data['file_id']!='') {
								$attachment_url = wp_get_attachment_url($task_data['file_id']);
								if($attachment_url) {
								?>
								<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1 mb-1" href="<?=esc_url($attachment_url)?>" target="_blank">File</a>
								<?php
								}
							}
							?>
							</div>
						</div>
					</div>
					<div class="thumbnail-image position-absolute w-100 h-100 start-0 top-0 border-top border-bottom border-dark">
						<?php
						if(has_post_thumbnail( $task_id )) {
							echo get_the_post_thumbnail( $task_id, 'full' );
						} else {
							?>
							<div class="thumbnail-title d-flex w-100 h-100 align-items-center text-center justify-content-center">
								<?=nl2br(esc_textarea(get_post_meta($task_id, '_thumbnail_title', true)))?>
							</div>
							<?php
						}
						?>
					</div>

					<div class="task-control position-absolute bottom-0 end-0 m-1 z-3">
						<div class="d-flex justify-content-end mt-2">
							<?php
							$processing_request_text = '<div class="copy-text">'.wp_format_content($task_data['processing_request_text']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
							?>
							<button type="button" class="btn-shadow py-1 px-2 rounded-1 border-0 bg-yellow text-red processing-request ms-1 fs-sm fw-bold <?php echo ($task_data['processing_request']!='on')?'d-none':''; ?>" data-bs-toggle="popover" data-bs-title="Yêu cầu xử lý" data-bs-content="<?=esc_attr($processing_request_text)?>" data-bs-html="true" data-bs-sanitize="false">YÊU CẦU XỬ LÝ</button>
							<?php if(current_user_can('edit_tasks')) { ?>
							<button class="task-data btn btn-sm btn-info ms-1 dashicons-before dashicons-info-outline" type="button" data-bs-toggle="modal" data-bs-target="#task-data" data-task="<?=$task_id?>" data-task-title="<?php echo esc_attr(get_the_title( $task_id )); ?>">
							</button>
							<?php } ?>
						</div>
						<?php if(current_user_can('edit_tasks')) { ?>
						<div class="d-flex justify-content-end mt-2">
							<button class="task-toggle btn btn-sm btn-danger ms-1" type="button" data-client="<?=$current_client->term_id?>" data-task="<?=$task_id?>" data-task-title="<?php echo esc_attr(get_the_title( $task_id )); ?>" title="<?php echo (in_array($task_id, $task_removed))?'Sử dụng':'Loại bỏ'; ?>"></button>

							<button class="task-hide btn btn-sm btn-danger text-yellow ms-1" type="button" data-client="<?=$current_client->term_id?>" data-task="<?=$task_id?>" data-task-title="<?php echo esc_attr(get_the_title( $task_id )); ?>" title="Ẩn/Hiện"></button>

							<a href="<?php echo get_edit_post_link( $task_id ); ?>" class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" target="blank" title="Sửa chi tiết"><span class="dashicons dashicons-edit-page"></span></a>
					
							<button type="button" class="btn btn-sm btn-danger btn-shadow text-yellow fw-bold ms-1" data-bs-toggle="modal" data-bs-target="#edit-task" data-client="<?=$current_client->term_id?>" data-task="<?=$task_id?>" data-task-title="<?php echo esc_attr(get_the_title( $task_id )); ?>"><span class="dashicons dashicons-edit" title="Sửa nhanh"></span></button>
						</div>
						<?php } ?>
					</div>
					
					<div class="task-control zalo-link position-absolute top-0 end-0 p-1 d-flex z-3">
					<?php if($task_data['zalo']) { ?>
						<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="<?=esc_url($task_data['zalo'])?>" target="_blank">Zalo</a>
					<?php } ?>
					<?php if($default_data['zalo']) { ?>
						<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="<?=esc_url($default_data['zalo'])?>" target="_blank">Zalo</a>
					<?php } ?>
					</div>

					<div class="task-control position-absolute start-0 bottom-0 p-1 z-3">
						<div class="d-flex">
							<?php
							if($default_data['url']) {
							?>
							<a class="btn btn-sm btn-primary btn-shadow fw-bold me-1 mt-2" href="<?=esc_url($default_data['url'])?>" target="_blank">Gốc</a>
							<?php
							}

							if($default_data['media_link']) {
								//$media_url = 'https://album686.com/folder/20251122-113643';
								$url_parse = parse_url($default_data['media_link']);
								if(isset($url_parse['path'])) {
									$folder_cat_slug = str_replace('/folder/', '', $url_parse['path']);
									?>
									<a class="media_url btn btn-sm btn-secondary btn-shadow fw-bold me-1 mt-2" href="<?=esc_url($default_data['media_link'])?>" target="_blank" data-host="<?=esc_attr($url_parse['host'])?>" data-slug="<?=esc_attr($folder_cat_slug)?>">Media</a>
									<?php
								}
							}
							
							if($default_data['drive']) {
								$folder_id = get_drive_folder_id_from_url($default_data['drive']);
								?>
								<a class="drive_url btn btn-sm btn-secondary btn-shadow fw-bold me-1 mt-2" href="<?=esc_url($default_data['drive'])?>" target="_blank" data-folder="<?=esc_attr($folder_id)?>">Drive</a>
								<?php
							}

							?>
						</div>
						<div class="d-flex">
							<?php
							if($default_data['pcpath']) {
								?>
								<a class="btn btn-sm btn-primary btn-shadow fw-bold me-1 mt-2" href="openfolder://open?path=<?=esc_attr($default_data['pcpath'])?>" target="_blank">Thư mục</a>
								<?php
							}
							?>
							<div class="pcpath">
							<?php
							if($task_data['pcpath']) {
								?>
								<a class="btn btn-sm btn-danger btn-shadow fw-bold me-1 mt-2" href="openfolder://open?path=<?=esc_attr($task_data['pcpath'])?>" target="_blank">Thư mục</a>
								<?php
							}
							?>
							</div>
						</div>
					</div>
				</div>
				<div class="task-info text-center px-1">
					<div class="task-title pt-3 mb-1 fs-5 text-green text-uppercase">
						<?php echo esc_html(get_the_title( $task_id )); ?>
					</div>
					<?php
					
					if($default_data['value']) {
						$phone_number = sanitize_phone_number($default_data['value']);
					?>
					<div class="task-value mb-1 d-flex justify-content-center align-items-center">
						<div class="btn-group btn-group-sm m-1">
							<span class="btn btn-primary user-select"><?=esc_html($default_data['value'])?></span>
							<?php if($phone_number!='') { ?>
							<a class="btn btn-warning d-flex align-items-center" href="<?=esc_url(zalo_chat_url($phone_number))?>" target="_blank">Zalo</a>
							<?php } ?>
						</div>
					</div>
					<?php
					}

					if($task_data['value']) {
						$phone_number = sanitize_phone_number($task_data['value']);
					?>
					<div class="task-value mb-1 d-flex justify-content-center align-items-center">
						<div class="btn-group btn-group-sm m-1">
							<span class="btn btn-danger user-select"><?=esc_html($task_data['value'])?></span>
							<?php if($phone_number!='') { ?>
							<a class="btn btn-warning d-flex align-items-center" href="<?=esc_url(zalo_chat_url($phone_number))?>" target="_blank">Zalo</a>
							<?php } ?>
						</div>
					</div>
					<?php
					}

					if($default_data['unit']) {
					?>
					<div class="task-unit mb-1">
						<div class="text-yellow fw-bold"><?php echo esc_html($default_data['unit']); ?></div>
					</div>
					<?php
					}

					if($task_data['unit']) {
					?>
					<div class="task-unit mb-1">
						<div class="text-red fw-bold"><?php echo esc_html($task_data['unit']); ?></div>
					</div>
					<?php
					}

					?>

					<div class="d-flex flex-wrap justify-content-center task-url mb-3">
						<?php
						if($task_data['url']) {
							?>
							<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url'])?>" target="_blank">Link 1</a>
							<?php
						}

						if($task_data['url2']) {
							?>
							<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url2'])?>" target="_blank">Link 2</a>
							<?php
						}

						if($task_data['url3']) {
							?>
							<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url3'])?>" target="_blank">Link 3</a>
							<?php
						}

						if($task_data['url4']) {
							?>
							<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url4'])?>" target="_blank">Link 4</a>
							<?php
						}

						if($task_data['url5']) {
							?>
							<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url5'])?>" target="_blank">Link 5</a>
							<?php
						}

						if($task_data['url6']) {
							?>
							<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url6'])?>" target="_blank">Link 6</a>
							<?php
						}

						if($task_data['url7']) {
							?>
							<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url7'])?>" target="_blank">Link 7</a>
							<?php
						}

						if($task_data['url8']) {
							?>
							<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url8'])?>" target="_blank">Link 8</a>
							<?php
						}

						if($task_data['url9']) {
							?>
							<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url9'])?>" target="_blank">Link 9</a>
							<?php
						}

						if($task_data['url10']) {
							?>
							<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url10'])?>" target="_blank">Link 10</a>
							<?php
						}

						?>
					</div>
				</div>
				<button type="button" class="arrange-item btn btn-sm btn-warning dashicons-before dashicons-arrow-up-alt position-absolute start-0 bottom-0 ms-1 mb-1" data-direction="start" data-id="<?=$task_id?>" title="Đẩy lên đầu"></button>
				<button type="button" class="arrange-item btn btn-sm btn-warning dashicons-before dashicons-arrow-down-alt position-absolute end-0 bottom-0 me-1 mb-1" data-direction="end" data-id="<?=$task_id?>" title="Đẩy xuống cuối"></button>
			</div>
		</div>
		<?php
	}

	public function update_task( \WP_REST_Request $request ) {
	
		$client = $request->has_param('client')?absint($request->get_param('client')):0;
		$task = $request->has_param('task')?absint($request->get_param('task')):0;

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$task_post = get_post($task);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$task_post || $task_post->post_type !== 'task') {
			return $this->error( 'rest_task_not_found', 'Nhà thầu không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$required_content = $request->has_param('required_content')?wp_kses_post($request->get_param('required_content')):'';
		$task_value = $request->has_param('task_value')?sanitize_text_field($request->get_param('task_value')):'';
		$task_unit = $request->has_param('task_unit')?sanitize_text_field($request->get_param('task_unit')):'';
		$task_zalo = $request->has_param('task_zalo')?sanitize_url($request->get_param('task_zalo')):'';
		$task_pcpath = $request->has_param('task_pcpath')?sanitize_pcpath(wp_unslash($request->get_param('task_pcpath'))):'';
		$task_url = $request->has_param('task_url')?sanitize_url($request->get_param('task_url')):'';
		$task_url2 = $request->has_param('task_url2')?sanitize_url($request->get_param('task_url2')):'';
		$task_url3 = $request->has_param('task_url3')?sanitize_url($request->get_param('task_url3')):'';
		$task_url4 = $request->has_param('task_url4')?sanitize_url($request->get_param('task_url4')):'';
		$task_url5 = $request->has_param('task_url5')?sanitize_url($request->get_param('task_url5')):'';
		$task_url6 = $request->has_param('task_url6')?sanitize_url($request->get_param('task_url6')):'';
		$task_url7 = $request->has_param('task_url7')?sanitize_url($request->get_param('task_url7')):'';
		$task_url8 = $request->has_param('task_url8')?sanitize_url($request->get_param('task_url8')):'';
		$task_url9 = $request->has_param('task_url9')?sanitize_url($request->get_param('task_url9')):'';
		$task_url10 = $request->has_param('task_url10')?sanitize_url($request->get_param('task_url10')):'';
		
		$task_file_id = $request->has_param('task_file_id')?absint($request->get_param('task_file_id')):0;
		
		$task_required_label = $request->has_param('task_required_label')?sanitize_text_field($request->get_param('task_required_label')):'';
		$task_required = $request->has_param('task_required')?sanitize_text_field($request->get_param('task_required')):'';
		$task_received_label = $request->has_param('task_received_label')?sanitize_text_field($request->get_param('task_received_label')):'';
		$task_received = $request->has_param('task_received')?sanitize_text_field($request->get_param('task_received')):'';
		$task_completed_label = $request->has_param('task_completed_label')?sanitize_text_field($request->get_param('task_completed_label')):'';
		$task_completed = $request->has_param('task_completed')?sanitize_text_field($request->get_param('task_completed')):'';
		$task_sent_label = $request->has_param('task_sent_label')?sanitize_text_field($request->get_param('task_sent_label')):'';
		$task_sent = $request->has_param('task_sent')?sanitize_text_field($request->get_param('task_sent')):'';

		$task_images = $request->has_param('task_images')?$request->get_param('task_images'):'';
		
		$data = $this->get_data($client);
		$task_data = $this->item_data_from_data($task, $data);

		$task_processing_request = $request->has_param('task_processing_request')?sanitize_text_field($request->get_param('task_processing_request')):$task_data['processing_request'];
		$processing_request_text = $request->has_param('processing_request_text')?wp_kses_post($request->get_param('processing_request_text')):$task_data['processing_request_text'];

		$response_data = [
			'msg' => ''
		];

		$new_task_data = [
			'required_content' => $required_content,
			'required_label' => $task_required_label,
			'required' => $task_required,
			'received_label' => $task_received_label,
			'received' => $task_received,
			'completed_label' => $task_completed_label,
			'completed' => $task_completed,
			'sent_label' => $task_sent_label,
			'sent' => $task_sent,
			'processing_request' => $task_processing_request,
			'processing_request_text' => $processing_request_text,
			'value' => $task_value,
			'unit' => $task_unit,
			'zalo' => $task_zalo,
			'pcpath' => wp_slash($task_pcpath),
			'url' => $task_url,
			'url2' => $task_url2,
			'url3' => $task_url3,
			'url4' => $task_url4,
			'url5' => $task_url5,
			'url6' => $task_url6,
			'url7' => $task_url7,
			'url8' => $task_url8,
			'url9' => $task_url9,
			'url10' => $task_url10,
			'images' => $task_images,
			'file_id' => ($task_file_id!=0)?$task_file_id:'',
		];

		if($new_task_data['file_id']=='' || $new_task_data['file_id']==0) {
			if(isset($task_data['file_id']) && $task_data['file_id']) wp_delete_attachment($task_data['file_id'], true);
		}

		$data[$task] = $new_task_data;

		$this->set_data($client, $data);

		$response_data['msg'] = '<p class="text-success">Đã lưu</p>';

		return $this->ok( $response_data );
	}

	public function get_task_info( \WP_REST_Request $request ) {

		$client = ($request->has_param('client'))?$request->get_param('client'):0;
		$task = ($request->has_param('task'))?$request->get_param('task'):0;

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$task_post = get_post($task);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$task_post || $task_post->post_type !== 'task') {
			return $this->error( 'rest_task_not_found', 'Nhà thầu không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$default_data = $this->get_default_data($task);

		$task_data = $this->get_task_data($task, $client);

		$response_data = [
			'required_content' => '',
			'info' => '',
			'zalo' => '',
			'pcpath' => '',
			'required' => '',
			'received' => '',
			'completed' => '',
			'sent' => '',
			'file' => '',
			'images' => '',
			'processing_request' => '',
			'processing_request_text' => '',
		];

		$response_data['zalo'] = ($task_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($task_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response_data['zalo'] .= ($default_data['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default_data['zalo']).'" target="_blank">Zalo</a>':'';

		if($task_data['pcpath']) {
			$response_data['pcpath'] = '<a class="btn btn-sm btn-danger btn-shadow fw-bold me-1 mt-2" href="openfolder://open?path='.esc_attr($task_data['pcpath']).'" target="_blank">Thư mục</a>';
		}
		
		if(isset($default_data['file']['attachment_id'])) {
			$response_data['file'] = '<a class="btn-shadow btn btn-sm btn-primary fw-bold me-1" href="'.esc_url(wp_get_attachment_url($default_data['file']['attachment_id'])).'" target="_blank">File gốc</a>';
		}

		if($task_data['file_id']) {
			$response_data['file'] .= '<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="'.esc_url(wp_get_attachment_url($task_data['file_id'])).'" target="_blank">File</a>';
		}
		
		$response_data['required'] = (isset($task_data['required']) && $task_data['required']!='')?'<div class="bg-danger" title="'.esc_attr($task_data['required_label']).'">'.esc_html(date('d/m', strtotime($task_data['required']))).'</div>':'';
		$response_data['received'] = (isset($task_data['received']) && $task_data['received']!='')?'<div class="bg-danger" title="'.esc_attr($task_data['received_label']).'">'.esc_html(date('d/m', strtotime($task_data['received']))).'</div>':'';
		$response_data['completed'] = (isset($task_data['completed']) && $task_data['completed']!='')?'<div class="bg-danger" title="'.esc_attr($task_data['completed_label']).'">'.esc_html(date('d/m', strtotime($task_data['completed']))).'</div>':'';
		$response_data['sent'] = (isset($task_data['sent']) && $task_data['sent']!='')?'<div class="bg-danger" title="'.esc_attr($task_data['sent_label']).'">'.esc_html(date('d/m', strtotime($task_data['sent']))).'</div>':'';

		$response_data['processing_request'] = $task_data['processing_request'];

		$response_data['processing_request_text'] = '<div class="copy-text">'.wp_format_content($task_data['processing_request_text']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';

		ob_start();
		
		if($task_data['required_content']!='') {
			$required_content = '<div class="copy-text">'.wp_format_content($task_data['required_content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-placement="bottom" data-bs-content="<?=esc_attr($required_content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response_data['required_content'] = ob_get_clean();

		if($task_data['images']) {
			ob_start();
			foreach ($task_data['images'] as $index => $attachment_id) {
				$full_src = wp_get_attachment_image_src( $attachment_id, 'full' );
				?>
				<a class="<?php echo ($index>0)?'d-none':'d-block w-100 h-100'; ?>" href="<?php echo esc_url($full_src[0]); ?>" data-pswp-width="<?=absint($full_src[1])?>" data-pswp-height="<?=absint($full_src[2])?>">
					<?php if($index==0) echo wp_get_attachment_image( $attachment_id, 'large', false, ['class'=>'object-fit-cover w-100 h-100'] ); ?>
				</a>
				<?php
			}
			$response_data['images'] = trim(ob_get_clean());
		}

		ob_start();
		?>
		<div class="task-title pt-3 mb-1 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $task )); ?>
		</div>
		<?php
		if($default_data['value']) {
			$phone_number = sanitize_phone_number($default_data['value']);
		?>
		<div class="task-value mb-1 d-flex justify-content-center align-items-center">
			<div class="btn-group btn-group-sm m-1">
				<span class="btn btn-primary user-select"><?=esc_html($default_data['value'])?></span>
				<?php if($phone_number!='') { ?>
				<a class="btn btn-warning d-flex align-items-center" href="<?=esc_url(zalo_chat_url($phone_number))?>" target="_blank">Zalo</a>
				<?php } ?>
			</div>
		</div>
		<?php
		}

		if($task_data['value']) {
			$phone_number = sanitize_phone_number($task_data['value']);
		?>
		<div class="task-value mb-1 d-flex justify-content-center align-items-center">
			<div class="btn-group btn-group-sm m-1">
				<span class="btn btn-danger user-select"><?=esc_html($task_data['value'])?></span>
				<?php if($phone_number!='') { ?>
				<a class="btn btn-warning d-flex align-items-center" href="<?=esc_url(zalo_chat_url($phone_number))?>" target="_blank">Zalo</a>
				<?php } ?>
			</div>
		</div>
		<?php
		}

		if($default_data['unit']) {
		?>
		<div class="task-unit mb-1">
			<div class="text-yellow fw-bold"><?php echo esc_html($default_data['unit']); ?></div>
		</div>
		<?php
		}

		if($task_data['unit']) {
		?>
		<div class="task-unit mb-1">
			<div class="text-red fw-bold"><?php echo esc_html($task_data['unit']); ?></div>
		</div>
		<?php
		}
		?>
		<div class="d-flex flex-wrap justify-content-center task-url mb-3">
			<?php
			if($task_data['url']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url'])?>" target="_blank">Link 1</a>
				<?php
			}

			if($task_data['url2']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url2'])?>" target="_blank">Link 2</a>
				<?php
			}

			if($task_data['url3']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url3'])?>" target="_blank">Link 3</a>
				<?php
			}

			if($task_data['url4']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url4'])?>" target="_blank">Link 4</a>
				<?php
			}

			if($task_data['url5']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url5'])?>" target="_blank">Link 5</a>
				<?php
			}

			if($task_data['url6']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url6'])?>" target="_blank">Link 6</a>
				<?php
			}

			if($task_data['url7']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url7'])?>" target="_blank">Link 7</a>
				<?php
			}

			if($task_data['url8']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url8'])?>" target="_blank">Link 8</a>
				<?php
			}

			if($task_data['url9']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url9'])?>" target="_blank">Link 9</a>
				<?php
			}

			if($task_data['url10']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($task_data['url10'])?>" target="_blank">Link 10</a>
				<?php
			}
			?>
		</div>
		<?php
		$response_data['info'] = ob_get_clean();
		
		// 4. Trả về kết quả thành công chuẩn RESTful JSON
		return $this->ok( $response_data );
	}

	public function get_edit_form( \WP_REST_Request $request ) {
		$client = ($request->has_param('client'))?$request->get_param('client'):0;
		$task = ($request->has_param('task'))?$request->get_param('task'):0;

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$task_post = get_post($task);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$task_post || $task_post->post_type !== 'task') {
			return $this->error( 'rest_task_not_found', 'Nhà thầu không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$task_data = $this->get_task_data($task, $client);

		$file_url = (isset($task_data['file_id']) && $task_data['file_id']!='')?wp_get_attachment_url($task_data['file_id']):'';

		ob_start();
		?>
		<form id="frm-edit-task" method="POST" action="" enctype="multipart/form-data">
			<input type="hidden" id="client" name="client" value="<?=$client?>">
			<input type="hidden" id="task" name="task" value="<?=$task?>">
			<div class="row">
				<div class="col-lg-7">
					<div class="h-100">
						<?php if(current_user_can('manage_options')) { ?>
						<div class="mb-3 sticky-top">
							<div class="form-check form-switch mb-2">
								<input class="form-check-input" type="checkbox" role="switch" id="switch-processing-request" name="task_processing_request" <?php checked( $task_data['processing_request'], 'on' ); ?>>
								<label class="form-check-label" for="switch-processing-request">YÊU CẦU XỬ LÝ ?</label>
							</div>
							<?php
							$settings = [
								'media_buttons' => false,
								'teeny'         => false,
								'quicktags'     => false,
								'editor_height' => '560',
								'tinymce'       => [
									'toolbar1' => 'bold,italic,underline,alignleft,aligncenter,alignright,alignjustify,link,unlink,bullist,numlist,fullscreen',
									'toolbar2' => 'fontsizeselect,forecolor,pastetext,removeformat,charmap',
									'content_style' => 'body { font-family: Arial, Helvetica, sans-serif; font-size: 16px; }',
									'fontsize_formats' => "8px 10px 12px 14px 16px 18px 20px 22px 24px 26px 28px 30px 32px 34px 36px 38px 40px 48px"
								]
							];
							wp_editor( $task_data['processing_request_text'], 'processing_request_text', $settings);
							?>
							<input type="hidden" id="processing_request_text_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
						<?php } else {
						?>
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
							wp_editor( $task_data['required_content'], 'required_content', $settings);
							?>
							<input type="hidden" id="required_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
						<?php
						} ?>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($task_data['required_label']!='')?esc_html($task_data['required_label']):''; ?>" name="task_required_label" id="task_required_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo ($task_data['required']!='')?esc_html(date('Y-m-d', strtotime($task_data['required']))):''; ?>" name="task_required" id="task_required">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($task_data['received_label']!='')?esc_html($task_data['received_label']):''; ?>" name="task_received_label" id="task_received_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo ($task_data['received']!='')?esc_html(date('Y-m-d', strtotime($task_data['received']))):''; ?>" name="task_received" id="task_received">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($task_data['completed_label']!='')?esc_html($task_data['completed_label']):''; ?>" name="task_completed_label" id="task_completed_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo ($task_data['completed']!='')?esc_html(date('Y-m-d', strtotime($task_data['completed']))):''; ?>" name="task_completed" id="task_completed">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($task_data['sent_label']!='')?esc_html($task_data['sent_label']):''; ?>" name="task_sent_label" id="task_sent_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo ($task_data['sent']!='')?esc_html(date('Y-m-d', strtotime($task_data['sent']))):''; ?>" name="task_sent" id="task_sent">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại
								<input type="text" id="task_value" name="task_value" class="form-control" value="<?php echo esc_attr($task_data['value']); ?>">
							</div>
							<div class="mb-3">
								Ghi chú
								<input type="text" id="task_unit" name="task_unit" class="form-control" value="<?php echo esc_attr($task_data['unit']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo
								<input type="text" id="task_zalo" name="task_zalo" class="form-control" value="<?php echo esc_attr($task_data['zalo']); ?>">
							</div>
							<div class="mb-3">
								Thư mục
								<input type="text" id="task_pcpath" name="task_pcpath" class="form-control" value="<?php echo esc_attr($task_data['pcpath']); ?>">
							</div>
							<div class="mb-3">
								Link 1
								<input type="text" id="task_url" name="task_url" class="form-control" value="<?php echo ($task_data['url'])?esc_url($task_data['url']):''; ?>">
							</div>
							<div class="mb-3">
								Link 2
								<input type="text" id="task_url2" name="task_url2" class="form-control" value="<?php echo ($task_data['url2'])?esc_url($task_data['url2']):''; ?>">
							</div>
							<div class="mb-3">
								Link 3
								<input type="text" id="task_url3" name="task_url3" class="form-control" value="<?php echo ($task_data['url3'])?esc_url($task_data['url3']):''; ?>">
							</div>
							<div class="mb-3">
								Link 4
								<input type="text" id="task_url4" name="task_url4" class="form-control" value="<?php echo ($task_data['url4'])?esc_url($task_data['url4']):''; ?>">
							</div>
							<div class="mb-3">
								Link 5
								<input type="text" id="task_url5" name="task_url5" class="form-control" value="<?php echo ($task_data['url5'])?esc_url($task_data['url5']):''; ?>">
							</div>
							<div class="mb-3">
								Link 6
								<input type="text" id="task_url6" name="task_url6" class="form-control" value="<?php echo ($task_data['url6'])?esc_url($task_data['url6']):''; ?>">
							</div>
							<div class="mb-3">
								Link 7
								<input type="text" id="task_url7" name="task_url7" class="form-control" value="<?php echo ($task_data['url7'])?esc_url($task_data['url7']):''; ?>">
							</div>
							<div class="mb-3">
								Link 8
								<input type="text" id="task_url8" name="task_url8" class="form-control" value="<?php echo ($task_data['url8'])?esc_url($task_data['url8']):''; ?>">
							</div>
							<div class="mb-3">
								Link 9
								<input type="text" id="task_url9" name="task_url9" class="form-control" value="<?php echo ($task_data['url9'])?esc_url($task_data['url9']):''; ?>">
							</div>
							<div class="mb-3">
								Link 10
								<input type="text" id="task_url10" name="task_url10" class="form-control" value="<?php echo ($task_data['url10'])?esc_url($task_data['url10']):''; ?>">
							</div>
						</div>
					</div>
				</div>
				<?php if(current_user_can('manage_options')) { ?>
				<div class="mb-3">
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
					wp_editor( $task_data['required_content'], 'required_content', $settings);
					?>
					<input type="hidden" id="required_content_settings" value="<?=esc_attr(json_encode($settings))?>">
				</div>
				<?php } ?>
				<div class="mb-3">
					Slice ảnh
					<div class="upload_images_wrap border p-1">
						<div class="upload_images d-flex flex-wrap">
						<?php
						if($task_data['images']) {
							foreach ($task_data['images'] as $attachment_id) {
								?>
								<div class="upload_image border m-1 position-relative">
									<input type="hidden" class="upload_image_input" data-name="task_images[]" name="task_images[]" value="<?=absint($attachment_id)?>">
									<div class="upload_image_preview">
									<?php echo wp_get_attachment_image( $attachment_id, 'thumbnail' ); ?>
									</div>
									<a href="javascript:void(0);" class="upload_image_remove text-red position-absolute top-0 end-0"><span class="dashicons dashicons-dismiss"></span></a>
								</div>
								<?php
							}
						}
						?>
						</div>
						<div class="upload_image border m-1 position-relative upload_image_template d-none">
							<input type="hidden" class="upload_image_input" data-name="task_images[]" value="">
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
								<input type="hidden" id="task_file_id" name="task_file_id" value="<?=esc_attr($task_data['file_id'])?>">
								<div class="input-group input-group-sm">
									<div class="form-control text-truncate">
										<?php
										if($file_url) {
											echo esc_html(basename($file_url));
										}
										?>	
									</div>
									<button class="btn btn-sm btn-warning" id="task_remove_file" type="button" <?php disabled( '', $file_url, true ); ?>>Xóa file</button>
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
						<label class="col d-block ps-5" for="task_file">
							<div class="input-group input-group-sm">
								<div class="form-control text-nowrap text-truncate">Chọn file cần tải lên</div>
								<span class="btn btn-primary">Bấm tải lên</span>
							</div>
							<div style="width: 0;height: 0;overflow: hidden;">
								<input type="file" id="task_file" name="task_file" class="form-control">
							</div>
						</label>
					</div>
				</div>
			</div>
			<div id="edit-task-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-task-submit">Lưu lại</button>
			</div>
			
		</form>
		<?php
		$form_html = ob_get_clean();

		// 4. Trả về kết quả thành công chuẩn RESTful JSON
		return $this->ok( [
					'form' => $form_html
				] );
	}

	public function get_default_data($task) {
		return [
			'content' => fw_get_db_post_option($task, 'task_content'),
			'content_voice' => fw_get_db_post_option($task, 'task_content_voice'),
			'value' => fw_get_db_post_option($task, 'task_value'),
			'unit' => fw_get_db_post_option($task, 'task_unit'),
			'zalo' => fw_get_db_post_option($task, 'task_zalo'),
			'url' => fw_get_db_post_option($task, 'task_url'),
			'file' => fw_get_db_post_option($task, 'task_file'),
			'media_link' => fw_get_db_post_option($task, 'task_media_link'),
			'drive' => fw_get_db_post_option($task, 'task_drive'),
			//'profile' => fw_get_db_post_option($task, 'task_profile'),
			//'sample' => fw_get_db_post_option($task, 'task_sample'),
			//'contract' => fw_get_db_post_option($task, 'task_contract'),
			'pcpath' => fw_get_db_post_option($task, 'task_pcpath'),
		];
	}

	public function get_data($client) {
		$data = get_term_meta($client, 'task', true);
		if(!is_array($data)) $data = [];
		return $data;
	}

	public function set_data($client, $data) {
		return update_term_meta( $client, 'task', $data );
	}

	public function get_task_data($task, $client) {
		$data = $this->get_data($client);
		return $this->item_data_from_data($task, $data);
	}

	public function edit_modal() {
		$this->modal( 'edit-task', [ 'static' => true, 'dialog' => 'modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable' ] );
		$this->modal( 'task-data', [ 'body' => 'Đang tải...' ] );
	}

}
