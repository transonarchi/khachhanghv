<?php
/**
 * Module "concept" (chuyển từ shortcode Unyson [concept]). Khai báo trong modules/concept/module.php.
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Concept_Module extends \HomeViet\Modules\View_Module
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
		'url0'=>'',
		'note'=>'',
		'zalo'=>'',
		'file_id'=>'',
		'images'=>'',
	];


	public function rest_api_init() {
		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_concept_data' ], [ 'id' => $this->arg_id() ] );

		$this->route( 'attachment-delete', WP_REST_Server::DELETABLE, [ $this, 'attachment_delete' ], [ 'attachment' => $this->arg_id() ] );

		$this->route( 'edit-form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [
			'cstyle' => $this->arg_id(),
			'concept' => $this->arg_id(),
		] );

		$this->route( 'get-info', WP_REST_Server::READABLE, [ $this, 'get_info' ], [
			'cstyle' => $this->arg_id(),
			'concept' => $this->arg_id(),
		] );

		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_concept' ] );

		$this->route( 'check_uploaded_chunks', WP_REST_Server::CREATABLE, [ $this, 'check_uploaded_chunks' ] );

		$this->route( 'chunk_upload', WP_REST_Server::CREATABLE, [ $this, 'chunk_upload' ] );

		$this->route( 'toggle-show', WP_REST_Server::CREATABLE, [ $this, 'concept_toggle_show' ], [
			'cstyle' => $this->arg_id(),
			'concept' => $this->arg_id(),
		] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'concept_toggle' ], [
			'cstyle' => $this->arg_id(),
			'concept' => $this->arg_id(),
		] );

		$this->route( 'sort', WP_REST_Server::CREATABLE, [ $this, 'sort' ], [ 'ids' => $this->arg_ids() ] );

		$this->route( 'arrange-item', 'POST', [ $this, 'arrange_item' ], [
			'id' => $this->arg_id(),
			'ids' => $this->arg_ids(),
			'direction' => $this->arg_direction(),
		] );
	}

	
	
	public function attachment_delete(\WP_REST_Request $request) {
		$option = $request->has_param('option')?sanitize_key($request->get_param('option')):'';
		$cstyle = $request->has_param('cstyle')?absint($request->get_param('cstyle')):0;
		$concept = $request->has_param('concept')?absint($request->get_param('concept')):0;
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['file_id', 'images'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$cstyle_term = get_term_by( 'term_id', $cstyle, 'cstyle' );
		$concept_post = get_post($concept);

		if ($cstyle_term === false) {
			return $this->error( 'rest_cstyle_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$concept_post || $concept_post->post_type !== 'concept') {
			return $this->error( 'rest_concept_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$attachment_id) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$data = $this->get_data($cstyle);
		$concept_data = $this->item_data_from_data($concept, $data);

		// Chỉ xóa tệp đang thuộc đúng phần tử này, tránh xóa nhầm tệp bất kỳ trong Media
		if (!$this->attachment_in_item($attachment_id, $concept_data, $option)) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không thuộc phần tử này hoặc đã bị xóa trước đó.', 404 );
		}

		$deleted = wp_delete_attachment( $attachment_id, true );

		if ($option=='images') {
			$images = $concept_data['images'];
			$key = array_search($attachment_id, $images);
			if ($key !== false) {
				unset($images[$key]);
			}
			$concept_data[$option] = array_values($images);
		} else {
			$concept_data[$option] = '';
		}

		$data[$concept] = $concept_data;
		
		$this->set_data($cstyle, $data);

		return $this->ok( $deleted );
	}

	public function fetch_concept_data(\WP_REST_Request $request) {
		$id = ($request->has_param('id'))?absint($request->get_param('id')):0;

		if (!$id) {
			return $this->error( 'rest_concept_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$concept = get_post($id);

		if (!$concept || $concept->post_type !== 'concept') {
			return $this->error( 'rest_concept_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$cstyles = get_terms([
			'taxonomy' => 'cstyle',
			'hide_empty' => false,
		]);
		
		$has_data = false;

		ob_start();
		echo '<table class="concept-data table table-striped table-hover table-bordered">';
		foreach ($cstyles as $cstyle) {
			$concept_data = $this->get_concept_data($id, $cstyle->term_id);

			// 'url0'=>'',
			// 'zalo'=>'',
			// 'file_id'=>'',
			// 'images'=>'',

			if(
				empty($concept_data['zalo']) && 
				empty($concept_data['url0']) && 
				empty($concept_data['images']) &&
				!($concept_data['file_id']>0)
			) {
				continue;
			}

			$has_data = true;
			?>
			<tr class="table-dark">
				<td colspan="2"><h6 class="text-uppercase fw-bold p-0 m-0"><?=esc_html($cstyle->name)?></h6></td>
			</tr>
			<tr>
				<td width="150">Link nhóm zalo:</td>
				<td><a href="<?=esc_url($concept_data['zalo'])?>" target="_blank"><?=esc_url($concept_data['zalo'])?></a></td>
			</tr>
			<tr>
				<td>Link media:</td>
				<td><a href="<?=esc_url($concept_data['url0'])?>" target="_blank"><?=esc_url($concept_data['url0'])?></a></td>
			</tr>
			<?php
			if($concept_data['images']!='') {
				foreach ($concept_data['images'] as $key => $attachment_id) {
					$attachment_url = wp_get_attachment_url($attachment_id);
					$basename = ($attachment_url!='') ? basename($attachment_url) : '-';
					?>
					<tr>
						<?php
						if($key==0) {
							?>
							<td rowspan="<?=count($concept_data['images'])?>" class="align-middle">Các ảnh:</td>
							<?php
						}
						?>
						
						<td>
							<div class="attachment-wrap attachment-wrap-<?=$attachment_id?>">
								<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
								<button type="button" data-cstyle="<?=$cstyle->term_id?>" data-option="images" data-concept="<?=$id?>" data-attachment="<?=$attachment_id?>" data-basename="<?=esc_attr($basename)?>" class="concept-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($concept_data['file_id']>0) {
					$attachment_url = wp_get_attachment_url($concept_data['file_id']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$concept_data['file_id']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-cstyle="<?=$cstyle->term_id?>" data-option="file_id" data-concept="<?=$id?>" data-attachment="<?=$concept_data['file_id']?>" data-basename="<?=esc_attr($basename)?>" class="concept-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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

	public function concept_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'concept_removed', [ 'param' => 'cstyle', 'taxonomy' => 'cstyle', 'error' => 'rest_cstyle_not_found' ] );
	}

	public function concept_toggle_show( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'concept_show', [ 'param' => 'cstyle', 'taxonomy' => 'cstyle', 'error' => 'rest_cstyle_not_found' ] );
	}

	public function get_info(\WP_REST_Request $request) {
		$cstyle = $request->has_param('cstyle')?absint($request->get_param('cstyle')):0;
		$concept = $request->has_param('concept')?absint($request->get_param('concept')):0;

		$cstyle_term = get_term_by( 'term_id', $cstyle, 'cstyle' );
		$concept_post = get_post($concept);
		
		if ($cstyle_term === false) {
			return $this->error( 'rest_cstyle_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$concept_post || $concept_post->post_type !== 'concept') {
			return $this->error( 'rest_concept_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response = [
			'content' => '',
			'info' => '',
			'zalo' => '',
			'proc1' => '',
			'proc2' => '',
			'proc3' => '',
			'proc4' => '',
			'url0' => '',
			'file_id' => '',
			'images' => '',
		];
		
		$default_data = $this->get_default_data($concept);

		$concept_data = $this->get_concept_data($concept, $cstyle);

		$response['zalo'] = ($concept_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($concept_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response['zalo'] .= ($default_data['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default_data['zalo']).'" target="_blank">Zalo</a>':'';

		$response['file'] = ($concept_data['file_id'])?'<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="'.esc_url(wp_get_attachment_url($concept_data['file_id'])).'" target="_blank">TẢI FILE</a>':'';
		
		$response['proc1'] = (isset($concept_data['proc1']) && $concept_data['proc1']!='')?'<div class="bg-danger" title="'.esc_attr($concept_data['proc1_label']).'">'.esc_html(date('d/m', strtotime($concept_data['proc1']))).'</div>':'';
		$response['proc2'] = (isset($concept_data['proc2']) && $concept_data['proc2']!='')?'<div class="bg-danger" title="'.esc_attr($concept_data['proc2_label']).'">'.esc_html(date('d/m', strtotime($concept_data['proc2']))).'</div>':'';
		$response['proc3'] = (isset($concept_data['proc3']) && $concept_data['proc3']!='')?'<div class="bg-danger" title="'.esc_attr($concept_data['proc3_label']).'">'.esc_html(date('d/m', strtotime($concept_data['proc3']))).'</div>':'';
		$response['proc4'] = (isset($concept_data['proc4']) && $concept_data['proc4']!='')?'<div class="bg-danger" title="'.esc_attr($concept_data['proc4_label']).'">'.esc_html(date('d/m', strtotime($concept_data['proc4']))).'</div>':'';

		if($concept_data['url0']) {
			ob_start();
			$url_parse = parse_url($concept_data['url0']);
			if(isset($url_parse['path'])) {
				$folder_cat_slug = str_replace('/folder/', '', $url_parse['path']);
				?>
				<a class="media_url media_url_specific btn btn-sm btn-secondary btn-shadow fw-bold mt-2 me-1" href="<?=esc_url($concept_data['url0'])?>" data-slug="<?=esc_attr($folder_cat_slug)?>" data-host="<?=esc_attr($url_parse['host'])?>" target="_blank">Media</a>
				<?php
			}
			$response['url0'] = ob_get_clean();
		}

		ob_start();
		
		if($concept_data['content']!='') {
			$content = '<div class="copy-text">'.wp_format_content($concept_data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response['content'] = ob_get_clean();

		ob_start();
		?>
		<div class="concept-title pt-3 mb-1 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $concept )); ?>
		</div>
		<?php
		if($default_data['note']) {
			$phone_number_2 = sanitize_phone_number($default_data['note']);
			?>
			<div class="concept-note mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-yellow fw-bold"><?php echo esc_html($default_data['note']); ?></span>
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

		if($concept_data['note']) {

			$phone_number_2 = sanitize_phone_number($concept_data['note']);
			?>
			<div class="concept-note mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($concept_data['note']); ?></span>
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
		
		$response['info'] = ob_get_clean();

		if($concept_data['images']) {
			ob_start();
			$index = 0;
			foreach ($concept_data['images'] as $attachment_id) {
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
		
		return $this->ok( $response );
	}

	public function update_concept(\WP_REST_Request $request) {
		$cstyle = $request->has_param('cstyle')?absint($request->get_param('cstyle')):0;
		$concept = $request->has_param('concept')?absint($request->get_param('concept')):0;

		$cstyle_term = get_term_by( 'term_id', $cstyle, 'cstyle' );
		$concept_post = get_post($concept);
		
		if ($cstyle_term === false) {
			return $this->error( 'rest_cstyle_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$concept_post || $concept_post->post_type !== 'concept') {
			return $this->error( 'rest_concept_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$concept_content = $request->has_param('concept_content')?wp_kses_post($request->get_param('concept_content')):'';
		$concept_note = $request->has_param('concept_note')?sanitize_text_field($request->get_param('concept_note')):'';
		$concept_zalo = $request->has_param('concept_zalo')?sanitize_text_field($request->get_param('concept_zalo')):'';
		$concept_url0 = $request->has_param('concept_url0')?sanitize_url($request->get_param('concept_url0')):'';
		$concept_file_id = $request->has_param('concept_file_id')?absint($request->get_param('concept_file_id')):'';
		$concept_proc1_label = $request->has_param('concept_proc1_label')?sanitize_text_field($request->get_param('concept_proc1_label')):'';
		$concept_proc1 = $request->has_param('concept_proc1')?sanitize_text_field($request->get_param('concept_proc1')):'';
		$concept_proc2_label = $request->has_param('concept_proc2_label')?sanitize_text_field($request->get_param('concept_proc2_label')):'';
		$concept_proc2 = $request->has_param('concept_proc2')?sanitize_text_field($request->get_param('concept_proc2')):'';
		$concept_proc3_label = $request->has_param('concept_proc3_label')?sanitize_text_field($request->get_param('concept_proc3_label')):'';
		$concept_proc3 = $request->has_param('concept_proc3')?sanitize_text_field($request->get_param('concept_proc3')):'';
		$concept_proc4_label = $request->has_param('concept_proc4_label')?sanitize_text_field($request->get_param('concept_proc4_label')):'';
		$concept_proc4 = $request->has_param('concept_proc4')?sanitize_text_field($request->get_param('concept_proc4')):'';
		$images = $request->has_param('concept_images')?$request->get_param('concept_images'):'';
		if(!empty($images)) $images = array_map('absint', $images);

		$data = $this->get_data($cstyle);
		$concept_data = $this->item_data_from_data($concept, $data);

		$new_concept_data = [
			'content' => $concept_content,
			'proc1_label' => $concept_proc1_label,
			'proc1' => $concept_proc1,
			'proc2_label' => $concept_proc2_label,
			'proc2' => $concept_proc2,
			'proc3_label' => $concept_proc3_label,
			'proc3' => $concept_proc3,
			'proc4_label' => $concept_proc4_label,
			'proc4' => $concept_proc4,
			'url0' => $concept_url0,
			'note' => $concept_note,
			'zalo' => $concept_zalo,
			'file_id' => ($concept_file_id!=0)?$concept_file_id:'',
			'images' => $images,
		];

		if($new_concept_data['file_id']=='' || $new_concept_data['file_id']==0) {
			if(isset($concept_data['file_id']) && $concept_data['file_id']) wp_delete_attachment($concept_data['file_id'], true);
		}

		$data[$concept] = $new_concept_data;

		$this->set_data($cstyle, $data);

		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}

	public function chunk_upload(\WP_REST_Request $request) {
		$response = [
			'completed' => false,
			'file_id' => '',
			'url' => '',
			'filename' => '',
			'msg' => ''
		];

		$cstyle = $request->has_param('cstyle')?absint($request->get_param('cstyle')):0;
		$concept = $request->has_param('concept')?absint($request->get_param('concept')):0;

		$cstyle_term = get_term_by( 'term_id', $cstyle, 'cstyle' );
		$concept_post = get_post($concept);
		
		if ($cstyle_term === false) {
			return $this->error( 'rest_cstyle_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$concept_post || $concept_post->post_type !== 'concept') {
			return $this->error( 'rest_concept_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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
				$data = $this->get_data($cstyle);
				$concept_data = $this->item_data_from_data($concept, $data);

				if($concept_data['file_id']) wp_delete_attachment($concept_data['file_id'], true);

				$concept_data['file_id'] = $attach_id;

				$data[$concept] = $concept_data;

				$this->set_data($cstyle, $data);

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

	public function get_edit_form(\WP_REST_Request $request) {
		$cstyle = $request->has_param('cstyle')?absint($request->get_param('cstyle')):0;
		$concept = $request->has_param('concept')?absint($request->get_param('concept')):0;

		$cstyle_term = get_term_by( 'term_id', $cstyle, 'cstyle' );
		$concept_post = get_post($concept);
		
		if ($cstyle_term === false) {
			return $this->error( 'rest_cstyle_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$concept_post || $concept_post->post_type !== 'concept') {
			return $this->error( 'rest_concept_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$concept_data = $this->get_concept_data($concept, $cstyle);

		$file_url = (isset($concept_data['file_id']) && $concept_data['file_id']!='')?wp_get_attachment_url($concept_data['file_id']):'';

		ob_start();
		?>
		<form id="frm-edit-concept" method="POST" action="" enctype="multipart/form-data">
			<input type="hidden" id="cstyle" name="cstyle" value="<?=$cstyle?>">
			<input type="hidden" id="concept" name="concept" value="<?=$concept?>">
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
							wp_editor( $concept_data['content'], 'concept_content', $settings);
							?>
							<input type="hidden" id="concept_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="mb-3 sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($concept_data['proc1_label']!='')?esc_html($concept_data['proc1_label']):''; ?>" name="concept_proc1_label" id="concept_proc1_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo ($concept_data['proc1']!='')?esc_html(date('Y-m-d', strtotime($concept_data['proc1']))):''; ?>" name="concept_proc1" id="concept_proc1">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($concept_data['proc2_label']!='')?esc_html($concept_data['proc2_label']):''; ?>" name="concept_proc2_label" id="concept_proc2_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo ($concept_data['proc2']!='')?esc_html(date('Y-m-d', strtotime($concept_data['proc2']))):''; ?>" name="concept_proc2" id="concept_proc2">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($concept_data['proc3_label']!='')?esc_html($concept_data['proc3_label']):''; ?>" name="concept_proc3_label" id="concept_proc3_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo ($concept_data['proc3']!='')?esc_html(date('Y-m-d', strtotime($concept_data['proc3']))):''; ?>" name="concept_proc3" id="concept_proc3">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($concept_data['proc4_label']!='')?esc_html($concept_data['proc4_label']):''; ?>" name="concept_proc4_label" id="concept_proc4_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo ($concept_data['proc4']!='')?esc_html(date('Y-m-d', strtotime($concept_data['proc4']))):''; ?>" name="concept_proc4" id="concept_proc4">
							</div>
							<div class="mb-3">
								Người kết nối
								<input type="text" id="concept_note" name="concept_note" class="form-control" value="<?php echo esc_attr($concept_data['note']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo
								<input type="text" id="concept_zalo" name="concept_zalo" class="form-control" value="<?php echo esc_attr($concept_data['zalo']); ?>">
							</div>
							<div class="mb-3">
								Link media
								<input type="text" id="concept_url0" name="concept_url0" class="form-control" value="<?php echo ($concept_data['url0'])?esc_url($concept_data['url0']):''; ?>">
							</div>
						</div>
					</div>
				</div>
				<div class="mb-3">
					Slice ảnh
					<div class="upload_images_wrap border p-1">
						<div class="upload_images d-flex flex-wrap">
						<?php
						if($concept_data['images']) {
							foreach ($concept_data['images'] as $attachment_id) {
								?>
								<div class="upload_image border m-1 position-relative">
									<input type="hidden" class="upload_image_input" data-name="concept_images[]" name="concept_images[]" value="<?=absint($attachment_id)?>">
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
							<input type="hidden" class="upload_image_input" data-name="concept_images[]" value="">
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
								<input type="hidden" id="concept_file_id" name="concept_file_id" value="<?=esc_attr($concept_data['file_id'])?>">
								<div class="input-group input-group-sm">
									<div class="form-control text-truncate">
										<?php
										if($file_url) {
											echo esc_html(basename($file_url));
										}
										?>	
									</div>
									<button class="btn btn-sm btn-warning" id="concept_remove_file" type="button" <?php disabled( '', $file_url, true ); ?>>Xóa file</button>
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
						<label class="col d-block ps-5" for="concept_file">
							<div class="input-group input-group-sm">
								<div class="form-control text-nowrap text-truncate">Chọn file cần tải lên</div>
								<span class="btn btn-primary">Bấm tải lên</span>
							</div>
							<div style="width: 0;height: 0;overflow: hidden;">
								<input type="file" id="concept_file" name="concept_file" class="form-control">
							</div>
						</label>
					</div>
				</div>
			</div>
			<div id="edit-concept-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-concept-submit">Lưu lại</button>
			</div>
		</form>
		<?php
		$form = ob_get_clean();

		return $this->ok( [
					'form' => $form
				] );
	}

	public function get_default_data($concept) {
		return [
			'content' => fw_get_db_post_option($concept, 'concept_content'),
			'content_voice' => fw_get_db_post_option($concept, 'concept_content_voice'),
			'note' => fw_get_db_post_option($concept, 'concept_note'),
			'zalo' => fw_get_db_post_option($concept, 'concept_zalo'),
			'url' => fw_get_db_post_option($concept, 'concept_url'),
			'pcpath' => fw_get_db_post_option($concept, 'concept_pcpath'),
		];
	}

	public function get_data($cstyle) {
		$data = get_term_meta($cstyle, 'concept', true);
		if(!is_array($data)) $data = [];
		return $data;
	}

	public function set_data($cstyle, $data) {
		return update_term_meta( $cstyle, 'concept', $data );
	}

	public function get_concept_data($concept, $cstyle) {
		$data = $this->get_data($cstyle);
		return $this->item_data_from_data($concept, $data);
	}

	public function edit_modal() {
		$this->modal( 'edit-concept', [ 'static' => true ] );
		$this->modal( 'concept-data', [ 'body' => 'Đang tải...' ] );
	}

}
