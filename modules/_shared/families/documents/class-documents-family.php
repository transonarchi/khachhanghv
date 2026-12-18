<?php
/**
 * Lớp dùng chung cho nhóm module: documents (Hồ sơ thiết kế), collaboration (Cộng tác).
 * Trước đây documents là module riêng; collaboration giống hệt nên gom thành nhóm.
 * Mỗi module chỉ còn modules/<slug>/module.php: return new HV_Documents_Family_Module( '<slug>', [...] ).
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 *
 * Mọi tên riêng lấy theo POST TYPE ($this->post_type()), không theo slug: module documents có slug "documents"
 * nhưng post type "document", REST /document/..., tham số "document" - giữ nguyên như trước khi gom nhóm.
 *  - REST: theme-api/v1/<post_type>/... (data, attachment-delete, edit-form, get-info, update, check-uploaded-chunks,
 *    chunk-upload, toggle-hide, toggle, sort, arrange-item); ID phần tử gửi qua tham số <post_type>, khách qua "client".
 *  - Option Unyson (trang admin): <post_type>_content, _content_voice, _zalo, _pcpath, _default_url, _file1..10
 *    (framework-customizations/theme/options/posts/<post_type>.php)
 *  - Post meta _data: [ term_id khách (passwords) => dữ liệu sửa nhanh, xem $default ]
 *  - Term meta của khách: <post_type>_hide, <post_type>_removed (cờ Ẩn / Loại bỏ)
 *  - Ô form sửa nhanh: <post_type>_*; class/id HTML: <post_type>-*, modal #edit-<post_type>, #<post_type>-data
 *  - JS/CSS: mẫu modules/_shared/js/documents-family.js, modules/_shared/css/documents-family.css
 *    (__POST_TYPE__ thay bằng post type, __SLUG__ bằng slug).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Documents_Family_Module extends \HomeViet\Modules\View_Module
{
	public $default = [
		'required_content' => '',
		'required_label' => '',
		'required' => '',
		'created_label' => '',
		'created' => '',
		'completed_label' => '',
		'completed' => '',
		'sent_label' => '',
		'sent' => '',
		'zalo' => '',
		'link' => '',
		'pcpath' => '',
		'file0'=>'',
		'file1'=>'',
		'file2'=>'',
		'file3'=>'',
		'file4'=>'',
		'file5'=>'',
		'file6'=>'',
		'file7'=>'',
		'file8'=>'',
		'file9'=>'',
		'attachment_id' => '',
	];

	/** View chung của nhóm (View_Module::render). */
	protected function view_file() {
		return __DIR__ . '/view.php';
	}


	public function rest_api_init() {
		register_rest_route('theme-api/v1', '/'.$this->post_type().'/data', [
			'methods' => WP_REST_Server::READABLE,
			'callback' => [$this, 'fetch_item_data'],
			'permission_callback' => [$this, 'check_permission'],
			'args' => [ // làm sạch tham số
				'id' => $this->arg_id()
			]
		]);

		register_rest_route('theme-api/v1', '/'.$this->post_type().'/attachment-delete', [
			'methods' => WP_REST_Server::DELETABLE,
			'callback' => [$this, 'attachment_delete'],
			'permission_callback' => [$this, 'check_permission'],
			'args' => [ // làm sạch tham số
				'attachment' => $this->arg_id()
			]
		]);

		register_rest_route('theme-api/v1', '/'.$this->post_type().'/edit-form', [
			'methods' => WP_REST_Server::READABLE,
			'callback' => [$this, 'get_edit_form'],
			'permission_callback' => [$this, 'check_permission'],
			'args' => [ // làm sạch tham số
				'client' => $this->arg_id(),
				$this->post_type() => $this->arg_id()
			]
		]);

		register_rest_route('theme-api/v1', '/'.$this->post_type().'/get-info', [
			'methods' => WP_REST_Server::READABLE,
			'callback' => [$this, 'get_info'],
			'permission_callback' => [$this, 'check_permission'],
			'args' => [ // làm sạch tham số
				'client' => $this->arg_id(),
				$this->post_type() => $this->arg_id()
			]
		]);

		register_rest_route('theme-api/v1', '/'.$this->post_type().'/update', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [$this, 'update_item'],
			'permission_callback' => [$this, 'check_permission'],
		]);

		register_rest_route('theme-api/v1', '/'.$this->post_type().'/check-uploaded-chunks', [
			'methods' => WP_REST_Server::READABLE,
			'callback' => [$this, 'check_uploaded_chunks'],
			'permission_callback' => [$this, 'check_permission'],
		]);

		register_rest_route('theme-api/v1', '/'.$this->post_type().'/chunk-upload', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [$this, 'chunk_upload'],
			'permission_callback' => [$this, 'check_permission'],
		]);

		register_rest_route('theme-api/v1', '/'.$this->post_type().'/toggle-hide', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [$this, 'item_toggle_hide'],
			'permission_callback' => [$this, 'check_permission'],
			'args' => [ // làm sạch tham số
				'client' => $this->arg_id(),
				$this->post_type() => $this->arg_id()
			]
		]);

		register_rest_route('theme-api/v1', '/'.$this->post_type().'/toggle', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [$this, 'item_toggle'],
			'permission_callback' => [$this, 'check_permission'],
			'args' => [ // làm sạch tham số
				'client' => $this->arg_id(),
				$this->post_type() => $this->arg_id()
			]
		]);

		register_rest_route('theme-api/v1', '/'.$this->post_type().'/sort', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [$this, 'sort'],
			'permission_callback' => [$this, 'check_permission'],
			'args' => [ // làm sạch tham số
				'ids' => $this->arg_ids()
			]
		]);

		register_rest_route('theme-api/v1', '/'.$this->post_type().'/arrange-item', [
			'methods' => 'POST',
			'callback' => [$this, 'arrange_item'],
			'permission_callback' => [$this, 'check_permission'],
			'args' => [ // làm sạch tham số
				'id' => $this->arg_id(),
				'ids' => $this->arg_ids(),
				'direction' => $this->arg_direction()
			]
		]);
	}

	public function item_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, $this->post_type().'_removed' );
	}

	public function item_toggle_hide( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, $this->post_type().'_hide' );
	}

	public function chunk_upload(\WP_REST_Request $request) {
		$response = [
			'completed' => false,
			'url' => '',
			'attachment_id' => '',
			'filename' => '',
			'msg' => ''
		];

		$client = $request->has_param('client')?absint($request->get_param('client')):0;
		$item = $request->has_param($this->post_type())?absint($request->get_param($this->post_type())):0;

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$item_post = get_post($item);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->post_type().'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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
				'name'     => $fileName,
				'type'     => $filetype['type'],
				'tmp_name' => $final_path,
				'error'    => 0,
				'size'     => filesize( $final_path ),
			];

			// Move the temporary file into the uploads directory.
			$attach_id = media_handle_sideload( $file, $item );
			if ( is_wp_error( $attach_id ) && isset( $final_path ) && file_exists( $final_path ) ) {
				@unlink( $final_path ); // không để file rác/nguy hiểm nằm lại trong combine/
			}

			if(!($attach_id instanceof \WP_Error)) {
				$data = $this->get_data($item);
				$item_data = $this->item_data_from_data($client, $data);

				if($item_data['attachment_id']) wp_delete_attachment($item_data['attachment_id'], true);

				$item_data['attachment_id'] = $attach_id;

				$data[$client] = $item_data;

				$this->set_data( $item, $data );

				// Trả về ID hoặc URL nếu bạn cần xử lý tiếp
				$file_url = wp_get_attachment_url($attach_id);
				$response['completed'] = true;
				$response['attachment_id'] = $attach_id;
				$response['url'] = $file_url;
				$response['filename'] = $fileName;
			} else {
				$response['msg'] = $attach_id->get_error_message();
			}
		}
		
		return $this->ok( $response );
	}

	public function update_item(\WP_REST_Request $request) {
		$client = $request->get_param('client');
		$item = $request->get_param($this->post_type());

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$item_post = get_post($item);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->post_type().'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}
			
		$item_attachment_id = $request->has_param($this->post_type().'_attachment_id')?absint($request->get_param($this->post_type().'_attachment_id')):'';
		$required_content = $request->has_param('required_content')?wp_kses_post($request->get_param('required_content')):'';
		$item_value = $request->has_param($this->post_type().'_value')?sanitize_text_field($request->get_param($this->post_type().'_value')):'';
		$item_unit = $request->has_param($this->post_type().'_unit')?sanitize_text_field($request->get_param($this->post_type().'_unit')):'';
		$item_zalo = $request->has_param($this->post_type().'_zalo')?sanitize_text_field($request->get_param($this->post_type().'_zalo')):'';
		$item_link = $request->has_param($this->post_type().'_link')?sanitize_text_field($request->get_param($this->post_type().'_link')):'';
		$item_pcpath = $request->has_param($this->post_type().'_pcpath')?sanitize_pcpath($request->get_param($this->post_type().'_pcpath')):'';

		$item_required_label = $request->has_param($this->post_type().'_required_label')?sanitize_text_field($request->get_param($this->post_type().'_required_label')):'';
		$item_required = $request->has_param($this->post_type().'_required')?sanitize_text_field($request->get_param($this->post_type().'_required')):'';
		$item_created_label = $request->has_param($this->post_type().'_created_label')?sanitize_text_field($request->get_param($this->post_type().'_created_label')):'';
		$item_created = $request->has_param($this->post_type().'_created')?sanitize_text_field($request->get_param($this->post_type().'_created')):'';
		$item_completed_label = $request->has_param($this->post_type().'_completed_label')?sanitize_text_field($request->get_param($this->post_type().'_completed_label')):'';
		$item_completed = $request->has_param($this->post_type().'_completed')?sanitize_text_field($request->get_param($this->post_type().'_completed')):'';
		$item_sent_label = $request->has_param($this->post_type().'_sent_label')?sanitize_text_field($request->get_param($this->post_type().'_sent_label')):'';
		$item_sent = $request->has_param($this->post_type().'_sent')?sanitize_text_field($request->get_param($this->post_type().'_sent')):'';

		$item_file0 = $request->has_param($this->post_type().'_file0')?absint($request->get_param($this->post_type().'_file0')):'';
		$item_file1 = $request->has_param($this->post_type().'_file1')?absint($request->get_param($this->post_type().'_file1')):'';
		$item_file2 = $request->has_param($this->post_type().'_file2')?absint($request->get_param($this->post_type().'_file2')):'';
		$item_file3 = $request->has_param($this->post_type().'_file3')?absint($request->get_param($this->post_type().'_file3')):'';
		$item_file4 = $request->has_param($this->post_type().'_file4')?absint($request->get_param($this->post_type().'_file4')):'';
		$item_file5 = $request->has_param($this->post_type().'_file5')?absint($request->get_param($this->post_type().'_file5')):'';
		$item_file6 = $request->has_param($this->post_type().'_file6')?absint($request->get_param($this->post_type().'_file6')):'';
		$item_file7 = $request->has_param($this->post_type().'_file7')?absint($request->get_param($this->post_type().'_file7')):'';
		$item_file8 = $request->has_param($this->post_type().'_file8')?absint($request->get_param($this->post_type().'_file8')):'';
		$item_file9 = $request->has_param($this->post_type().'_file9')?absint($request->get_param($this->post_type().'_file9')):'';

		$data = $this->get_data($item);
		$item_data = $this->item_data_from_data($client, $data);

		$new_item_data = [
			'required_content' => $required_content,
			'required_label' => $item_required_label,
			'required' => $item_required,
			'created_label' => $item_created_label,
			'created' => $item_created,
			'completed_label' => $item_completed_label,
			'completed' => $item_completed,
			'sent_label' => $item_sent_label,
			'sent' => $item_sent,
			'value' => $item_value,
			'unit' => $item_unit,
			'zalo' => $item_zalo,
			'link' => $item_link,
			'pcpath' => wp_slash($item_pcpath),
			'file0' => $item_file0,
			'file1' => $item_file1,
			'file2' => $item_file2,
			'file3' => $item_file3,
			'file4' => $item_file4,
			'file5' => $item_file5,
			'file6' => $item_file6,
			'file7' => $item_file7,
			'file8' => $item_file8,
			'file9' => $item_file9,
			'attachment_id' => $item_attachment_id,
		];

		if($new_item_data['attachment_id']=='' || $new_item_data['attachment_id']==0) {
			if($item_data['attachment_id']) wp_delete_attachment($item_data['attachment_id'], true);
		}

		$data[$client] = $new_item_data;

		$this->set_data( $item, $data );

		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}

	public function get_info(\WP_REST_Request $request) {
		$client = $request->get_param('client');
		$item = $request->get_param($this->post_type());

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$item_post = get_post($item);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->post_type().'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response = [
			'required_content' => '',
			'info' => '',
			'zalo' => ''
		];
		
		$default_data = $this->get_default_data($item);

		$item_data = $this->get_item_data($item, $client);

		$response['zalo'] = ($item_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($item_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response['zalo'] .= ($default_data['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default_data['zalo']).'" target="_blank">Zalo</a>':'';

		$response['attachment'] = ($item_data['attachment_id'])?'<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="'.esc_url(wp_get_attachment_url($item_data['attachment_id'])).'" target="_blank">TẢI FILE</a>':'';
		
		$response['required'] = ($item_data['required']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['required_label']).'" data-bs-toggle="tooltip">'.esc_html(date('d/m', strtotime($item_data['required']))).'</div>':'';
		$response['created'] = ($item_data['created']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['created_label']).'" data-bs-toggle="tooltip">'.esc_html(date('d/m', strtotime($item_data['created']))).'</div>':'';
		$response['completed'] = ($item_data['completed']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['completed_label']).'" data-bs-toggle="tooltip">'.esc_html(date('d/m', strtotime($item_data['completed']))).'</div>':'';
		$response['sent'] = ($item_data['sent']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['sent_label']).'" data-bs-toggle="tooltip">'.esc_html(date('d/m', strtotime($item_data['sent']))).'</div>':'';

		ob_start();
		
		if($item_data['required_content']!='') {
			$required_content = '<div class="copy-text">'.wp_format_content($item_data['required_content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($required_content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response['required_content'] = ob_get_clean();

		ob_start();
		?>
		<div class="<?=$this->post_type()?>-title pt-3 mb-1 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $item )); ?>
		</div>
		<?php
		if(!empty($default_data['file1']) || !empty($default_data['file2']) || !empty($default_data['file3']) || !empty($default_data['file4']) || !empty($default_data['file5']) || !empty($default_data['file6']) || !empty($default_data['file7']) || !empty($default_data['file8']) || !empty($default_data['file9']) || !empty($default_data['file10'])) {
			?>
			<div class="d-flex flex-wrap justify-content-center architecture-files mt-2">
				<?php
				if(!empty($default_data['file1'])) {
					$file_url = wp_get_attachment_url($default_data['file1']['attachment_id']);
					?>
					<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 1</a>
					<?php
				}
				if(!empty($default_data['file2'])) {
					$file_url = wp_get_attachment_url($default_data['file2']['attachment_id']);
					?>
					<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 2</a>
					<?php
				}
				if(!empty($default_data['file3'])) {
					$file_url = wp_get_attachment_url($default_data['file3']['attachment_id']);
					?>
					<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 3</a>
					<?php
				}
				if(!empty($default_data['file4'])) {
					$file_url = wp_get_attachment_url($default_data['file4']['attachment_id']);
					?>
					<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 4</a>
					<?php
				}
				if(!empty($default_data['file5'])) {
					$file_url = wp_get_attachment_url($default_data['file5']['attachment_id']);
					?>
					<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 5</a>
					<?php
				}
				if(!empty($default_data['file6'])) {
					$file_url = wp_get_attachment_url($default_data['file6']['attachment_id']);
					?>
					<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 6</a>
					<?php
				}
				if(!empty($default_data['file7'])) {
					$file_url = wp_get_attachment_url($default_data['file7']['attachment_id']);
					?>
					<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 7</a>
					<?php
				}
				if(!empty($default_data['file8'])) {
					$file_url = wp_get_attachment_url($default_data['file8']['attachment_id']);
					?>
					<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 8</a>
					<?php
				}
				if(!empty($default_data['file9'])) {
					$file_url = wp_get_attachment_url($default_data['file9']['attachment_id']);
					?>
					<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 9</a>
					<?php
				}
				if(!empty($default_data['file10'])) {
					$file_url = wp_get_attachment_url($default_data['file10']['attachment_id']);
					?>
					<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 10</a>
					<?php
				}
				?>
			</div>
		<?php } ?>
		<?php if($item_data['file0'] || $item_data['file1'] || $item_data['file2'] || $item_data['file3'] || $item_data['file4'] || $item_data['file5'] || $item_data['file6'] || $item_data['file7'] || $item_data['file8'] || $item_data['file9']) { ?>
		<div class="d-flex flex-wrap justify-content-center <?=$this->post_type()?>-files mt-2">
			<?php
			if($item_data['file0']) {
				$file_url = wp_get_attachment_url($item_data['file0']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 1</a>
				<?php
			}
			if($item_data['file1']) {
				$file_url = wp_get_attachment_url($item_data['file1']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 2</a>
				<?php
			}
			if($item_data['file2']) {
				$file_url = wp_get_attachment_url($item_data['file2']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 3</a>
				<?php
			}
			if($item_data['file3']) {
				$file_url = wp_get_attachment_url($item_data['file3']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 4</a>
				<?php
			}
			if($item_data['file4']) {
				$file_url = wp_get_attachment_url($item_data['file4']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 5</a>
				<?php
			}
			if($item_data['file5']) {
				$file_url = wp_get_attachment_url($item_data['file5']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 6</a>
				<?php
			}
			if($item_data['file6']) {
				$file_url = wp_get_attachment_url($item_data['file6']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 7</a>
				<?php
			}
			if($item_data['file7']) {
				$file_url = wp_get_attachment_url($item_data['file7']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 8</a>
				<?php
			}
			if($item_data['file8']) {
				$file_url = wp_get_attachment_url($item_data['file8']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 9</a>
				<?php
			}
			if($item_data['file9']) {
				$file_url = wp_get_attachment_url($item_data['file9']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 10</a>
				<?php
			}
			?>
		</div>
		<?php } ?>

		<div class="d-flex flex-wrap justify-content-center <?=$this->post_type()?>-links mb-3">
		<?php
		if($item_data['link']) {
			?>
			<a class="btn btn-sm btn-danger my-1 mx-2" href="<?=esc_url($item_data['link'])?>" target="_blank">Xem chi tiết</a>
			<?php
		}
		
		if($item_data['pcpath']) {
			?>
			<a class="btn btn-sm btn-danger my-1 mx-1" href="openfolder://open?path=<?=esc_attr($item_data['pcpath'])?>" target="_blank">Thư mục PC</a>
			<?php
		}
		?>
		</div>
		<?php
		$response['info'] = ob_get_clean();
		
		return $this->ok( $response );
	}

	public function get_edit_form(\WP_REST_Request $request) {
		$client = $request->get_param('client');
		$item = $request->get_param($this->post_type());

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$item_post = get_post($item);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->post_type().'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$item_data = $this->get_item_data($item, $client);

		$attachment_url = ($item_data['attachment_id'])?wp_get_attachment_url($item_data['attachment_id']):'';

		ob_start();
		?>
		<form id="frm-edit-<?=$this->post_type()?>" method="POST" action="" enctype="multipart/form-data">
			<input type="hidden" id="client" name="client" value="<?=$client?>">
			<input type="hidden" id="<?=$this->post_type()?>" name="<?=$this->post_type()?>" value="<?=$item?>">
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
								'editor_height' => '655',
								'tinymce'       => [
									'toolbar1' => 'bold,italic,underline,alignleft,aligncenter,alignright,alignjustify,link,unlink,bullist,numlist,fullscreen',
									'toolbar2' => 'fontsizeselect,forecolor,pastetext,removeformat,charmap',
									'content_style' => 'body { font-family: Arial, Helvetica, sans-serif; font-size: 16px; }',
									'fontsize_formats' => "8px 10px 12px 14px 16px 18px 20px 22px 24px 26px 28px 30px 32px 34px 36px 38px 40px 48px"
								]
							];
							wp_editor( $item_data['required_content'], 'required_content', $settings);
							?>
							<input type="hidden" id="required_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($item_data['required_label']!='')?esc_html($item_data['required_label']):''; ?>" name="<?=$this->post_type()?>_required_label" id="<?=$this->post_type()?>_required_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo ($item_data['required']!='')?esc_html(date('Y-m-d', strtotime($item_data['required']))):''; ?>" name="<?=$this->post_type()?>_required" id="<?=$this->post_type()?>_required">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($item_data['created_label']!='')?esc_html($item_data['created_label']):''; ?>" name="<?=$this->post_type()?>_created_label" id="<?=$this->post_type()?>_created_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo ($item_data['created']!='')?esc_html(date('Y-m-d', strtotime($item_data['created']))):''; ?>" name="<?=$this->post_type()?>_created" id="<?=$this->post_type()?>_created">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($item_data['completed_label']!='')?esc_html($item_data['completed_label']):''; ?>" name="<?=$this->post_type()?>_completed_label" id="<?=$this->post_type()?>_completed_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo ($item_data['completed']!='')?esc_html(date('Y-m-d', strtotime($item_data['completed']))):''; ?>" name="<?=$this->post_type()?>_completed" id="<?=$this->post_type()?>_completed">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($item_data['sent_label']!='')?esc_html($item_data['sent_label']):''; ?>" name="<?=$this->post_type()?>_sent_label" id="<?=$this->post_type()?>_sent_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo ($item_data['sent']!='')?esc_html(date('Y-m-d', strtotime($item_data['sent']))):''; ?>" name="<?=$this->post_type()?>_sent" id="<?=$this->post_type()?>_sent">
							</div>
							<div class="mb-3">
								URL nhóm zalo
								<input type="text" id="<?=$this->post_type()?>_zalo" name="<?=$this->post_type()?>_zalo" class="form-control" value="<?php echo esc_attr($item_data['zalo']); ?>">
							</div>
							<div class="mb-3">
								Link dữ liệu
								<input type="text" id="<?=$this->post_type()?>_link" name="<?=$this->post_type()?>_link" class="form-control" value="<?php echo esc_attr($item_data['link']); ?>">
							</div>
							<div class="mb-3">
								Thư mục
								<input type="text" id="<?=$this->post_type()?>_pcpath" name="<?=$this->post_type()?>_pcpath" class="form-control" value="<?php echo esc_attr($item_data['pcpath']); ?>">
							</div>
							<div class="mb-3">
								File 1
								<div class="<?=$this->post_type()?>-file-upload-wrap d-flex border p-0">
									<input type="hidden" class="<?=$this->post_type()?>_file" name="<?=$this->post_type()?>_file0" value="<?php echo ($item_data['file0'])?absint($item_data['file0']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file0']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file0'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file0'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->post_type()?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 2
								<div class="<?=$this->post_type()?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->post_type()?>_file" name="<?=$this->post_type()?>_file1" value="<?php echo ($item_data['file1'])?absint($item_data['file1']):''; ?>">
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
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->post_type()?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 3
								<div class="<?=$this->post_type()?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->post_type()?>_file" name="<?=$this->post_type()?>_file2" value="<?php echo ($item_data['file2'])?absint($item_data['file2']):''; ?>">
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
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->post_type()?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 4
								<div class="<?=$this->post_type()?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->post_type()?>_file" name="<?=$this->post_type()?>_file3" value="<?php echo ($item_data['file3'])?absint($item_data['file3']):''; ?>">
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
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->post_type()?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 5
								<div class="<?=$this->post_type()?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->post_type()?>_file" name="<?=$this->post_type()?>_file4" value="<?php echo ($item_data['file4'])?absint($item_data['file4']):''; ?>">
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
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->post_type()?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 6
								<div class="<?=$this->post_type()?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->post_type()?>_file" name="<?=$this->post_type()?>_file5" value="<?php echo ($item_data['file5'])?absint($item_data['file5']):''; ?>">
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
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->post_type()?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 7
								<div class="<?=$this->post_type()?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->post_type()?>_file" name="<?=$this->post_type()?>_file6" value="<?php echo ($item_data['file6'])?absint($item_data['file6']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file6']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file6'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file6'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->post_type()?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 8
								<div class="<?=$this->post_type()?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->post_type()?>_file" name="<?=$this->post_type()?>_file7" value="<?php echo ($item_data['file7'])?absint($item_data['file7']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file7']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file7'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file7'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->post_type()?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 9
								<div class="<?=$this->post_type()?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->post_type()?>_file" name="<?=$this->post_type()?>_file8" value="<?php echo ($item_data['file8'])?absint($item_data['file8']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file8']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file8'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file8'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->post_type()?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 10
								<div class="<?=$this->post_type()?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->post_type()?>_file" name="<?=$this->post_type()?>_file9" value="<?php echo ($item_data['file9'])?absint($item_data['file9']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file9']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file9'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file9'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->post_type()?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="col-lg-12">
					<div class="mb-3">
						<div class="form-label mb-1">File dữ liệu</div>
						<div class="row row-cols-2 g-0 p-2 border rounded-2">
							<div class="col">
								<div id="attachment-uploaded">
									<input type="hidden" id="<?=$this->post_type()?>_attachment_id" name="<?=$this->post_type()?>_attachment_id" value="<?=esc_attr($item_data['attachment_id'])?>">
									<div class="input-group input-group-sm">
										<div class="form-control text-truncate">
											<?php
											if($attachment_url) {
												echo esc_html(basename($attachment_url));
											}
											?>	
										</div>
										<button class="btn btn-sm btn-warning" id="<?=$this->post_type()?>_remove_attachment" type="button" <?php disabled( '', $item_data['attachment_id'], true ); ?>>Xóa file</button>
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
							<label class="col d-block ps-5" for="<?=$this->post_type()?>_attachment">
								<div class="input-group input-group-sm">
									<div class="form-control text-nowrap text-truncate">Chọn file cần tải lên</div>
									<span class="btn btn-primary">Bấm tải lên</span>
								</div>
								<div style="width: 0;height: 0;overflow: hidden;">
									<input type="file" id="<?=$this->post_type()?>_attachment" name="<?=$this->post_type()?>_attachment" class="form-control">
								</div>
							</label>
						</div>
					</div>
				</div>
			</div>
			<div id="edit-<?=$this->post_type()?>-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-<?=$this->post_type()?>-submit">Lưu lại</button>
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
		$client = $request->has_param('client')?absint($request->get_param('client')):0;
		$item = $request->has_param($this->post_type())?absint($request->get_param($this->post_type())):0;
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['attachment_id', 'file0', 'file1', 'file2', 'file3', 'file4', 'file5', 'file6', 'file7', 'file8', 'file9'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$item_post = get_post($item);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->post_type().'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$attachment_id) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$data = $this->get_data($item);
		$item_data = $this->item_data_from_data($client, $data);

		// Chỉ xóa tệp đang thuộc đúng phần tử này, tránh xóa nhầm tệp bất kỳ trong Media
		if (!$this->attachment_in_item($attachment_id, $item_data, $option)) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không thuộc phần tử này hoặc đã bị xóa trước đó.', 404 );
		}

		$deleted = wp_delete_attachment( $attachment_id, true );
		$item_data[$option] = '';
		$data[$client] = $item_data;
		$this->set_data($item, $data);

		return $this->ok( $deleted );
	}

	public function fetch_item_data(\WP_REST_Request $request) {
		$id = ($request->has_param('id'))?absint($request->get_param('id')):0;

		if (!$id) {
			return $this->error( 'rest_'.$this->post_type().'_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$item = get_post($id);

		if (!$item || $item->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->post_type().'_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$clients = get_terms([
			'taxonomy' => 'passwords',
			'hide_empty' => false,
		]);

		$has_data = false;
		
		ob_start();
		echo '<table class="'.$this->post_type().'-data table table-striped table-hover table-bordered">';
		foreach ($clients as $client) {
			$item_data = $this->get_item_data($id, $client->term_id);

			// 'zalo' => '',
			// 'link' => '',
			// 'attachment_id' => '',
			// 'file0'=>'',
			// 'file1'=>'',
			// 'file2'=>'',
			// 'file3'=>'',
			// 'file4'=>'',
			// 'file5'=>'',
			// 'file6'=>'',
			// 'file7'=>'',
			// 'file8'=>'',
			// 'file9'=>'',

			if(
				empty($item_data['zalo']) && 
				empty($item_data['link']) && 
				!($item_data['file0']>0) &&
				!($item_data['file1']>0) &&
				!($item_data['file2']>0) &&
				!($item_data['file3']>0) &&
				!($item_data['file4']>0) &&
				!($item_data['file5']>0) &&
				!($item_data['file6']>0) &&
				!($item_data['file7']>0) &&
				!($item_data['file8']>0) &&
				!($item_data['file9']>0) &&
				!($item_data['attachment_id']>0)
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
				<td><a href="<?=esc_url($item_data['zalo'])?>" target="_blank"><?=esc_url($item_data['zalo'])?></a></td>
			</tr>
			<tr>
				<td>Link dữ liệu:</td>
				<td><a href="<?=esc_url($item_data['link'])?>" target="_blank"><?=esc_url($item_data['link'])?></a></td>
			</tr>
			<tr>
				<td>File 1:</td>
				<td>
				<?php
				if($item_data['file0']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file0']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file0']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file0" data-<?=$this->post_type()?>="<?=$id?>" data-attachment="<?=$item_data['file0']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->post_type()?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 2:</td>
				<td>
				<?php
				if($item_data['file1']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file1']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file1']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file1" data-<?=$this->post_type()?>="<?=$id?>" data-attachment="<?=$item_data['file1']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->post_type()?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 3:</td>
				<td>
				<?php
				if($item_data['file2']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file2']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file2']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file2" data-<?=$this->post_type()?>="<?=$id?>" data-attachment="<?=$item_data['file2']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->post_type()?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 4:</td>
				<td>
				<?php
				if($item_data['file3']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file3']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file3']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file3" data-<?=$this->post_type()?>="<?=$id?>" data-attachment="<?=$item_data['file3']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->post_type()?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 5:</td>
				<td>
				<?php
				if($item_data['file4']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file4']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file4']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file4" data-<?=$this->post_type()?>="<?=$id?>" data-attachment="<?=$item_data['file4']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->post_type()?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 6:</td>
				<td>
				<?php
				if($item_data['file5']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file5']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file5']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file5" data-<?=$this->post_type()?>="<?=$id?>" data-attachment="<?=$item_data['file5']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->post_type()?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 7:</td>
				<td>
				<?php
				if($item_data['file6']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file6']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file6']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file6" data-<?=$this->post_type()?>="<?=$id?>" data-attachment="<?=$item_data['file6']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->post_type()?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 8:</td>
				<td>
				<?php
				if($item_data['file7']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file7']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file7']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file7" data-<?=$this->post_type()?>="<?=$id?>" data-attachment="<?=$item_data['file7']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->post_type()?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 9:</td>
				<td>
				<?php
				if($item_data['file8']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file8']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file8']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file8" data-<?=$this->post_type()?>="<?=$id?>" data-attachment="<?=$item_data['file8']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->post_type()?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 10:</td>
				<td>
				<?php
				if($item_data['file9']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file9']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file9']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file9" data-<?=$this->post_type()?>="<?=$id?>" data-attachment="<?=$item_data['file9']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->post_type()?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File dữ liệu:</td>
				<td>
				<?php
				if($item_data['attachment_id']>0) {
					$attachment_url = wp_get_attachment_url($item_data['attachment_id']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['attachment_id']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="attachment_id" data-<?=$this->post_type()?>="<?=$id?>" data-attachment="<?=$item_data['attachment_id']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->post_type()?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr><td colspan="2" class="border-0 bg-white" style="box-shadow: unset;"></td></tr>
			<?php
		}
		echo '</table>';

		$html = ob_get_clean();

		// 4. Trả về kết quả thành công chuẩn RESTful JSON
		return $this->ok( [
					'html' => $html
				] );
	}

	public function get_default_data($item_id) {
		return [
			'content' => fw_get_db_post_option($item_id, $this->post_type().'_content'),
			'content_voice' => fw_get_db_post_option($item_id, $this->post_type().'_content_voice'),
			'zalo' => fw_get_db_post_option($item_id, $this->post_type().'_zalo'),
			'pcpath' => fw_get_db_post_option($item_id, $this->post_type().'_pcpath'),
			'url' => fw_get_db_post_option($item_id, $this->post_type().'_default_url'),
			'file1' => fw_get_db_post_option($item_id,$this->post_type().'_file1'),
			'file2' => fw_get_db_post_option($item_id,$this->post_type().'_file2'),
			'file3' => fw_get_db_post_option($item_id,$this->post_type().'_file3'),
			'file4' => fw_get_db_post_option($item_id,$this->post_type().'_file4'),
			'file5' => fw_get_db_post_option($item_id,$this->post_type().'_file5'),
			'file6' => fw_get_db_post_option($item_id,$this->post_type().'_file6'),
			'file7' => fw_get_db_post_option($item_id,$this->post_type().'_file7'),
			'file8' => fw_get_db_post_option($item_id,$this->post_type().'_file8'),
			'file9' => fw_get_db_post_option($item_id,$this->post_type().'_file9'),
			'file10' => fw_get_db_post_option($item_id,$this->post_type().'_file10'),
		];
	}

	public function set_data($item, $data) {
		return update_post_meta($item, '_data', $data);
	}

	public function get_data($item) {
		$data = get_post_meta($item, '_data', true);
		if(!is_array($data)) $data = [];
		return $data;
	}

	public function get_item_data($item, $client) {
		$data = $this->get_data($item);
		return $this->item_data_from_data($client, $data);
	}

	public function edit_modal() {
		$this->modal( 'edit-'.$this->post_type(), [ 'static' => true ] );
		$this->modal( $this->post_type().'-data', [ 'body' => 'Đang tải...' ] );
	}

}
