<?php
/**
 * Module "cprogress" (chuyển từ shortcode Unyson [cprogress]). Khai báo trong modules/cprogress/module.php.
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use \FileBird\Classes\Tree as FolderTree;
use \FileBird\Model\Folder as FolderModel;

class HV_Cprogress_Module extends \HomeViet\Modules\View_Module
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
		'processing_request'=>'',
		'processing_request_text'=>'',
		'value'=>'',
		'unit'=>'',
		'zalo'=>'',
		'zalo1'=>'',
		'zalo2'=>'',
		'zalo3'=>'',
		'zalo4'=>'',
		'zalo5'=>'',
		'link'=>'',
		'link1'=>'',
		'link2'=>'',
		'link3'=>'',
		'link4'=>'',
		'link5'=>'',
		'info'=>'',
		'attachment_id'=>'',
	];
	

	public function rest_api_init() {
		$this->route( 'get_edit_form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [
			'client' => $this->arg_id(),
			'cprogress' => $this->arg_id(),
		] );
		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_cprogress' ] );
		$this->route( 'info', WP_REST_Server::CREATABLE, [ $this, 'get_cprogress_info' ] );
		$this->route( 'check_uploaded_chunks', WP_REST_Server::CREATABLE, [ $this, 'check_uploaded_chunks' ] );
		$this->route( 'chunk_upload', WP_REST_Server::CREATABLE, [ $this, 'chunk_upload' ] );
		$this->route( 'addlink', WP_REST_Server::CREATABLE, [ $this, 'addlink' ] );
		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'cprogress_toggle' ], [
			'client' => $this->arg_id(),
			'cprogress' => $this->arg_id(),
		] );
		$this->route( 'toggle-hide', WP_REST_Server::CREATABLE, [ $this, 'cprogress_toggle_hide' ], [
			'client' => $this->arg_id(),
			'cprogress' => $this->arg_id(),
		] );
		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_cprogress_data' ], [ 'id' => $this->arg_id() ] );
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
		$cprogress = $request->has_param('cprogress')?absint($request->get_param('cprogress')):0;
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['attachment_id'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$cprogress_post = get_post($cprogress);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$cprogress_post || $cprogress_post->post_type !== 'cprogress') {
			return $this->error( 'rest_cprogress_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$attachment_id) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$data = $this->get_data($cprogress);
		$cprogress_data = $this->item_data_from_data($client, $data);

		// Chỉ xóa tệp đang thuộc đúng phần tử này, tránh xóa nhầm tệp bất kỳ trong Media
		if (!$this->attachment_in_item($attachment_id, $cprogress_data, $option)) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không thuộc phần tử này hoặc đã bị xóa trước đó.', 404 );
		}

		$deleted = wp_delete_attachment( $attachment_id, true );

		if (!$deleted || $deleted === null) {
			return $this->error( 'rest_attachment_not_found', 'File không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$cprogress_data[$option] = '';
		$data[$client] = $cprogress_data;
		
		$this->set_data($cprogress, $data);

		return $this->ok( $deleted );
	}

	public function fetch_cprogress_data(\WP_REST_Request $request) {
		$id = ($request->has_param('id'))?absint($request->get_param('id')):0;

		if (!$id) {
			return $this->error( 'rest_cprogress_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$cprogress = get_post($id);

		if (!$cprogress || $cprogress->post_type !== 'cprogress') {
			return $this->error( 'rest_cprogress_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$clients = get_terms([
			'taxonomy' => 'passwords',
			'hide_empty' => false,
			//'fields' => 'ids',
		]);
		
		// 'zalo'=>'',
		// 'link'=>'',
		// 'link1'=>'',
		// 'link2'=>'',
		// 'link3'=>'',
		// 'link4'=>'',
		// 'link5'=>'',
		// 'attachment_id'=>'',

		$data = $this->get_data($id);
		
		$has_data = false;

		ob_start();
		echo '<table class="cprogress-data table table-striped table-hover table-bordered">';
		foreach ($clients as $client) {
			$cprogress_data = $this->item_data_from_data($client->term_id, $data);

			if(
				empty($cprogress_data['zalo']) && 
				empty($cprogress_data['zalo1']) && 
				empty($cprogress_data['zalo2']) && 
				empty($cprogress_data['zalo3']) && 
				empty($cprogress_data['zalo4']) && 
				empty($cprogress_data['zalo5']) && 
				empty($cprogress_data['link']) && 
				empty($cprogress_data['link1']) && 
				empty($cprogress_data['link2']) &&
				empty($cprogress_data['link3']) &&
				empty($cprogress_data['link4']) &&
				empty($cprogress_data['link5']) &&
				!($cprogress_data['attachment_id']>0)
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
				<td><a href="<?=esc_url($cprogress_data['zalo'])?>" target="_blank"><?=esc_url($cprogress_data['zalo'])?></a></td>
			</tr>
			<tr>
				<td>Link nhóm zalo 1:</td>
				<td><a href="<?=esc_url($cprogress_data['zalo1'])?>" target="_blank"><?=esc_url($cprogress_data['zalo1'])?></a></td>
			</tr>
			<tr>
				<td>Link nhóm zalo 2:</td>
				<td><a href="<?=esc_url($cprogress_data['zalo2'])?>" target="_blank"><?=esc_url($cprogress_data['zalo2'])?></a></td>
			</tr>
			<tr>
				<td>Link nhóm zalo 3:</td>
				<td><a href="<?=esc_url($cprogress_data['zalo3'])?>" target="_blank"><?=esc_url($cprogress_data['zalo3'])?></a></td>
			</tr>
			<tr>
				<td>Link nhóm zalo 4:</td>
				<td><a href="<?=esc_url($cprogress_data['zalo4'])?>" target="_blank"><?=esc_url($cprogress_data['zalo4'])?></a></td>
			</tr>
			<tr>
				<td>Link nhóm zalo 5:</td>
				<td><a href="<?=esc_url($cprogress_data['zalo5'])?>" target="_blank"><?=esc_url($cprogress_data['zalo5'])?></a></td>
			</tr>
			<tr>
				<td>Link:</td>
				<td><a href="<?=esc_url($cprogress_data['link'])?>" target="_blank"><?=esc_url($cprogress_data['link'])?></a></td>
			</tr>
			<tr>
				<td>Link 1:</td>
				<td><a href="<?=esc_url($cprogress_data['link1'])?>" target="_blank"><?=esc_url($cprogress_data['link1'])?></a></td>
			</tr>
			<tr>
				<td>Link 2:</td>
				<td><a href="<?=esc_url($cprogress_data['link2'])?>" target="_blank"><?=esc_url($cprogress_data['link2'])?></a></td>
			</tr>
			<tr>
				<td>Link 3:</td>
				<td><a href="<?=esc_url($cprogress_data['link3'])?>" target="_blank"><?=esc_url($cprogress_data['link3'])?></a></td>
			</tr>
			<tr>
				<td>Link 4:</td>
				<td><a href="<?=esc_url($cprogress_data['link4'])?>" target="_blank"><?=esc_url($cprogress_data['link4'])?></a></td>
			</tr>
			<tr>
				<td>Link 5:</td>
				<td><a href="<?=esc_url($cprogress_data['link5'])?>" target="_blank"><?=esc_url($cprogress_data['link5'])?></a></td>
			</tr>
			<tr>
				<td>File dữ liệu:</td>
				<td>
				<?php
				if($cprogress_data['attachment_id']>0) {
					$attachment_url = wp_get_attachment_url($cprogress_data['attachment_id']);
					$basename = ($attachment_url) ? basename($attachment_url) : '-';
					?>
					<div class="attachment-wrap attachment-wrap-<?=esc_attr($cprogress_data['attachment_id'])?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="attachment_id" data-cprogress="<?=$id?>" data-attachment="<?=$cprogress_data['attachment_id']?>" data-basename="<?=esc_attr($basename)?>" class="cprogress-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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

	public function cprogress_toggle_hide( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'cprogress_hide' );
	}

	public function cprogress_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'cprogress_removed' );
	}

	public function addlink( \WP_REST_Request $request ) {
		$response = [
			'code' => 0,
			'msg' => '',
			'data' => []
		];

		if(current_user_can( 'edit_cprogresss' )) {
			$op = $request->has_param('op')?absint($request->get_param('op')):'';
			$parent_slug = $request->has_param('parent_slug')?sanitize_text_field($request->get_param('parent_slug')):'';
			$client = $request->has_param('client')?absint($request->get_param('client')):0;
			$cprogress = $request->has_param('cprogress')?absint($request->get_param('cprogress')):0;

			if($client && $cprogress) {
				
				//$cprogress_data = $this->get_cprogress_data($cprogress, $client);

				$oClient = get_term_by( 'term_id', $client, 'passwords' );
				$oCprogress = get_post( $cprogress );

				$response['code'] = 1;
				$response['data'] = [
					'op' => $op,
					'parent_slug' => $parent_slug,
					'client_name' => $oClient->name,
					'cprogress_title' => $oCprogress->post_title,
				];

				$site_app = [
					'album68.com' => [
						'url' => untrailingslashit(fw_get_db_settings_option('album68_appurl')),
						'name' => fw_get_db_settings_option('album68_appname'),
						'pass' => fw_get_db_settings_option('album68_apppass'),
					],
					'album86.com' => [
						'url' => untrailingslashit(fw_get_db_settings_option('album86_appurl')),
						'name' => fw_get_db_settings_option('album86_appname'),
						'pass' => fw_get_db_settings_option('album86_apppass'),
					],
					'album686.com' => [
						'url' => untrailingslashit(fw_get_db_settings_option('album686_appurl')),
						'name' => fw_get_db_settings_option('album686_appname'),
						'pass' => fw_get_db_settings_option('album686_apppass'),
					]
				];

				$auth = base64_encode($site_app['album686.com']['name'].":".$site_app['album686.com']['pass']);

				$res = wp_remote_post(
					$site_app['album686.com']['url'].'/folder/create',
					[
						'headers' => [
							'Authorization' => 'Basic ' . $auth,
							'Content-Type'  => 'application/json',
						],
						'body' => wp_json_encode([
							'link_op' => $op,
							'parent_slug' => $parent_slug,
							'folder_name' => $oClient->name,
							'folder_title' => $oCprogress->post_title
						]),
						'timeout' => 30,
					]
				);
				$data = json_decode(wp_remote_retrieve_body($res), true);
				$response['data']['folder'] = $data['data'];
			}
		}

		return $response;
	}

	public function chunk_upload( \WP_REST_Request $request ) {
		$response = [
			'completed' => false,
			'attachment_id' => 0,
			'url' => '',
			'filename' => '',
			'msg' => ''
		];
		
		$client = $request->has_param('client')?absint($request->get_param('client')):0;
		$cprogress = $request->has_param('cprogress')?absint($request->get_param('cprogress')):0;

		if(current_user_can('edit_cprogresss') && $client && $cprogress ) {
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
				$attach_id = media_handle_sideload( $file, $cprogress );
				if ( is_wp_error( $attach_id ) && isset( $final_path ) && file_exists( $final_path ) ) {
					@unlink( $final_path ); // không để file rác/nguy hiểm nằm lại trong combine/
				}
				//debug_log($attach_id);

				if(!($attach_id instanceof \WP_Error)) {
			
					$data = $this->get_data($cprogress);
					$cprogress_data = $this->get_cprogress_data($cprogress, $client);

					if($cprogress_data['attachment_id']) wp_delete_attachment($cprogress_data['attachment_id'], true);

					$cprogress_data['attachment_id'] = $attach_id;

					$data[$client] = $cprogress_data;

					$this->set_data( $cprogress, $data );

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
		}

		return $response;
	}

	public function check_uploaded_chunks( \WP_REST_Request $request ) {
		$uploadId = preg_replace('/[^a-zA-Z0-9_]/', '', $request->get_param('uploadId'));
		$pattern = CHUNK_TEMP_DIR . $uploadId . '.part*';

		$chunks = [];
		foreach (glob($pattern) as $file) {
			if (preg_match('/\.part(\d+)$/', $file, $m)) {
				$chunks[] = intval($m[1]);
			}
		}

		return $chunks;
	}

	public function get_cprogress_info( \WP_REST_Request $request ) {
		$client = $request->get_param('client');
		$cprogress = $request->get_param('cprogress');

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$cprogress_post = get_post($cprogress);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$cprogress_post || $cprogress_post->post_type !== 'cprogress') {
			return $this->error( 'rest_cprogress_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response = [
			'required_content' => '',
			'info' => '',
			'zalo' => '',
			'attachment' => '',
			'required' => '',
			'received' => '',
			'completed' => '',
			'sent' => '',
			'processing_request' => '',
			'processing_request_text' => '',
		];
		
		$default = $this->get_default_data($cprogress);

		$cprogress_data = $this->get_cprogress_data($cprogress, $client);

		$response['zalo'] = ($cprogress_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($cprogress_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response['zalo'] .= ($default['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default['zalo']).'" target="_blank">Zalo</a>':'';

		if($cprogress_data['attachment_id']!='') {
			$attachment_url = wp_get_attachment_url($cprogress_data['attachment_id']);
			if($attachment_url) {
				$response['attachment'] = '<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="'.esc_url($attachment_url).'" target="_blank">DỰ TOÁN</a>';
			}
		} elseif(isset($default['attachment']['attachment_id'])) {
			$attachment_url = wp_get_attachment_url($default['attachment']['attachment_id']);
			if($attachment_url) {
				$response['attachment'] = '<a class="btn-shadow btn btn-sm btn-primary fw-bold me-1" href="'.esc_url($attachment_url).'" target="_blank">DỰ TOÁN</a>';
			}
		}

		$response['required'] = (isset($cprogress_data['required']) && $cprogress_data['required']!='')?'<div class="bg-danger" title="'.esc_attr($cprogress_data['required_label']).'">'.esc_html(date('d/m', strtotime($cprogress_data['required']))).'</div>':'';
		$response['received'] = (isset($cprogress_data['received']) && $cprogress_data['received']!='')?'<div class="bg-danger" title="'.esc_attr($cprogress_data['received_label']).'">'.esc_html(date('d/m', strtotime($cprogress_data['received']))).'</div>':'';
		$response['completed'] = (isset($cprogress_data['completed']) && $cprogress_data['completed']!='')?'<div class="bg-danger" title="'.esc_attr($cprogress_data['completed_label']).'">'.esc_html(date('d/m', strtotime($cprogress_data['completed']))).'</div>':'';
		$response['sent'] = (isset($cprogress_data['sent']) && $cprogress_data['sent']!='')?'<div class="bg-danger" title="'.esc_attr($cprogress_data['sent_label']).'">'.esc_html(date('d/m', strtotime($cprogress_data['sent']))).'</div>':'';

		$response['processing_request'] = $cprogress_data['processing_request'];
		$response['processing_request_text'] = '<div class="copy-text">'.wp_format_content($cprogress_data['processing_request_text']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';

		ob_start();
		
		if($cprogress_data['required_content']!='') {
			$required_content = '<div class="copy-text">'.wp_format_content($cprogress_data['required_content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($required_content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response['required_content'] = ob_get_clean();

		ob_start();
		?>
		<div class="cprogress-title pt-3 mb-1">
			<div class="text-green fs-5" title="<?php echo esc_attr(get_the_title( $cprogress )); ?>"><?php echo esc_html(get_the_title( $cprogress )); ?></div>
		</div>
		<?php
		if($default['value']) {
			$phone_number = sanitize_phone_number($default['value']);
			?>
			<div class="cprogress-value mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-yellow fw-bold"><?php echo esc_html($default['value']); ?></span>
				<?php
				if($phone_number!='') {
					?>
					<a href="<?=esc_url(zalo_chat_url($phone_number))?>" class="btn btn-sm btn-warning ms-2" target="_blank">Zalo</a>
					<?php
				}
				?>
			</div>
			<?php
		}

		if($cprogress_data['value']) {
			$phone_number = sanitize_phone_number($cprogress_data['value']);
			?>
			<div class="cprogress-value mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($cprogress_data['value']); ?></span>
				<?php
				if($phone_number!='') {
					?>
					<a href="<?=esc_url(zalo_chat_url($phone_number))?>" class="btn btn-sm btn-warning ms-2" target="_blank">Zalo</a>
					<?php
				}
				?>
			</div>
			<?php
		}

		if($default['unit']) {
		?>
		<div class="cprogress-unit mb-1">
			<div class="text-yellow fw-bold"><?php echo esc_html($default['unit']); ?></div>
		</div>
		<?php
		}

		if($cprogress_data['unit']) {
		?>
		<div class="cprogress-unit mb-1">
			<div class="text-red fw-bold"><?php echo esc_html($cprogress_data['unit']); ?></div>
		</div>
		<?php
		}

		if($cprogress_data['zalo1']!='' || $cprogress_data['zalo2']!='' || $cprogress_data['zalo3']!='' || $cprogress_data['zalo4']!='' || $cprogress_data['zalo5']!='') {
		?>
		<div class="d-flex flex-wrap justify-content-center cprogress-zalos mb-2">
			<?php
			if($cprogress_data['zalo1']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprogress_data['zalo1'])?>" target="_blank">Zalo 1</a>
				<?php
			}

			if($cprogress_data['zalo2']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprogress_data['zalo2'])?>" target="_blank">Zalo 2</a>
				<?php
			}

			if($cprogress_data['zalo3']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprogress_data['zalo3'])?>" target="_blank">Zalo 3</a>
				<?php
			}

			if($cprogress_data['zalo4']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprogress_data['zalo4'])?>" target="_blank">Zalo 4</a>
				<?php
			}

			if($cprogress_data['zalo5']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprogress_data['zalo5'])?>" target="_blank">Zalo 5</a>
				<?php
			}

			?>
		</div>
		<?php
		}

		if($cprogress_data['link1']!='' || $cprogress_data['link2']!='' || $cprogress_data['link3']!='' || $cprogress_data['link4']!='' || $cprogress_data['link5']!='') {
			?>
			<div class="d-flex flex-wrap justify-content-center cprogress-links mb-2">
				<?php
				if($cprogress_data['link1']) {
					?>
					<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprogress_data['link1'])?>" target="_blank">Link 1</a>
					<?php
				}

				if($cprogress_data['link2']) {
					?>
					<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprogress_data['link2'])?>" target="_blank">Link 2</a>
					<?php
				}

				if($cprogress_data['link3']) {
					?>
					<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprogress_data['link3'])?>" target="_blank">Link 3</a>
					<?php
				}

				if($cprogress_data['link4']) {
					?>
					<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprogress_data['link4'])?>" target="_blank">Link 4</a>
					<?php
				}

				if($cprogress_data['link5']) {
					?>
					<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprogress_data['link5'])?>" target="_blank">Link 5</a>
					<?php
				}

				?>
			</div>
			<?php
		}
		?>

		<div class="d-flex flex-wrap justify-content-center cprogress-links">
			<?php

			if($cprogress_data['info']) {
				?>
				<span class="bg-danger px-2 py-1 rounded-1 my-1 mx-2 fs-sm"><?=esc_html($cprogress_data['info'])?></span>
				<?php
			}

			if($cprogress_data['link']!='') {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-2" href="<?=esc_url($cprogress_data['link'])?>" target="_blank">Xem chi tiết</a>
				<?php
			}
			?>
		</div>
			
		<?php
		$response['info'] = ob_get_clean();
	
		return $this->ok( $response );
	}

	public function update_cprogress( \WP_REST_Request $request ) {
		// $response = [
		// 	'code' => 0,
		// 	'msg' => '',
		// 	'data' => []
		// ];


		$client = $request->has_param('client')?absint($request->get_param('client')):0;
		$cprogress = $request->has_param('cprogress')?absint($request->get_param('cprogress')):0;

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$cprogress_post = get_post($cprogress);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$cprogress_post || $cprogress_post->post_type !== 'cprogress') {
			return $this->error( 'rest_cprogress_not_found', 'Nhà thầu không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$cprogress_attachment_id = $request->has_param('cprogress_attachment_id')?absint($request->get_param('cprogress_attachment_id')):0;
		$required_content = $request->has_param('required_content')?wp_kses_post($request->get_param('required_content')):'';
		$cprogress_value = $request->has_param('cprogress_value')?sanitize_text_field($request->get_param('cprogress_value')):'';
		$cprogress_unit = $request->has_param('cprogress_unit')?sanitize_text_field($request->get_param('cprogress_unit')):'';
		$cprogress_zalo = $request->has_param('cprogress_zalo')?sanitize_text_field($request->get_param('cprogress_zalo')):'';
		$cprogress_zalo1 = $request->has_param('cprogress_zalo1')?sanitize_text_field($request->get_param('cprogress_zalo1')):'';
		$cprogress_zalo2 = $request->has_param('cprogress_zalo2')?sanitize_text_field($request->get_param('cprogress_zalo2')):'';
		$cprogress_zalo3 = $request->has_param('cprogress_zalo3')?sanitize_text_field($request->get_param('cprogress_zalo3')):'';
		$cprogress_zalo4 = $request->has_param('cprogress_zalo4')?sanitize_text_field($request->get_param('cprogress_zalo4')):'';
		$cprogress_zalo5 = $request->has_param('cprogress_zalo5')?sanitize_text_field($request->get_param('cprogress_zalo5')):'';
		$cprogress_info = $request->has_param('cprogress_info')?sanitize_text_field($request->get_param('cprogress_info')):'';
		$cprogress_link = $request->has_param('cprogress_link')?sanitize_url($request->get_param('cprogress_link')):'';
		$cprogress_link1 = $request->has_param('cprogress_link1')?sanitize_url($request->get_param('cprogress_link1')):'';
		$cprogress_link2 = $request->has_param('cprogress_link2')?sanitize_url($request->get_param('cprogress_link2')):'';
		$cprogress_link3 = $request->has_param('cprogress_link3')?sanitize_url($request->get_param('cprogress_link3')):'';
		$cprogress_link4 = $request->has_param('cprogress_link4')?sanitize_url($request->get_param('cprogress_link4')):'';
		$cprogress_link5 = $request->has_param('cprogress_link5')?sanitize_url($request->get_param('cprogress_link5')):'';

		$cprogress_required_label = $request->has_param('cprogress_required_label') ? $request->get_param('cprogress_required_label') : '';
		$cprogress_required = $request->has_param('cprogress_required') ? $request->get_param('cprogress_required') : '';
		$cprogress_received_label = $request->has_param('cprogress_received_label') ? $request->get_param('cprogress_received_label') : '';
		$cprogress_received = $request->has_param('cprogress_received') ? $request->get_param('cprogress_received') : '';
		$cprogress_completed_label = $request->has_param('cprogress_completed_label') ? $request->get_param('cprogress_completed_label') : '';
		$cprogress_completed = $request->has_param('cprogress_completed') ? $request->get_param('cprogress_completed') : '';
		$cprogress_sent_label = $request->has_param('cprogress_sent_label') ? $request->get_param('cprogress_sent_label') : '';
		$cprogress_sent = $request->has_param('cprogress_sent') ? $request->get_param('cprogress_sent') : '';

		$data = $this->get_data($cprogress);
		$cprogress_data = $this->get_cprogress_data($cprogress, $client);
		
		$cprogress_processing_request = $request->has_param('cprogress_processing_request') ? sanitize_text_field($request->get_param('cprogress_processing_request')) : $cprogress_data['processing_request'];
		$processing_request_text = $request->has_param('processing_request_text') ? wp_kses_post($request->get_param('processing_request_text')) : $cprogress_data['processing_request_text'];

		$new_cprogress_data = [
			'required_content' => $required_content,
			'required_label' => $cprogress_required_label,
			'required' => $cprogress_required,
			'received_label' => $cprogress_received_label,
			'received' => $cprogress_received,
			'completed_label' => $cprogress_completed_label,
			'completed' => $cprogress_completed,
			'sent_label' => $cprogress_sent_label,
			'sent' => $cprogress_sent,
			'processing_request' => $cprogress_processing_request,
			'processing_request_text' => $processing_request_text,
			'value' => $cprogress_value,
			'unit' => $cprogress_unit,
			'zalo' => $cprogress_zalo,
			'zalo1' => $cprogress_zalo1,
			'zalo2' => $cprogress_zalo2,
			'zalo3' => $cprogress_zalo3,
			'zalo4' => $cprogress_zalo4,
			'zalo5' => $cprogress_zalo5,
			'info' => $cprogress_info,
			'link' => $cprogress_link,
			'link1' => $cprogress_link1,
			'link2' => $cprogress_link2,
			'link3' => $cprogress_link3,
			'link4' => $cprogress_link4,
			'link5' => $cprogress_link5,
			'attachment_id' => ($cprogress_attachment_id!=0)?$cprogress_attachment_id:'',
		];

		if($new_cprogress_data['attachment_id']=='' || $new_cprogress_data['attachment_id']==0) {
			if(isset($cprogress_data['attachment_id']) && $cprogress_data['attachment_id']) wp_delete_attachment($cprogress_data['attachment_id'], true);
		}

		$data[$client] = $new_cprogress_data;

		$this->set_data($cprogress, $data);

		// 4. Trả về kết quả thành công chuẩn RESTful JSON
		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}
	
	public function get_edit_form( \WP_REST_Request $request ) {
		$client = ($request->has_param('client'))?$request->get_param('client'):0;
		$cprogress = ($request->has_param('cprogress'))?$request->get_param('cprogress'):0;

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$cprogress_post = get_post($cprogress);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$cprogress_post || $cprogress_post->post_type !== 'cprogress') {
			return $this->error( 'rest_cprogress_not_found', 'Nhà thầu không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$media_link = fw_get_db_post_option($cprogress, 'cprogress_media_link');
		$url_parse = parse_url($media_link);
		$parent_folder_cat_slug = '';
		if(isset($url_parse['path'])) {
			$parent_folder_cat_slug = str_replace('/folder/', '', $url_parse['path']);
		}

		$cprogress_data = $this->get_cprogress_data($cprogress, $client);

		$attachment_url = (isset($cprogress_data['attachment_id']) && $cprogress_data['attachment_id']!='')?wp_get_attachment_url($cprogress_data['attachment_id']):'';

		ob_start();
		?>
		<form id="frm-edit-cprogress" method="POST" action="">
			<input type="hidden" id="client" name="client" value="<?=$client?>">
			<input type="hidden" id="cprogress" name="cprogress" value="<?=$cprogress?>">
			<div class="row">
				<div class="col-lg-7">
					<div class="h-100">
						<?php if(current_user_can('manage_options')) { ?>
						<div class="mb-3 sticky-top">
							<div class="form-check form-switch mb-2">
								<input class="form-check-input" type="checkbox" role="switch" id="switch-processing-request" name="cprogress_processing_request" <?php checked( $cprogress_data['processing_request'], 'on' ); ?>>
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
							wp_editor($cprogress_data['processing_request_text'], 'processing_request_text', $settings);
							?>
							<input type="hidden" id="processing_request_text_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
						<?php } else { ?>
						<div class="mb-3 sticky-top">
							Nội dung áp dụng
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
							wp_editor( $cprogress_data['required_content'], 'required_content', $settings);
							?>
							<input type="hidden" id="required_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
					<?php } ?>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="mb-3 sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo (isset($cprogress_data['required_label'])&&$cprogress_data['required_label']!='')?esc_html($cprogress_data['required_label']):''; ?>" name="cprogress_required_label" id="cprogress_required_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo (isset($cprogress_data['required'])&&$cprogress_data['required']!='')?esc_html(date('Y-m-d', strtotime($cprogress_data['required']))):''; ?>" name="cprogress_required" id="cprogress_required">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo (isset($cprogress_data['received_label'])&&$cprogress_data['received_label']!='')?esc_html($cprogress_data['received_label']):''; ?>" name="cprogress_received_label" id="cprogress_received_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo (isset($cprogress_data['received'])&&$cprogress_data['received']!='')?esc_html(date('Y-m-d', strtotime($cprogress_data['received']))):''; ?>" name="cprogress_received" id="cprogress_received">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo (isset($cprogress_data['completed_label'])&&$cprogress_data['completed_label']!='')?esc_html($cprogress_data['completed_label']):''; ?>" name="cprogress_completed_label" id="cprogress_completed_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo (isset($cprogress_data['completed'])&&$cprogress_data['completed']!='')?esc_html(date('Y-m-d', strtotime($cprogress_data['completed']))):''; ?>" name="cprogress_completed" id="cprogress_completed">
							</div>                                  
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo (isset($cprogress_data['sent_label'])&&$cprogress_data['sent_label']!='')?esc_html($cprogress_data['sent_label']):''; ?>" name="cprogress_sent_label" id="cprogress_sent_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo (isset($cprogress_data['sent'])&&$cprogress_data['sent']!='')?esc_html(date('Y-m-d', strtotime($cprogress_data['sent']))):''; ?>" name="cprogress_sent" id="cprogress_sent">
							</div>
							<div class="col mb-3">
								Tên - Số điện thoại
								<input type="text" id="cprogress_value" name="cprogress_value" class="form-control" value="<?php echo esc_attr($cprogress_data['value']); ?>">
							</div>
							<div class="col mb-3">
								Ghi chú
								<input type="text" id="cprogress_unit" name="cprogress_unit" class="form-control" value="<?php echo esc_attr($cprogress_data['unit']); ?>">
							</div>
							<div class="col mb-3">
								Link nhóm zalo
								<input type="text" id="cprogress_zalo" name="cprogress_zalo" class="form-control" value="<?php echo esc_attr($cprogress_data['zalo']); ?>">
							</div>
							<div class="col mb-3">
								Link nhóm zalo 1
								<input type="text" id="cprogress_zalo1" name="cprogress_zalo1" class="form-control" value="<?php echo esc_attr($cprogress_data['zalo1']); ?>">
							</div>
							<div class="col mb-3">
								Link nhóm zalo 2
								<input type="text" id="cprogress_zalo2" name="cprogress_zalo2" class="form-control" value="<?php echo esc_attr($cprogress_data['zalo2']); ?>">
							</div>
							<div class="col mb-3">
								Link nhóm zalo 3
								<input type="text" id="cprogress_zalo3" name="cprogress_zalo3" class="form-control" value="<?php echo esc_attr($cprogress_data['zalo3']); ?>">
							</div>
							<div class="col mb-3">
								Link nhóm zalo 4
								<input type="text" id="cprogress_zalo4" name="cprogress_zalo4" class="form-control" value="<?php echo esc_attr($cprogress_data['zalo4']); ?>">
							</div>
							<div class="col mb-3">
								Link nhóm zalo 5
								<input type="text" id="cprogress_zalo5" name="cprogress_zalo5" class="form-control" value="<?php echo esc_attr($cprogress_data['zalo5']); ?>">
							</div>
							<div class="col mb-3">
								Thông tin nhà thầu
								<input type="text" id="cprogress_info" name="cprogress_info" class="form-control" value="<?php echo esc_attr($cprogress_data['info']); ?>">
							</div>
							<div class="mb-3">
								Link dự toán
								<input type="text" id="cprogress_link" name="cprogress_link" class="form-control" value="<?php echo esc_attr($cprogress_data['link']); ?>">
							</div>
							<div class="mb-3">
								Link 1 <button type="button" class="addlink btn btn-sm btn-primary mb-1" data-op="1" data-parent-slug="<?=esc_attr($parent_folder_cat_slug)?>" <?php disabled( false, empty($cprogress_data['link1']) ); ?>><span class="dashicons dashicons-plus-alt2"></span></button>
								<input type="text" id="cprogress_link1" name="cprogress_link1" class="form-control" value="<?php echo esc_attr($cprogress_data['link1']); ?>">
							</div>
							<div class="mb-3">
								Link 2 <button type="button" class="addlink btn btn-sm btn-primary mb-1" data-op="2" data-parent-slug="<?=esc_attr($parent_folder_cat_slug)?>" <?php disabled( false, empty($cprogress_data['link2']) ); ?>><span class="dashicons dashicons-plus-alt2"></span></button>
								<input type="text" id="cprogress_link2" name="cprogress_link2" class="form-control" value="<?php echo esc_attr($cprogress_data['link2']); ?>">
							</div>
							<div class="mb-3">
								Link 3 <button type="button" class="addlink btn btn-sm btn-primary mb-1" data-op="3" data-parent-slug="<?=esc_attr($parent_folder_cat_slug)?>" <?php disabled( false, empty($cprogress_data['link3']) ); ?>><span class="dashicons dashicons-plus-alt2"></span></button>
								<input type="text" id="cprogress_link3" name="cprogress_link3" class="form-control" value="<?php echo esc_attr($cprogress_data['link3']); ?>">
							</div>
							<div class="mb-3">
								Link 4 <button type="button" class="addlink btn btn-sm btn-primary mb-1" data-op="4" data-parent-slug="<?=esc_attr($parent_folder_cat_slug)?>" <?php disabled( false, empty($cprogress_data['link4']) ); ?>><span class="dashicons dashicons-plus-alt2"></span></button>
								<input type="text" id="cprogress_link4" name="cprogress_link4" class="form-control" value="<?php echo esc_attr($cprogress_data['link4']); ?>">
							</div>
							<div class="mb-3">
								Link 5 <button type="button" class="addlink btn btn-sm btn-primary mb-1" data-op="5" data-parent-slug="<?=esc_attr($parent_folder_cat_slug)?>" <?php disabled( false, empty($cprogress_data['link5']) ); ?>><span class="dashicons dashicons-plus-alt2"></span></button>
								<input type="text" id="cprogress_link5" name="cprogress_link5" class="form-control" value="<?php echo esc_attr($cprogress_data['link5']); ?>">
							</div>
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
						'toolbar1' => 'bold,italic,underline,alignleft,aligncenter,alignright,alignjustify,link,unlink,bullist,numlist,fullscreen',
						'toolbar2' => 'fontsizeselect,forecolor,pastetext,removeformat,charmap',
						'content_style' => 'body { font-family: Arial, Helvetica, sans-serif; font-size: 16px; }',
						'fontsize_formats' => "8px 10px 12px 14px 16px 18px 20px 22px 24px 26px 28px 30px 32px 34px 36px 38px 40px 48px"
					]
				];
				wp_editor( $cprogress_data['required_content'], 'required_content', $settings);
				?>
				<input type="hidden" id="required_content_settings" value="<?=esc_attr(json_encode($settings))?>">
			</div>
			<?php } ?>
			<div class="mb-3">
				<div class="form-label mb-1">File dữ liệu</div>
				<div class="row row-cols-2 g-0 p-2 border rounded-2">
					<div class="col">
						<div id="attachment-uploaded">
							<input type="hidden" id="cprogress_attachment_id" name="cprogress_attachment_id" value="<?=esc_attr($cprogress_data['attachment_id'])?>">
							<div class="input-group input-group-sm">
								<div class="form-control text-truncate">
									<?php
									if($attachment_url) {
										echo esc_html(basename($attachment_url));
									}
									?>	
								</div>
								<button class="btn btn-sm btn-warning" id="cprogress_remove_attachment" type="button" <?php disabled( '', $cprogress_data['attachment_id'], true ); ?>>Xóa file</button>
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
					<label class="col d-block ps-5" for="cprogress_attachment">
						<div class="input-group input-group-sm">
							<div class="form-control text-nowrap text-truncate">Chọn file cần tải lên</div>
							<span class="btn btn-primary">Bấm tải lên</span>
						</div>
						<div style="width: 0;height: 0;overflow: hidden;">
							<input type="file" id="cprogress_attachment" name="cprogress_attachment" class="form-control">
						</div>
					</label>
				</div>
			</div>
			<div id="edit-cprogress-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-cprogress-submit">Lưu lại</button>
			</div>
		</form>
		<?php
		$form_html = ob_get_clean();

		// 4. Trả về kết quả thành công chuẩn RESTful JSON
		return $this->ok( [
					'form' => $form_html
				] );
	}

	public function get_default_data($cprogress) {
		return [
			'content' => fw_get_db_post_option($cprogress, 'cprogress_content'),
			'content_voice' => fw_get_db_post_option($cprogress, 'cprogress_content_voice'),
			'value' => fw_get_db_post_option($cprogress, 'cprogress_value'),
			'unit' => fw_get_db_post_option($cprogress, 'cprogress_unit'),
			'zalo' => fw_get_db_post_option($cprogress, 'cprogress_zalo'),
			'default_link' => fw_get_db_post_option($cprogress, 'cprogress_default_link'),
			'media_link' => fw_get_db_post_option($cprogress, 'cprogress_media_link'),
			'media_issue_link' => fw_get_db_post_option($cprogress, 'cprogress_media_issue_link'),
			'attachment' => fw_get_db_post_option($cprogress, 'cprogress_attachment'),
			'pcpath' => fw_get_db_post_option($cprogress, 'cprogress_pcpath'),
		];
	}

	public function set_data($cprogress, $data) {
		update_post_meta( $cprogress, '_cprogress', $data );
	}

	public function get_data($cprogress) {
		$data = get_post_meta($cprogress, '_cprogress', true);
		if(empty($data)) $data = [];
		return $data;
	}

	public function get_cprogress_data($cprogress, $client) {
		$data = $this->get_data($cprogress);
		return $this->item_data_from_data($client, $data);
	}

	public function edit_modal() {
		?>
		<div class="modal fade" id="edit-cprogress" data-bs-backdrop="static" data-bs-focus="false" data-bs-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="edit-cprogress-label">
			<div class="modal-dialog modal-xl modal-dialog-scrollable">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="edit-cprogress-label">Sửa dự toán</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body"></div>
				</div>
			</div>
		</div>
		<div class="modal fade" id="cprogress-data" tabindex="-1" role="dialog" aria-labelledby="cprogress-data-label">
			<div class="modal-dialog modal-xl modal-dialog-scrollable">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="cprogress-data-label"></h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body">Đang tải...</div>
				</div>
			</div>
		</div>
		<?php
	}

}
