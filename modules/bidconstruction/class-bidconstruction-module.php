<?php
/**
 * Module "bidconstruction" (chuyển từ shortcode Unyson [bidconstruction]). Khai báo trong modules/bidconstruction/module.php.
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Bidconstruction_Module extends \HomeViet\Modules\View_Module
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
		'value'=>'',
		'unit'=>'',
		'zalo'=>'',
		'file1'=>'',
		'file2'=>'',
		'file3'=>'',
		'file4'=>'',
		'file5'=>'',
		'file6'=>'',
		'file7'=>'',
		'file8'=>'',
		'file9'=>'',
		'file10'=>'',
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
		'contract'=>'',
		'file_id'=>'',
	];


	public function rest_api_init() {
		
		$this->route( 'edit-form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [
			'client' => $this->arg_id(),
			'bidconstruction' => $this->arg_id(),
		] );

		$this->route( 'get-info', WP_REST_Server::READABLE, [ $this, 'get_info' ], [
			'client' => $this->arg_id(),
			'bidconstruction' => $this->arg_id(),
		] );

		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_bidconstruction' ] );

		$this->route( 'check-uploaded-chunks', WP_REST_Server::READABLE, [ $this, 'check_uploaded_chunks' ] );

		$this->route( 'chunk-upload', WP_REST_Server::CREATABLE, [ $this, 'chunk_upload' ] );

		$this->route( 'toggle-hide', WP_REST_Server::CREATABLE, [ $this, 'bidconstruction_toggle_hide' ], [
			'client' => $this->arg_id(),
			'bidconstruction' => $this->arg_id(),
		] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'bidconstruction_toggle' ], [
			'client' => $this->arg_id(),
			'bidconstruction' => $this->arg_id(),
		] );

		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_bitconstruction_data' ], [ 'id' => $this->arg_id() ] );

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
		$bidconstruction = $request->has_param('bidconstruction')?absint($request->get_param('bidconstruction')):0;
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['file1','file2','file3','file4','file5','file6','file7','file8','file9','file10','file_id','contract'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$bidconstruction_post = get_post($bidconstruction);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$bidconstruction_post || $bidconstruction_post->post_type !== 'bidconstruction') {
			return $this->error( 'rest_bidconstruction_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$attachment_id) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$data = $this->get_data($client);
		$bidconstruction_data = $this->item_data_from_data($bidconstruction, $data);

		// Chỉ xóa tệp đang thuộc đúng phần tử này, tránh xóa nhầm tệp bất kỳ trong Media
		if (!$this->attachment_in_item($attachment_id, $bidconstruction_data, $option)) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không thuộc phần tử này hoặc đã bị xóa trước đó.', 404 );
		}

		$deleted = wp_delete_attachment( $attachment_id, true );
		$bidconstruction_data[$option] = '';
		$data[$bidconstruction] = $bidconstruction_data;
		$this->set_data($client, $data);

		return $this->ok( $deleted );
	}

	public function fetch_bitconstruction_data(\WP_REST_Request $request) {
		$id = ($request->has_param('id'))?absint($request->get_param('id')):0;

		if (!$id) {
			return $this->error( 'rest_bidconstruction_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$bidconstruction = get_post($id);

		if (!$bidconstruction || $bidconstruction->post_type !== 'bidconstruction') {
			return $this->error( 'rest_bidconstruction_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$clients = get_terms([
			'taxonomy' => 'passwords',
			'hide_empty' => false,
			//'fields' => 'ids',
		]);
		
		$has_data = false;

		ob_start();
		echo '<table class="bidconstruction-data table table-striped table-hover table-bordered">';
		foreach ($clients as $client) {
			$bidconstruction_data = $this->get_bidconstruction_data($id, $client->term_id);

			// 'zalo'=>'',
			// 'file1'=>'',
			// 'file2'=>'',
			// 'file3'=>'',
			// 'file4'=>'',
			// 'file5'=>'',
			// 'file6'=>'',
			// 'file7'=>'',
			// 'file8'=>'',
			// 'file9'=>'',
			// 'file10'=>'',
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
			// 'contract'=>'',
			// 'file_id'=>'',
			
			if(
				empty($bidconstruction_data['zalo']) && 
				empty($bidconstruction_data['url']) && 
				empty($bidconstruction_data['url2']) &&
				empty($bidconstruction_data['url3']) &&
				empty($bidconstruction_data['url4']) &&
				empty($bidconstruction_data['url5']) &&
				empty($bidconstruction_data['url6']) &&
				empty($bidconstruction_data['url7']) &&
				empty($bidconstruction_data['url8']) &&
				empty($bidconstruction_data['url9']) &&
				!($bidconstruction_data['url10']>0) &&
				!($bidconstruction_data['file1']>0) &&
				!($bidconstruction_data['file2']>0) &&
				!($bidconstruction_data['file3']>0) &&
				!($bidconstruction_data['file4']>0) &&
				!($bidconstruction_data['file5']>0) &&
				!($bidconstruction_data['file6']>0) &&
				!($bidconstruction_data['file7']>0) &&
				!($bidconstruction_data['file8']>0) &&
				!($bidconstruction_data['file9']>0) &&
				!($bidconstruction_data['file10']>0) &&
				!($bidconstruction_data['contract']>0) &&
				!($bidconstruction_data['file_id']>0)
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
				<td><a href="<?=esc_url($bidconstruction_data['zalo'])?>" target="_blank"><?=esc_url($bidconstruction_data['zalo'])?></a></td>
			</tr>
			<tr>
				<td>Link 1:</td>
				<td><a href="<?=esc_url($bidconstruction_data['url'])?>" target="_blank"><?=esc_url($bidconstruction_data['url'])?></a></td>
			</tr>
			<tr>
				<td>Link 2:</td>
				<td><a href="<?=esc_url($bidconstruction_data['url2'])?>" target="_blank"><?=esc_url($bidconstruction_data['url2'])?></a></td>
			</tr>
			<tr>
				<td>Link 3:</td>
				<td><a href="<?=esc_url($bidconstruction_data['url3'])?>" target="_blank"><?=esc_url($bidconstruction_data['url3'])?></a></td>
			</tr>
			<tr>
				<td>Link 4:</td>
				<td><a href="<?=esc_url($bidconstruction_data['url4'])?>" target="_blank"><?=esc_url($bidconstruction_data['url4'])?></a></td>
			</tr>
			<tr>
				<td>Link 5:</td>
				<td><a href="<?=esc_url($bidconstruction_data['url5'])?>" target="_blank"><?=esc_url($bidconstruction_data['url5'])?></a></td>
			</tr>
			<tr>
				<td>Link 6:</td>
				<td><a href="<?=esc_url($bidconstruction_data['url6'])?>" target="_blank"><?=esc_url($bidconstruction_data['url6'])?></a></td>
			</tr>
			<tr>
				<td>Link 7:</td>
				<td><a href="<?=esc_url($bidconstruction_data['url7'])?>" target="_blank"><?=esc_url($bidconstruction_data['url7'])?></a></td>
			</tr>
			<tr>
				<td>Link 8:</td>
				<td><a href="<?=esc_url($bidconstruction_data['url8'])?>" target="_blank"><?=esc_url($bidconstruction_data['url8'])?></a></td>
			</tr>
			<tr>
				<td>Link 9:</td>
				<td><a href="<?=esc_url($bidconstruction_data['url9'])?>" target="_blank"><?=esc_url($bidconstruction_data['url9'])?></a></td>
			</tr>
			<tr>
				<td>Link 10:</td>
				<td><a href="<?=esc_url($bidconstruction_data['url10'])?>" target="_blank"><?=esc_url($bidconstruction_data['url10'])?></a></td>
			</tr>
			
			<tr>
				<td>File 1:</td>
				<td>
					<?php
					if($bidconstruction_data['file1']>0) {
						$attachment_url = wp_get_attachment_url($bidconstruction_data['file1']);
						$basename = ($attachment_url!='')?basename($attachment_url):'-';
						?>
						<div class="attachment-wrap-<?=$bidconstruction_data['file1']?>">
							<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
							<button type="button" data-client="<?=$client->term_id?>" data-option="file1" data-bidconstruction="<?=$id?>" data-attachment="<?=$bidconstruction_data['file1']?>" data-basename="<?=esc_attr($basename)?>" class="bidconstruction-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
					if($bidconstruction_data['file2']>0) {
						$attachment_url = wp_get_attachment_url($bidconstruction_data['file2']);
						$basename = ($attachment_url!='')?basename($attachment_url):'-';
						?>
						<div class="attachment-wrap-<?=$bidconstruction_data['file2']?>">
							<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
							<button type="button" data-client="<?=$client->term_id?>" data-option="file2" data-bidconstruction="<?=$id?>" data-attachment="<?=$bidconstruction_data['file2']?>" data-basename="<?=esc_attr($basename)?>" class="bidconstruction-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
					if($bidconstruction_data['file3']>0) {
						$attachment_url = wp_get_attachment_url($bidconstruction_data['file3']);
						$basename = ($attachment_url!='')?basename($attachment_url):'-';
						?>
						<div class="attachment-wrap-<?=$bidconstruction_data['file3']?>">
							<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
							<button type="button" data-client="<?=$client->term_id?>" data-option="file3" data-bidconstruction="<?=$id?>" data-attachment="<?=$bidconstruction_data['file3']?>" data-basename="<?=esc_attr($basename)?>" class="bidconstruction-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
					if($bidconstruction_data['file4']>0) {
						$attachment_url = wp_get_attachment_url($bidconstruction_data['file4']);
						$basename = ($attachment_url!='')?basename($attachment_url):'-';
						?>
						<div class="attachment-wrap-<?=$bidconstruction_data['file4']?>">
							<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
							<button type="button" data-client="<?=$client->term_id?>" data-option="file4" data-bidconstruction="<?=$id?>" data-attachment="<?=$bidconstruction_data['file4']?>" data-basename="<?=esc_attr($basename)?>" class="bidconstruction-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
					if($bidconstruction_data['file5']>0) {
						$attachment_url = wp_get_attachment_url($bidconstruction_data['file5']);
						$basename = ($attachment_url!='')?basename($attachment_url):'-';
						?>
						<div class="attachment-wrap-<?=$bidconstruction_data['file5']?>">
							<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
							<button type="button" data-client="<?=$client->term_id?>" data-option="file5" data-bidconstruction="<?=$id?>" data-attachment="<?=$bidconstruction_data['file5']?>" data-basename="<?=esc_attr($basename)?>" class="bidconstruction-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
					if($bidconstruction_data['file6']>0) {
						$attachment_url = wp_get_attachment_url($bidconstruction_data['file6']);
						$basename = ($attachment_url!='')?basename($attachment_url):'-';
						?>
						<div class="attachment-wrap-<?=$bidconstruction_data['file6']?>">
							<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
							<button type="button" data-client="<?=$client->term_id?>" data-option="file6" data-bidconstruction="<?=$id?>" data-attachment="<?=$bidconstruction_data['file6']?>" data-basename="<?=esc_attr($basename)?>" class="bidconstruction-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
					if($bidconstruction_data['file7']>0) {
						$attachment_url = wp_get_attachment_url($bidconstruction_data['file7']);
						$basename = ($attachment_url!='')?basename($attachment_url):'-';
						?>
						<div class="attachment-wrap-<?=$bidconstruction_data['file7']?>">
							<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
							<button type="button" data-client="<?=$client->term_id?>" data-option="file7" data-bidconstruction="<?=$id?>" data-attachment="<?=$bidconstruction_data['file7']?>" data-basename="<?=esc_attr($basename)?>" class="bidconstruction-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
					if($bidconstruction_data['file8']>0) {
						$attachment_url = wp_get_attachment_url($bidconstruction_data['file8']);
						$basename = ($attachment_url!='')?basename($attachment_url):'-';
						?>
						<div class="attachment-wrap-<?=$bidconstruction_data['file8']?>">
							<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
							<button type="button" data-client="<?=$client->term_id?>" data-option="file8" data-bidconstruction="<?=$id?>" data-attachment="<?=$bidconstruction_data['file8']?>" data-basename="<?=esc_attr($basename)?>" class="bidconstruction-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
					if($bidconstruction_data['file9']>0) {
						$attachment_url = wp_get_attachment_url($bidconstruction_data['file9']);
						$basename = ($attachment_url!='')?basename($attachment_url):'-';
						?>
						<div class="attachment-wrap-<?=$bidconstruction_data['file9']?>">
							<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
							<button type="button" data-client="<?=$client->term_id?>" data-option="file9" data-bidconstruction="<?=$id?>" data-attachment="<?=$bidconstruction_data['file9']?>" data-basename="<?=esc_attr($basename)?>" class="bidconstruction-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
					if($bidconstruction_data['file10']>0) {
						$attachment_url = wp_get_attachment_url($bidconstruction_data['file10']);
						$basename = ($attachment_url!='')?basename($attachment_url):'-';
						?>
						<div class="attachment-wrap-<?=$bidconstruction_data['file10']?>">
							<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
							<button type="button" data-client="<?=$client->term_id?>" data-option="file10" data-bidconstruction="<?=$id?>" data-attachment="<?=$bidconstruction_data['file10']?>" data-basename="<?=esc_attr($basename)?>" class="bidconstruction-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
						</div>
						<?php
					}
					?>
				</td>
			</tr>
			<tr>
				<td>File hợp đồng:</td>
				<td>
				<?php
				if($bidconstruction_data['contract']>0) {
					$attachment_url = wp_get_attachment_url($bidconstruction_data['contract']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$bidconstruction_data['contract']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="contract" data-bidconstruction="<?=$id?>" data-attachment="<?=$bidconstruction_data['contract']?>" data-basename="<?=esc_attr($basename)?>" class="bidconstruction-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($bidconstruction_data['file_id']>0) {
					$attachment_url = wp_get_attachment_url($bidconstruction_data['file_id']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$bidconstruction_data['file_id']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file_id" data-bidconstruction="<?=$id?>" data-attachment="<?=$bidconstruction_data['file_id']?>" data-basename="<?=esc_attr($basename)?>" class="bidconstruction-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
	
	public function bidconstruction_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'bidconstruction_removed' );
	}

	public function bidconstruction_toggle_hide( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'bidconstruction_hide' );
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
		$bidconstruction = $request->has_param('bidconstruction')?absint($request->get_param('bidconstruction')):0;

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$bidconstruction_post = get_post($bidconstruction);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$bidconstruction_post || $bidconstruction_post->post_type !== 'bidconstruction') {
			return $this->error( 'rest_bidconstruction_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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
				$bidconstruction_data = $this->item_data_from_data($bidconstruction, $data);

				if($bidconstruction_data['file_id']) wp_delete_attachment($bidconstruction_data['file_id'], true);

				$bidconstruction_data['file_id'] = $attach_id;

				$data[$bidconstruction] = $bidconstruction_data;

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

	public function update_bidconstruction( \WP_REST_Request $request ) {
		
		$client = $request->has_param('client')?absint($request->get_param('client')):0;
		$bidconstruction = $request->has_param('bidconstruction')?absint($request->get_param('bidconstruction')):0;

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$bidconstruction_post = get_post($bidconstruction);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$bidconstruction_post || $bidconstruction_post->post_type !== 'bidconstruction') {
			return $this->error( 'rest_bidconstruction_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$required_content = $request->has_param('required_content')?wp_kses_post($request->get_param('required_content')):'';
		$bidconstruction_value = $request->has_param('bidconstruction_value')?sanitize_text_field($request->get_param('bidconstruction_value')):'';
		$bidconstruction_unit = $request->has_param('bidconstruction_unit')?sanitize_text_field($request->get_param('bidconstruction_unit')):'';
		$bidconstruction_zalo = $request->has_param('bidconstruction_zalo')?sanitize_text_field($request->get_param('bidconstruction_zalo')):'';
		$bidconstruction_url = $request->has_param('bidconstruction_url')?sanitize_url($request->get_param('bidconstruction_url')):'';
		$bidconstruction_url2 = $request->has_param('bidconstruction_url2')?sanitize_url($request->get_param('bidconstruction_url2')):'';
		$bidconstruction_url3 = $request->has_param('bidconstruction_url3')?sanitize_url($request->get_param('bidconstruction_url3')):'';
		$bidconstruction_url4 = $request->has_param('bidconstruction_url4')?sanitize_url($request->get_param('bidconstruction_url4')):'';
		$bidconstruction_url5 = $request->has_param('bidconstruction_url5')?sanitize_url($request->get_param('bidconstruction_url5')):'';
		$bidconstruction_url6 = $request->has_param('bidconstruction_url6')?sanitize_url($request->get_param('bidconstruction_url6')):'';
		$bidconstruction_url7 = $request->has_param('bidconstruction_url7')?sanitize_url($request->get_param('bidconstruction_url7')):'';
		$bidconstruction_url8 = $request->has_param('bidconstruction_url8')?sanitize_url($request->get_param('bidconstruction_url8')):'';
		$bidconstruction_url9 = $request->has_param('bidconstruction_url9')?sanitize_url($request->get_param('bidconstruction_url9')):'';
		$bidconstruction_url10 = $request->has_param('bidconstruction_url10')?sanitize_url($request->get_param('bidconstruction_url10')):'';
		
		$bidconstruction_file_id = $request->has_param('bidconstruction_file_id')?absint($request->get_param('bidconstruction_file_id')):0;
		
		$bidconstruction_required_label = $request->has_param('bidconstruction_required_label')?sanitize_text_field($request->get_param('bidconstruction_required_label')):'';
		$bidconstruction_required = $request->has_param('bidconstruction_required')?sanitize_text_field($request->get_param('bidconstruction_required')):'';
		$bidconstruction_received_label = $request->has_param('bidconstruction_received_label')?sanitize_text_field($request->get_param('bidconstruction_received_label')):'';
		$bidconstruction_received = $request->has_param('bidconstruction_received')?sanitize_text_field($request->get_param('bidconstruction_received')):'';
		$bidconstruction_completed_label = $request->has_param('bidconstruction_completed_label')?sanitize_text_field($request->get_param('bidconstruction_completed_label')):'';
		$bidconstruction_completed = $request->has_param('bidconstruction_completed')?sanitize_text_field($request->get_param('bidconstruction_completed')):'';
		$bidconstruction_sent_label = $request->has_param('bidconstruction_sent_label')?sanitize_text_field($request->get_param('bidconstruction_sent_label')):'';
		$bidconstruction_sent = $request->has_param('bidconstruction_sent')?sanitize_text_field($request->get_param('bidconstruction_sent')):'';

		$bidconstruction_file1 = $request->has_param('bidconstruction_file1')?absint($request->get_param('bidconstruction_file1')):'';
		$bidconstruction_file2 = $request->has_param('bidconstruction_file2')?absint($request->get_param('bidconstruction_file2')):'';
		$bidconstruction_file3 = $request->has_param('bidconstruction_file3')?absint($request->get_param('bidconstruction_file3')):'';
		$bidconstruction_file4 = $request->has_param('bidconstruction_file4')?absint($request->get_param('bidconstruction_file4')):'';
		$bidconstruction_file5 = $request->has_param('bidconstruction_file5')?absint($request->get_param('bidconstruction_file5')):'';
		$bidconstruction_file6 = $request->has_param('bidconstruction_file6')?absint($request->get_param('bidconstruction_file6')):'';
		$bidconstruction_file7 = $request->has_param('bidconstruction_file7')?absint($request->get_param('bidconstruction_file7')):'';
		$bidconstruction_file8 = $request->has_param('bidconstruction_file8')?absint($request->get_param('bidconstruction_file8')):'';
		$bidconstruction_file9 = $request->has_param('bidconstruction_file9')?absint($request->get_param('bidconstruction_file9')):'';
		$bidconstruction_file10 = $request->has_param('bidconstruction_file10')?absint($request->get_param('bidconstruction_file10')):'';
		$bidconstruction_contract = $request->has_param('bidconstruction_contract')?absint($request->get_param('bidconstruction_contract')):'';
		
		$data = $this->get_data($client);
		$bidconstruction_data = $this->item_data_from_data($bidconstruction, $data);

		$new_bidconstruction_data = [
			'required_content' => $required_content,
			'required_label' => $bidconstruction_required_label,
			'required' => $bidconstruction_required,
			'received_label' => $bidconstruction_received_label,
			'received' => $bidconstruction_received,
			'completed_label' => $bidconstruction_completed_label,
			'completed' => $bidconstruction_completed,
			'sent_label' => $bidconstruction_sent_label,
			'sent' => $bidconstruction_sent,
			'value' => $bidconstruction_value,
			'unit' => $bidconstruction_unit,
			'zalo' => $bidconstruction_zalo,
			'file1' => $bidconstruction_file1,
			'file2' => $bidconstruction_file2,
			'file3' => $bidconstruction_file3,
			'file4' => $bidconstruction_file4,
			'file5' => $bidconstruction_file5,
			'file6' => $bidconstruction_file6,
			'file7' => $bidconstruction_file7,
			'file8' => $bidconstruction_file8,
			'file9' => $bidconstruction_file9,
			'file10' => $bidconstruction_file10,
			'url' => $bidconstruction_url,
			'url2' => $bidconstruction_url2,
			'url3' => $bidconstruction_url3,
			'url4' => $bidconstruction_url4,
			'url5' => $bidconstruction_url5,
			'url6' => $bidconstruction_url6,
			'url7' => $bidconstruction_url7,
			'url8' => $bidconstruction_url8,
			'url9' => $bidconstruction_url9,
			'url10' => $bidconstruction_url10,
			'file_id' => ($bidconstruction_file_id!=0)?$bidconstruction_file_id:'',
			'contract' => $bidconstruction_contract,
		];

		if($new_bidconstruction_data['file_id']=='' || $new_bidconstruction_data['file_id']==0) {
			if(isset($bidconstruction_data['file_id']) && $bidconstruction_data['file_id']) wp_delete_attachment($bidconstruction_data['file_id'], true);
		}

		$data[$bidconstruction] = $new_bidconstruction_data;

		$this->set_data($client, $data);
		
		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}

	public function get_info(\WP_REST_Request $request) {
		$client = $request->get_param('client');
		$bidconstruction = $request->get_param('bidconstruction');

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$bidconstruction_post = get_post($bidconstruction);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$bidconstruction_post || $bidconstruction_post->post_type !== 'bidconstruction') {
			return $this->error( 'rest_bidconstruction_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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
			'contract' => '',
		];

		$default_data = $this->get_default_data($bidconstruction);

		$bidconstruction_data = $this->get_bidconstruction_data($bidconstruction, $client);

		$response_data['zalo'] = ($bidconstruction_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($bidconstruction_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response_data['zalo'] .= ($default_data['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default_data['zalo']).'" target="_blank">Zalo</a>':'';

		if($bidconstruction_data['file_id']) {
			$attachment_url = wp_get_attachment_url($bidconstruction_data['file_id']);
			if($attachment_url) {
				$response_data['file'] = '<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="'.esc_url(wp_get_attachment_url($bidconstruction_data['file_id'])).'" target="_blank">DỰ TOÁN</a>';
			}
		} elseif(isset($default_data['file']['attachment_id'])) {
			$attachment_url = wp_get_attachment_url($default_data['file']['attachment_id']);
			if($attachment_url) {
				$response_data['file'] = '<a class="btn-shadow btn btn-sm btn-primary fw-bold me-1" href="'.esc_url(wp_get_attachment_url($default_data['file']['attachment_id'])).'" target="_blank">DỰ TOÁN</a>';
			}
		}
		
		$response_data['required'] = (isset($bidconstruction_data['required']) && $bidconstruction_data['required']!='')?'<div class="bg-danger" title="'.esc_attr($bidconstruction_data['required_label']).'">'.esc_html(date('d/m', strtotime($bidconstruction_data['required']))).'</div>':'';
		$response_data['received'] = (isset($bidconstruction_data['received']) && $bidconstruction_data['received']!='')?'<div class="bg-danger" title="'.esc_attr($bidconstruction_data['received_label']).'">'.esc_html(date('d/m', strtotime($bidconstruction_data['received']))).'</div>':'';
		$response_data['completed'] = (isset($bidconstruction_data['completed']) && $bidconstruction_data['completed']!='')?'<div class="bg-danger" title="'.esc_attr($bidconstruction_data['completed_label']).'">'.esc_html(date('d/m', strtotime($bidconstruction_data['completed']))).'</div>':'';
		$response_data['sent'] = (isset($bidconstruction_data['sent']) && $bidconstruction_data['sent']!='')?'<div class="bg-danger" title="'.esc_attr($bidconstruction_data['sent_label']).'">'.esc_html(date('d/m', strtotime($bidconstruction_data['sent']))).'</div>':'';

		if($bidconstruction_data['contract']) {
			$response_data['contract'] = '<a class="btn btn-sm btn-danger btn-shadow fw-bold me-1" href="'.esc_url(wp_get_attachment_url($bidconstruction_data['contract'])).'" target="_blank">Hợp đồng</a>';
		}

		ob_start();
		
		if($bidconstruction_data['required_content']!='') {
			$required_content = '<div class="copy-text">'.wp_format_content($bidconstruction_data['required_content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-placement="top" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($required_content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response_data['required_content'] = ob_get_clean();

		ob_start();
		?>
		<div class="bidconstruction-title pt-3 mb-1 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $bidconstruction )); ?>
		</div>
		
		<?php

		if($default_data['value']!='') {
			$phone_number_2 = sanitize_phone_number($default_data['value']);
			?>
			<div class="bidconstruction-value mb-1 d-flex justify-content-center align-items-center flex-wrap">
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

		if($bidconstruction_data['value']!='') {
			$phone_number_2 = sanitize_phone_number($bidconstruction_data['value']);
			?>
			<div class="bidconstruction-value mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($bidconstruction_data['value']); ?></span>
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
		<div class="bidconstruction-unit mb-1">
			<div class="text-yellow fw-bold"><?php echo esc_html($default_data['unit']); ?></div>
		</div>
		<?php
		}

		if($bidconstruction_data['unit']) {
		?>
		<div class="bidconstruction-unit mb-1">
			<div class="text-red fw-bold"><?php echo esc_html($bidconstruction_data['unit']); ?></div>
		</div>
		<?php
		}

		?>

		<div class="d-flex flex-wrap justify-content-center bidconstruction-url mb-3">
			<?php
			if($bidconstruction_data['file1']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($bidconstruction_data['file1']))?>" target="_blank">Slice 1</a>
				<?php
			}
			if(isset($bidconstruction_data['url']) && $bidconstruction_data['url']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidconstruction_data['url'])?>" target="_blank">Link 1</a>
				<?php
			}
			if($bidconstruction_data['file2']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($bidconstruction_data['file2']))?>" target="_blank">Slice 2</a>
				<?php
			}
			if(isset($bidconstruction_data['url2']) && $bidconstruction_data['url2']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidconstruction_data['url2'])?>" target="_blank">Link 2</a>
				<?php
			}
			if($bidconstruction_data['file3']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($bidconstruction_data['file3']))?>" target="_blank">Slice 3</a>
				<?php
			}
			if(isset($bidconstruction_data['url3']) && $bidconstruction_data['url3']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidconstruction_data['url3'])?>" target="_blank">Link 3</a>
				<?php
			}
			if($bidconstruction_data['file4']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($bidconstruction_data['file4']))?>" target="_blank">Slice 4</a>
				<?php
			}
			if(isset($bidconstruction_data['url4']) && $bidconstruction_data['url4']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidconstruction_data['url4'])?>" target="_blank">Link 4</a>
				<?php
			}
			if($bidconstruction_data['file5']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($bidconstruction_data['file5']))?>" target="_blank">Slice 5</a>
				<?php
			}
			if(isset($bidconstruction_data['url5']) && $bidconstruction_data['url5']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidconstruction_data['url5'])?>" target="_blank">Link 5</a>
				<?php
			}
			if($bidconstruction_data['file6']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($bidconstruction_data['file6']))?>" target="_blank">Slice 6</a>
				<?php
			}
			if(isset($bidconstruction_data['url6']) && $bidconstruction_data['url6']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidconstruction_data['url6'])?>" target="_blank">Link 6</a>
				<?php
			}
			if($bidconstruction_data['file7']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($bidconstruction_data['file7']))?>" target="_blank">Slice 7</a>
				<?php
			}
			if(isset($bidconstruction_data['url7']) && $bidconstruction_data['url7']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidconstruction_data['url7'])?>" target="_blank">Link 7</a>
				<?php
			}
			if($bidconstruction_data['file8']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($bidconstruction_data['file8']))?>" target="_blank">Slice 8</a>
				<?php
			}
			if(isset($bidconstruction_data['url8']) && $bidconstruction_data['url8']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidconstruction_data['url8'])?>" target="_blank">Link 8</a>
				<?php
			}
			if($bidconstruction_data['file9']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($bidconstruction_data['file9']))?>" target="_blank">Slice 9</a>
				<?php
			}
			if(isset($bidconstruction_data['url9']) && $bidconstruction_data['url9']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidconstruction_data['url9'])?>" target="_blank">Link 9</a>
				<?php
			}
			if($bidconstruction_data['file10']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($bidconstruction_data['file10']))?>" target="_blank">Slice 10</a>
				<?php
			}
			if(isset($bidconstruction_data['url10']) && $bidconstruction_data['url10']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidconstruction_data['url10'])?>" target="_blank">Link 10</a>
				<?php
			}
			?>
		</div>
		<?php
		$response_data['info'] = ob_get_clean();

		// 4. Trả về kết quả thành công chuẩn RESTful JSON
		return $this->ok( $response_data );
	}

	public function get_edit_form(\WP_REST_Request $request) {
		$client = $request->get_param('client');
		$bidconstruction = $request->get_param('bidconstruction');

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$bidconstruction_post = get_post($bidconstruction);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$bidconstruction_post || $bidconstruction_post->post_type !== 'bidconstruction') {
			return $this->error( 'rest_bidconstruction_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$bidconstruction_data = $this->get_bidconstruction_data($bidconstruction, $client);

		$file_url = (isset($bidconstruction_data['file_id']) && $bidconstruction_data['file_id']!='')?wp_get_attachment_url($bidconstruction_data['file_id']):'';

		ob_start();
		?>
		<form id="frm-edit-bidconstruction" method="POST" action="" enctype="multipart/form-data">
			<input type="hidden" id="client" name="client" value="<?=$client?>">
			<input type="hidden" id="bidconstruction" name="bidconstruction" value="<?=$bidconstruction?>">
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
								],

							];
							wp_editor( $bidconstruction_data['required_content'], 'required_content', $settings);
							?>
							<input type="hidden" id="required_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($bidconstruction_data['required_label']!='')?esc_html($bidconstruction_data['required_label']):''; ?>" name="bidconstruction_required_label" id="bidconstruction_required_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo ($bidconstruction_data['required']!='')?esc_html(date('Y-m-d', strtotime($bidconstruction_data['required']))):''; ?>" name="bidconstruction_required" id="bidconstruction_required">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($bidconstruction_data['received_label']!='')?esc_html($bidconstruction_data['received_label']):''; ?>" name="bidconstruction_received_label" id="bidconstruction_received_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo ($bidconstruction_data['received']!='')?esc_html(date('Y-m-d', strtotime($bidconstruction_data['received']))):''; ?>" name="bidconstruction_received" id="bidconstruction_received">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($bidconstruction_data['completed_label']!='')?esc_html($bidconstruction_data['completed_label']):''; ?>" name="bidconstruction_completed_label" id="bidconstruction_completed_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo ($bidconstruction_data['completed']!='')?esc_html(date('Y-m-d', strtotime($bidconstruction_data['completed']))):''; ?>" name="bidconstruction_completed" id="bidconstruction_completed">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($bidconstruction_data['sent_label']!='')?esc_html($bidconstruction_data['sent_label']):''; ?>" name="bidconstruction_sent_label" id="bidconstruction_sent_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo ($bidconstruction_data['sent']!='')?esc_html(date('Y-m-d', strtotime($bidconstruction_data['sent']))):''; ?>" name="bidconstruction_sent" id="bidconstruction_sent">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại
								<input type="text" id="bidconstruction_value" name="bidconstruction_value" class="form-control" value="<?php echo esc_attr($bidconstruction_data['value']); ?>">
							</div>
							<div class="mb-3">
								Người kết nối
								<input type="text" id="bidconstruction_unit" name="bidconstruction_unit" class="form-control" value="<?php echo esc_attr($bidconstruction_data['unit']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo
								<input type="text" id="bidconstruction_zalo" name="bidconstruction_zalo" class="form-control" value="<?php echo esc_attr($bidconstruction_data['zalo']); ?>">
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="">
				<div class="row">
					<div class="col mb-3">
						Slice 1
						<div class="bidconstruction-file-upload-wrap d-flex border p-1">
							<input type="hidden" class="bidconstruction_file" name="bidconstruction_file1" value="<?php echo ($bidconstruction_data['file1'])?absint($bidconstruction_data['file1']):''; ?>">
							<div class="flex-grow-1 file_preview">
								<div class="d-flex align-items-start flex-wrap">
									<span class="filename">
									<?php
									if($bidconstruction_data['file1']) {
										echo esc_html(basename(wp_get_attachment_url($bidconstruction_data['file1'])));
									}
									?>
									</span>
									<a href="javascript:;" class="fileremove text-red ms-2<?php echo ($bidconstruction_data['file1'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
								</div>
							</div>
							<div class=""><button type="button" class="btn btn-sm btn-danger bidconstruction_file_upload_button text-nowrap">Tải lên</button></div>
						</div>
					</div>
					<div class="col mb-3">
						Link dự toán 1
						<input type="text" id="bidconstruction_url" name="bidconstruction_url" class="form-control" value="<?php echo ($bidconstruction_data['url'])?esc_url($bidconstruction_data['url']):''; ?>">
					</div>
				</div>
				<div class="row">
					<div class="col mb-3">
						Slice 2
						<div class="bidconstruction-file-upload-wrap d-flex border p-1">
							<input type="hidden" class="bidconstruction_file" name="bidconstruction_file2" value="<?php echo ($bidconstruction_data['file2'])?absint($bidconstruction_data['file2']):''; ?>">
							<div class="flex-grow-1 file_preview">
								<div class="d-flex align-items-start flex-wrap">
									<span class="filename">
									<?php
									if($bidconstruction_data['file2']) {
										echo esc_html(basename(wp_get_attachment_url($bidconstruction_data['file2'])));
									}
									?>
									</span>
									<a href="javascript:;" class="fileremove text-red ms-2<?php echo ($bidconstruction_data['file2'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
								</div>
							</div>
							<div class=""><button type="button" class="btn btn-sm btn-danger bidconstruction_file_upload_button text-nowrap">Tải lên</button></div>
						</div>
					</div>
					<div class="col mb-3">
						Link dự toán 2
						<input type="text" id="bidconstruction_url2" name="bidconstruction_url2" class="form-control" value="<?php echo ($bidconstruction_data['url2'])?esc_url($bidconstruction_data['url2']):''; ?>">
					</div>
				</div>
				<div class="row">
					<div class="col mb-3">
						Slice 3
						<div class="bidconstruction-file-upload-wrap d-flex border p-1">
							<input type="hidden" class="bidconstruction_file" name="bidconstruction_file3" value="<?php echo ($bidconstruction_data['file3'])?absint($bidconstruction_data['file3']):''; ?>">
							<div class="flex-grow-1 file_preview">
								<div class="d-flex align-items-start flex-wrap">
									<span class="filename">
									<?php
									if($bidconstruction_data['file3']) {
										echo esc_html(basename(wp_get_attachment_url($bidconstruction_data['file3'])));
									}
									?>
									</span>
									<a href="javascript:;" class="fileremove text-red ms-2<?php echo ($bidconstruction_data['file3'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
								</div>
							</div>
							<div class=""><button type="button" class="btn btn-sm btn-danger bidconstruction_file_upload_button text-nowrap">Tải lên</button></div>
						</div>
					</div>
					<div class="col mb-3">
						Link dự toán 3
						<input type="text" id="bidconstruction_url3" name="bidconstruction_url3" class="form-control" value="<?php echo ($bidconstruction_data['url3'])?esc_url($bidconstruction_data['url3']):''; ?>">
					</div>
				</div>
				<div class="row">
					<div class="col mb-3">
						Slice 4
						<div class="bidconstruction-file-upload-wrap d-flex border p-1">
							<input type="hidden" class="bidconstruction_file" name="bidconstruction_file4" value="<?php echo ($bidconstruction_data['file4'])?absint($bidconstruction_data['file4']):''; ?>">
							<div class="flex-grow-1 file_preview">
								<div class="d-flex align-items-start flex-wrap">
									<span class="filename">
									<?php
									if($bidconstruction_data['file4']) {
										echo esc_html(basename(wp_get_attachment_url($bidconstruction_data['file4'])));
									}
									?>
									</span>
									<a href="javascript:;" class="fileremove text-red ms-2<?php echo ($bidconstruction_data['file4'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
								</div>
							</div>
							<div class=""><button type="button" class="btn btn-sm btn-danger bidconstruction_file_upload_button text-nowrap">Tải lên</button></div>
						</div>
					</div>
					<div class="col mb-3">
						Link dự toán 4
						<input type="text" id="bidconstruction_url4" name="bidconstruction_url4" class="form-control" value="<?php echo ($bidconstruction_data['url4'])?esc_url($bidconstruction_data['url4']):''; ?>">
					</div>
				</div>
				<div class="row">
					<div class="col mb-3">
						Slice 5
						<div class="bidconstruction-file-upload-wrap d-flex border p-1">
							<input type="hidden" class="bidconstruction_file" name="bidconstruction_file5" value="<?php echo ($bidconstruction_data['file5'])?absint($bidconstruction_data['file5']):''; ?>">
							<div class="flex-grow-1 file_preview">
								<div class="d-flex align-items-start flex-wrap">
									<span class="filename">
									<?php
									if($bidconstruction_data['file5']) {
										echo esc_html(basename(wp_get_attachment_url($bidconstruction_data['file5'])));
									}
									?>
									</span>
									<a href="javascript:;" class="fileremove text-red ms-2<?php echo ($bidconstruction_data['file5'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
								</div>
							</div>
							<div class=""><button type="button" class="btn btn-sm btn-danger bidconstruction_file_upload_button text-nowrap">Tải lên</button></div>
						</div>
					</div>
					<div class="col mb-3">
						Link dự toán 5
						<input type="text" id="bidconstruction_url5" name="bidconstruction_url5" class="form-control" value="<?php echo ($bidconstruction_data['url5'])?esc_url($bidconstruction_data['url5']):''; ?>">
					</div>
				</div>
				<div class="row">
					<div class="col mb-3">
						Slice 6
						<div class="bidconstruction-file-upload-wrap d-flex border p-1">
							<input type="hidden" class="bidconstruction_file" name="bidconstruction_file6" value="<?php echo ($bidconstruction_data['file6'])?absint($bidconstruction_data['file6']):''; ?>">
							<div class="flex-grow-1 file_preview">
								<div class="d-flex align-items-start flex-wrap">
									<span class="filename">
									<?php
									if($bidconstruction_data['file6']) {
										echo esc_html(basename(wp_get_attachment_url($bidconstruction_data['file6'])));
									}
									?>
									</span>
									<a href="javascript:;" class="fileremove text-red ms-2<?php echo ($bidconstruction_data['file6'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
								</div>
							</div>
							<div class=""><button type="button" class="btn btn-sm btn-danger bidconstruction_file_upload_button text-nowrap">Tải lên</button></div>
						</div>
					</div>
					<div class="col mb-3">
						Link dự toán 6
						<input type="text" id="bidconstruction_url6" name="bidconstruction_url6" class="form-control" value="<?php echo ($bidconstruction_data['url6'])?esc_url($bidconstruction_data['url6']):''; ?>">
					</div>
				</div>
				<div class="row">
					<div class="col mb-3">
						Slice 7
						<div class="bidconstruction-file-upload-wrap d-flex border p-1">
							<input type="hidden" class="bidconstruction_file" name="bidconstruction_file7" value="<?php echo ($bidconstruction_data['file7'])?absint($bidconstruction_data['file7']):''; ?>">
							<div class="flex-grow-1 file_preview">
								<div class="d-flex align-items-start flex-wrap">
									<span class="filename">
									<?php
									if($bidconstruction_data['file7']) {
										echo esc_html(basename(wp_get_attachment_url($bidconstruction_data['file7'])));
									}
									?>
									</span>
									<a href="javascript:;" class="fileremove text-red ms-2<?php echo ($bidconstruction_data['file7'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
								</div>
							</div>
							<div class=""><button type="button" class="btn btn-sm btn-danger bidconstruction_file_upload_button text-nowrap">Tải lên</button></div>
						</div>
					</div>
					<div class="col mb-3">
						Link dự toán 7
						<input type="text" id="bidconstruction_url7" name="bidconstruction_url7" class="form-control" value="<?php echo ($bidconstruction_data['url7'])?esc_url($bidconstruction_data['url7']):''; ?>">
					</div>
				</div>
				<div class="row">
					<div class="col mb-3">
						Slice 8
						<div class="bidconstruction-file-upload-wrap d-flex border p-1">
							<input type="hidden" class="bidconstruction_file" name="bidconstruction_file8" value="<?php echo ($bidconstruction_data['file8'])?absint($bidconstruction_data['file8']):''; ?>">
							<div class="flex-grow-1 file_preview">
								<div class="d-flex align-items-start flex-wrap">
									<span class="filename">
									<?php
									if($bidconstruction_data['file8']) {
										echo esc_html(basename(wp_get_attachment_url($bidconstruction_data['file8'])));
									}
									?>
									</span>
									<a href="javascript:;" class="fileremove text-red ms-2<?php echo ($bidconstruction_data['file8'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
								</div>
							</div>
							<div class=""><button type="button" class="btn btn-sm btn-danger bidconstruction_file_upload_button text-nowrap">Tải lên</button></div>
						</div>
					</div>
					<div class="col mb-3">
						Link dự toán 8
						<input type="text" id="bidconstruction_url8" name="bidconstruction_url8" class="form-control" value="<?php echo ($bidconstruction_data['url8'])?esc_url($bidconstruction_data['url8']):''; ?>">
					</div>
				</div>
				<div class="row">
					<div class="col mb-3">
						Slice 9
						<div class="bidconstruction-file-upload-wrap d-flex border p-1">
							<input type="hidden" class="bidconstruction_file" name="bidconstruction_file9" value="<?php echo ($bidconstruction_data['file9'])?absint($bidconstruction_data['file9']):''; ?>">
							<div class="flex-grow-1 file_preview">
								<div class="d-flex align-items-start flex-wrap">
									<span class="filename">
									<?php
									if($bidconstruction_data['file9']) {
										echo esc_html(basename(wp_get_attachment_url($bidconstruction_data['file9'])));
									}
									?>
									</span>
									<a href="javascript:;" class="fileremove text-red ms-2<?php echo ($bidconstruction_data['file9'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
								</div>
							</div>
							<div class=""><button type="button" class="btn btn-sm btn-danger bidconstruction_file_upload_button text-nowrap">Tải lên</button></div>
						</div>
					</div>
					<div class="col mb-3">
						Link dự toán 9
						<input type="text" id="bidconstruction_url9" name="bidconstruction_url9" class="form-control" value="<?php echo ($bidconstruction_data['url9'])?esc_url($bidconstruction_data['url9']):''; ?>">
					</div>
				</div>
				<div class="row">
					<div class="col mb-3">
						Slice 10
						<div class="bidconstruction-file-upload-wrap d-flex border p-1">
							<input type="hidden" class="bidconstruction_file" name="bidconstruction_file10" value="<?php echo ($bidconstruction_data['file10'])?absint($bidconstruction_data['file10']):''; ?>">
							<div class="flex-grow-1 file_preview">
								<div class="d-flex align-items-start flex-wrap">
									<span class="filename">
									<?php
									if($bidconstruction_data['file10']) {
										echo esc_html(basename(wp_get_attachment_url($bidconstruction_data['file10'])));
									}
									?>
									</span>
									<a href="javascript:;" class="fileremove text-red ms-2<?php echo ($bidconstruction_data['file10'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
								</div>
							</div>
							<div class=""><button type="button" class="btn btn-sm btn-danger bidconstruction_file_upload_button text-nowrap">Tải lên</button></div>
						</div>
					</div>
					<div class="col mb-3">
						Link dự toán 10
						<input type="text" id="bidconstruction_url10" name="bidconstruction_url10" class="form-control" value="<?php echo ($bidconstruction_data['url10'])?esc_url($bidconstruction_data['url10']):''; ?>">
					</div>
				</div>
			</div>
			<div class="mb-3">
				<div class="form-label mb-1">File dữ liệu</div>
				<div class="row row-cols-2 g-0 p-2 border rounded-2">
					<div class="col">
						<div id="attachment-uploaded">
							<input type="hidden" id="bidconstruction_file_id" name="bidconstruction_file_id" value="<?=esc_attr($bidconstruction_data['file_id'])?>">
							<div class="input-group input-group-sm">
								<div class="form-control text-truncate">
									<?php
									if($file_url) {
										echo esc_html(basename($file_url));
									}
									?>	
								</div>
								<button class="btn btn-sm btn-warning" id="bidconstruction_remove_file" type="button" <?php disabled( '', $bidconstruction_data['file_id'], true ); ?>>Xóa file</button>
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
					<label class="col d-block ps-5" for="bidconstruction_file">
						<div class="input-group input-group-sm">
							<div class="form-control text-nowrap text-truncate">Chọn file cần tải lên</div>
							<span class="btn btn-primary">Bấm tải lên</span>
						</div>
						<div style="width: 0;height: 0;overflow: hidden;">
							<input type="file" id="bidconstruction_file" name="bidconstruction_file" class="form-control">
						</div>
					</label>
				</div>
			</div>
			<div class="mb-3">
				File hợp đồng
				<div class="bidconstruction-file-upload-wrap d-flex border p-1">
					<input type="hidden" class="bidconstruction_file" name="bidconstruction_contract" value="<?php echo ($bidconstruction_data['contract'])?absint($bidconstruction_data['contract']):''; ?>">
					<div class="flex-grow-1 file_preview">
						<div class="d-flex align-items-start flex-wrap">
							<span class="filename">
							<?php
							if($bidconstruction_data['contract']) {
								echo esc_html(basename(wp_get_attachment_url($bidconstruction_data['contract'])));
							}
							?>
							</span>
							<a href="javascript:;" class="fileremove text-red ms-2<?php echo ($bidconstruction_data['contract'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
						</div>
					</div>
					<div class=""><button type="button" class="btn btn-sm btn-danger bidconstruction_file_upload_button text-nowrap">Tải lên</button></div>
				</div>
			</div>
			<div id="edit-bidconstruction-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-bidconstruction-submit">Lưu lại</button>
			</div>
		</form>
		<?php
		$form = ob_get_clean();

		return $this->ok( [
					'form' => $form
				] );
	}

	public function get_default_data($bidconstruction) {
		return [
			'content' => fw_get_db_post_option($bidconstruction, 'bidconstruction_content'),
			'content_voice' => fw_get_db_post_option($bidconstruction, 'bidconstruction_content_voice'),
			'value' => fw_get_db_post_option($bidconstruction, 'bidconstruction_value'),
			'unit' => fw_get_db_post_option($bidconstruction, 'bidconstruction_unit'),
			'zalo' => fw_get_db_post_option($bidconstruction, 'bidconstruction_zalo'),
			'url' => fw_get_db_post_option($bidconstruction, 'bidconstruction_url'),
			'file' => fw_get_db_post_option($bidconstruction, 'bidconstruction_file'),
			'profile' => fw_get_db_post_option($bidconstruction, 'bidconstruction_profile'),
			'sample' => fw_get_db_post_option($bidconstruction, 'bidconstruction_sample'),
			'contract' => fw_get_db_post_option($bidconstruction, 'bidconstruction_contract'),
			'pcpath' => fw_get_db_post_option($bidconstruction, 'bidconstruction_pcpath'),
		];
	}

	public function get_data($client) {
		$data = get_term_meta($client, 'bidconstruction', true);
		if(!is_array($data)) $data = [];
		return $data;
	}

	public function set_data($client, $data) {
		return update_term_meta( $client, 'bidconstruction', $data );
	}

	public function get_bidconstruction_data($bidconstruction, $client) {
		$data = $this->get_data($client);
		return $this->item_data_from_data($bidconstruction, $data);
	}

	public function edit_modal() {
		$this->modal( 'edit-bidconstruction', [ 'static' => true ] );
		$this->modal( 'bidconstruction-data', [ 'body' => 'Đang tải...' ] );
	}

}
