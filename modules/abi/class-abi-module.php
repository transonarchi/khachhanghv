<?php
/**
 * Module "abi" (chuyển từ shortcode Unyson [abi]). Khai báo trong modules/abi/module.php.
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Abi_Module extends \HomeViet\Modules\View_Module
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
		'address'=>'',
		'phone'=>'',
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
		'url10'=>'',
		'file_id'=>'',
		'images'=>'',
	];


	public function rest_api_init() {
		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_abi_data' ], [ 'id' => $this->arg_id() ] );

		$this->route( 'attachment-delete', WP_REST_Server::DELETABLE, [ $this, 'attachment_delete' ], [ 'attachment' => $this->arg_id() ] );

		$this->route( 'edit-form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [
			'abi_type' => $this->arg_id(),
			'abi' => $this->arg_id(),
		] );

		$this->route( 'get-info', WP_REST_Server::READABLE, [ $this, 'get_info' ], [
			'abi_type' => $this->arg_id(),
			'abi' => $this->arg_id(),
		] );

		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_abi' ] );

		$this->route( 'check_uploaded_chunks', WP_REST_Server::CREATABLE, [ $this, 'check_uploaded_chunks' ] );

		$this->route( 'chunk_upload', WP_REST_Server::CREATABLE, [ $this, 'chunk_upload' ], [
			'abi_type' => $this->arg_id(),
			'abi' => $this->arg_id(),
			'chunkIndex' => $this->arg_id(),
			'totalChunks' => $this->arg_id(),
		] );

		$this->route( 'toggle-show', WP_REST_Server::CREATABLE, [ $this, 'abi_toggle_show' ], [
			'abi_type' => $this->arg_id(),
			'abi' => $this->arg_id(),
		] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'abi_toggle' ], [
			'abi_type' => $this->arg_id(),
			'abi' => $this->arg_id(),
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
		$abi_type = $request->has_param('abi_type')?absint($request->get_param('abi_type')):0;
		$abi = $request->has_param('abi')?absint($request->get_param('abi')):0;
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['file_id', 'images'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$abi_type_term = get_term_by( 'term_id', $abi_type, 'abi_type' );
		$abi_post = get_post($abi);

		if ($abi_type_term === false) {
			return $this->error( 'rest_abi_type_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$abi_post || $abi_post->post_type !== 'abi') {
			return $this->error( 'rest_abi_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$attachment_id) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$data = $this->get_data($abi_type);
		$abi_data = $this->item_data_from_data($abi, $data);

		// Chỉ xóa tệp đang thuộc đúng phần tử này, tránh xóa nhầm tệp bất kỳ trong Media
		if (!$this->attachment_in_item($attachment_id, $abi_data, $option)) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không thuộc phần tử này hoặc đã bị xóa trước đó.', 404 );
		}

		$deleted = wp_delete_attachment( $attachment_id, true );

		if ($option=='images') {
			$images = $abi_data['images'];
			$key = array_search($attachment_id, $images);
			if ($key !== false) {
				unset($images[$key]);
			}
			$abi_data[$option] = array_values($images);
		} else {
			$abi_data[$option] = '';
		}

		$data[$abi] = $abi_data;
		$this->set_data($abi_type, $data);

		return $this->ok( $deleted );
	}

	public function fetch_abi_data(\WP_REST_Request $request) {
		$id = ($request->has_param('id'))?absint($request->get_param('id')):0;

		if (!$id) {
			return $this->error( 'rest_abi_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$abi = get_post($id);

		if (!$abi || $abi->post_type !== 'abi') {
			return $this->error( 'rest_abi_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$abi_types = get_terms([
			'taxonomy' => 'abi_type',
			'hide_empty' => false,
			//'fields' => 'ids',
		]);
		
		$has_data = false;

		ob_start();
		echo '<table class="abi-data table table-striped table-hover table-bordered">';
		foreach ($abi_types as $abi_type) {
			$abi_data = $this->get_abi_data($id, $abi_type->term_id);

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
			// 'url10'=>'',
			// 'file_id'=>'',
			// 'images'=>'',
			
			if(
				empty($abi_data['zalo']) && 
				empty($abi_data['url0']) && 
				empty($abi_data['url1']) && 
				empty($abi_data['url2']) &&
				empty($abi_data['url3']) &&
				empty($abi_data['url4']) &&
				empty($abi_data['url5']) &&
				empty($abi_data['url6']) &&
				empty($abi_data['url7']) &&
				empty($abi_data['url8']) &&
				empty($abi_data['url9']) &&
				empty($abi_data['url10']) &&
				!($abi_data['file_id']>0) &&
				empty($abi_data['images'])
			) {
				continue;
			}

			$has_data = true;
			?>
			<tr class="table-dark">
				<td colspan="2">
					<h6 class="text-uppercase fw-bold p-0 m-0"><?=esc_html($abi_type->name)?></h6>
				</td>
			</tr>
			<tr>
				<td width="150">Link nhóm zalo:</td>
				<td><a href="<?=esc_url($abi_data['zalo'])?>" target="_blank"><?=esc_url($abi_data['zalo'])?></a></td>
			</tr>
			<tr>
				<td>Link media:</td>
				<td><a href="<?=esc_url($abi_data['url0'])?>" target="_blank"><?=esc_url($abi_data['url0'])?></a></td>
			</tr>
			<tr>
				<td>Link 1:</td>
				<td><a href="<?=esc_url($abi_data['url1'])?>" target="_blank"><?=esc_url($abi_data['url1'])?></a></td>
			</tr>
			<tr>
				<td>Link 2:</td>
				<td><a href="<?=esc_url($abi_data['url2'])?>" target="_blank"><?=esc_url($abi_data['url2'])?></a></td>
			</tr>
			<tr>
				<td>Link 3:</td>
				<td><a href="<?=esc_url($abi_data['url3'])?>" target="_blank"><?=esc_url($abi_data['url3'])?></a></td>
			</tr>
			<tr>
				<td>Link 4:</td>
				<td><a href="<?=esc_url($abi_data['url4'])?>" target="_blank"><?=esc_url($abi_data['url4'])?></a></td>
			</tr>
			<tr>
				<td>Link 5:</td>
				<td><a href="<?=esc_url($abi_data['url5'])?>" target="_blank"><?=esc_url($abi_data['url5'])?></a></td>
			</tr>
			<tr>
				<td>Link 6:</td>
				<td><a href="<?=esc_url($abi_data['url6'])?>" target="_blank"><?=esc_url($abi_data['url6'])?></a></td>
			</tr>
			<tr>
				<td>Link 7:</td>
				<td><a href="<?=esc_url($abi_data['url7'])?>" target="_blank"><?=esc_url($abi_data['url7'])?></a></td>
			</tr>
			<tr>
				<td>Link 8:</td>
				<td><a href="<?=esc_url($abi_data['url8'])?>" target="_blank"><?=esc_url($abi_data['url8'])?></a></td>
			</tr>
			<tr>
				<td>Link 9:</td>
				<td><a href="<?=esc_url($abi_data['url9'])?>" target="_blank"><?=esc_url($abi_data['url9'])?></a></td>
			</tr>
			<tr>
				<td>Link 10:</td>
				<td><a href="<?=esc_url($abi_data['url10'])?>" target="_blank"><?=esc_url($abi_data['url10'])?></a></td>
			</tr>
			
			<tr>
				<td>File dữ liệu:</td>
				<td>
				<?php
				if($abi_data['file_id']>0) {
					$attachment_url = wp_get_attachment_url($abi_data['file_id']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$abi_data['file_id']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-abi_type="<?=$abi_type->term_id?>" data-option="file_id" data-abi="<?=$id?>" data-attachment="<?=$abi_data['file_id']?>" data-basename="<?=esc_attr($basename)?>" class="abi-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<?php
			if(!empty($abi_data['images'])) {
				foreach ($abi_data['images'] as $key => $attachment_id) {
					$attachment_url = wp_get_attachment_url($attachment_id);
					$basename = ($attachment_url) ? basename($attachment_url) : '-';
					?>
					<tr>
						<?php
						if($key==0) {
							?>
							<td rowspan="<?=count($abi_data['images'])?>" class="align-middle">Các ảnh:</td>
							<?php
						}
						?>
						
						<td>
							<div class="attachment-wrap attachment-wrap-<?=$attachment_id?>">
								<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
								<button type="button" data-abi_type="<?=$abi_type->term_id?>" data-option="images" data-abi="<?=$id?>" data-attachment="<?=$attachment_id?>" data-basename="<?=esc_attr($basename)?>" class="abi-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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

	public function abi_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'abi_removed', [ 'param' => 'abi_type', 'taxonomy' => 'abi_type', 'error' => 'rest_abi_type_not_found' ] );
	}

	public function abi_toggle_show( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'abi_show', [ 'param' => 'abi_type', 'taxonomy' => 'abi_type', 'error' => 'rest_abi_type_not_found' ] );
	}

	public function get_info(\WP_REST_Request $request) {
		$abi_type = $request->has_param('abi_type')?absint($request->get_param('abi_type')):0;
		$abi = $request->has_param('abi')?absint($request->get_param('abi')):0;

		$abi_type_term = get_term_by( 'term_id', $abi_type, 'abi_type' );
		$abi_post = get_post($abi);
		
		if ($abi_type_term === false) {
			return $this->error( 'rest_abi_type_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$abi_post || $abi_post->post_type !== 'abi') {
			return $this->error( 'rest_abi_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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
		
		$default_data = $this->get_default_data($abi);

		$abi_data = $this->get_abi_data($abi, $abi_type);

		$response['zalo'] = ($abi_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($abi_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response['zalo'] .= ($default_data['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default_data['zalo']).'" target="_blank">Zalo</a>':'';

		$response['file'] = ($abi_data['file_id'])?'<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="'.esc_url(wp_get_attachment_url($abi_data['file_id'])).'" target="_blank">TẢI FILE</a>':'';
		
		$response['proc1'] = (isset($abi_data['proc1']) && $abi_data['proc1']!='')?'<div class="bg-danger" title="'.esc_attr($abi_data['proc1_label']).'">'.esc_html(date('d/m', strtotime($abi_data['proc1']))).'</div>':'';
		$response['proc2'] = (isset($abi_data['proc2']) && $abi_data['proc2']!='')?'<div class="bg-danger" title="'.esc_attr($abi_data['proc2_label']).'">'.esc_html(date('d/m', strtotime($abi_data['proc2']))).'</div>':'';
		$response['proc3'] = (isset($abi_data['proc3']) && $abi_data['proc3']!='')?'<div class="bg-danger" title="'.esc_attr($abi_data['proc3_label']).'">'.esc_html(date('d/m', strtotime($abi_data['proc3']))).'</div>':'';
		$response['proc4'] = (isset($abi_data['proc4']) && $abi_data['proc4']!='')?'<div class="bg-danger" title="'.esc_attr($abi_data['proc4_label']).'">'.esc_html(date('d/m', strtotime($abi_data['proc4']))).'</div>':'';
		
		if($abi_data['url0']) {
			ob_start();
			$url_parse = parse_url($abi_data['url0']);
			if(isset($url_parse['path'])) {
				$folder_cat_slug = str_replace('/folder/', '', $url_parse['path']);
				?>
				<a class="media_url media_url_specific btn btn-sm btn-secondary btn-shadow fw-bold me-1 mt-2" href="<?=esc_url($abi_data['url0'])?>" data-slug="<?=esc_attr($folder_cat_slug)?>" target="_blank">Media</a>
				<?php
			}
			$response['url0'] = ob_get_clean();
		}

		ob_start();
		
		if($abi_data['content']!='') {
			$content = '<div class="copy-text">'.wp_format_content($abi_data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response['content'] = ob_get_clean();

		if($abi_data['images']) {
			ob_start();
			foreach ($abi_data['images'] as $index => $attachment_id) {
				$full_src = wp_get_attachment_image_src( $attachment_id, 'full' );
				?>
				<a class="<?php echo ($index>0)?'d-none':'d-block w-100 h-100'; ?>" href="<?php echo esc_url($full_src[0]); ?>" data-pswp-width="<?=absint($full_src[1])?>" data-pswp-height="<?=absint($full_src[2])?>">
					<?php if($index==0) echo wp_get_attachment_image( $attachment_id, 'large', false, ['class'=>'object-fit-cover w-100 h-100'] ); ?>
				</a>
				<?php
			}
			$response['images'] = trim(ob_get_clean());
		}

		ob_start();
		?>
		<div class="abi-title pt-3 mb-1 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $abi )); ?>
		</div>
		<?php

		if($default_data['note']) {
			$phone_number_2 = sanitize_phone_number($default_data['note']);
			?>
			<div class="abi-note mb-1 d-flex justify-content-center align-items-center flex-wrap">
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

		if($abi_data['note']) {
			$phone_number_2 = sanitize_phone_number($abi_data['note']);
			?>
			<div class="abi-note mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($abi_data['note']); ?></span>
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

		if($abi_data['address']) {
			$phone_number_2 = sanitize_phone_number($abi_data['address']);
			?>
			<div class="abi-address mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($abi_data['address']); ?></span>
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

		if($abi_data['phone']) {
			$phone_number_2 = sanitize_phone_number($abi_data['phone']);
			?>
			<div class="abi-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($abi_data['phone']); ?></span>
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

		if($default_data['url1']!='' || $default_data['url2']!='' || $default_data['url3']!='' || $default_data['url4']!='' || $default_data['url5']!='' || $default_data['url6']!='' || $default_data['url7']!='' || $default_data['url8']!='' || $default_data['url9']!='' || $default_data['url10']!='') {
		?>
		<div class="d-flex flex-wrap justify-content-center abi-urls mb-2">
			<?php
			if($default_data['url1']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url1'])?>" target="_blank">Link 1</a>
				<?php
			}

			if($default_data['url2']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url2'])?>" target="_blank">Link 2</a>
				<?php
			}

			if($default_data['url3']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url3'])?>" target="_blank">Link 3</a>
				<?php
			}

			if($default_data['url4']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url4'])?>" target="_blank">Link 4</a>
				<?php
			}

			if($default_data['url5']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url5'])?>" target="_blank">Link 5</a>
				<?php
			}

			if($default_data['url6']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url6'])?>" target="_blank">Link 6</a>
				<?php
			}

			if($default_data['url7']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url7'])?>" target="_blank">Link 7</a>
				<?php
			}

			if($default_data['url8']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url8'])?>" target="_blank">Link 8</a>
				<?php
			}

			if($default_data['url9']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url9'])?>" target="_blank">Link 9</a>
				<?php
			}

			if($default_data['url10']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url10'])?>" target="_blank">Link 10</a>
				<?php
			}
			?>
		</div>
		<?php
		}
		
		if($abi_data['url1']!='' || $abi_data['url2']!='' || $abi_data['url3']!='' || $abi_data['url4']!='' || $abi_data['url5']!='' || $abi_data['url6']!='' || $abi_data['url7']!='' || $abi_data['url8']!='' || $abi_data['url9']!='' || $abi_data['url10']!='') {
		?>
		<div class="d-flex flex-wrap justify-content-center abi-urls mb-2">
			<?php
			if($abi_data['url1']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($abi_data['url1'])?>" target="_blank">Link 1</a>
				<?php
			}

			if($abi_data['url2']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($abi_data['url2'])?>" target="_blank">Link 2</a>
				<?php
			}

			if($abi_data['url3']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($abi_data['url3'])?>" target="_blank">Link 3</a>
				<?php
			}

			if($abi_data['url4']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($abi_data['url4'])?>" target="_blank">Link 4</a>
				<?php
			}

			if($abi_data['url5']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($abi_data['url5'])?>" target="_blank">Link 5</a>
				<?php
			}

			if($abi_data['url6']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($abi_data['url6'])?>" target="_blank">Link 6</a>
				<?php
			}

			if($abi_data['url7']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($abi_data['url7'])?>" target="_blank">Link 7</a>
				<?php
			}

			if($abi_data['url8']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($abi_data['url8'])?>" target="_blank">Link 8</a>
				<?php
			}

			if($abi_data['url9']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($abi_data['url9'])?>" target="_blank">Link 9</a>
				<?php
			}

			if($abi_data['url10']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($abi_data['url10'])?>" target="_blank">Link 10</a>
				<?php
			}
			?>
		</div>
		<?php
		}	

		$response['info'] = ob_get_clean();
		
		return $this->ok( $response );
	}

	public function update_abi(\WP_REST_Request $request) {
		$abi_type = $request->has_param('abi_type')?absint($request->get_param('abi_type')):0;
		$abi = $request->has_param('abi')?absint($request->get_param('abi')):0;

		$abi_type_term = get_term_by( 'term_id', $abi_type, 'abi_type' );
		$abi_post = get_post($abi);
		
		if ($abi_type_term === false) {
			return $this->error( 'rest_abi_type_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$abi_post || $abi_post->post_type !== 'abi') {
			return $this->error( 'rest_abi_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$abi_content = $request->has_param('abi_content')?wp_kses_post($request->get_param('abi_content')):'';
		
		$abi_note = $request->has_param('abi_note')?sanitize_text_field($request->get_param('abi_note')):'';
		$abi_address = $request->has_param('abi_address')?sanitize_text_field($request->get_param('abi_address')):'';
		$abi_phone = $request->has_param('abi_phone')?sanitize_text_field($request->get_param('abi_phone')):'';
		
		$abi_zalo = $request->has_param('abi_zalo')?sanitize_text_field($request->get_param('abi_zalo')):'';
		$abi_url0 = $request->has_param('abi_url0')?sanitize_url($request->get_param('abi_url0')):'';
		$abi_url1 = $request->has_param('abi_url1')?sanitize_url($request->get_param('abi_url1')):'';
		$abi_url2 = $request->has_param('abi_url2')?sanitize_url($request->get_param('abi_url2')):'';
		$abi_url3 = $request->has_param('abi_url3')?sanitize_url($request->get_param('abi_url3')):'';
		$abi_url4 = $request->has_param('abi_url4')?sanitize_url($request->get_param('abi_url4')):'';
		$abi_url5 = $request->has_param('abi_url5')?sanitize_url($request->get_param('abi_url5')):'';
		$abi_url6 = $request->has_param('abi_url6')?sanitize_url($request->get_param('abi_url6')):'';
		$abi_url7 = $request->has_param('abi_url7')?sanitize_url($request->get_param('abi_url7')):'';
		$abi_url8 = $request->has_param('abi_url8')?sanitize_url($request->get_param('abi_url8')):'';
		$abi_url9 = $request->has_param('abi_url9')?sanitize_url($request->get_param('abi_url9')):'';
		$abi_url10 = $request->has_param('abi_url10')?sanitize_url($request->get_param('abi_url10')):'';
		
		$abi_file_id = $request->has_param('abi_file_id')?absint($request->get_param('abi_file_id')):'';
		
		$abi_proc1_label = $request->has_param('abi_proc1_label')?sanitize_text_field($request->get_param('abi_proc1_label')):'';
		$abi_proc1 = $request->has_param('abi_proc1')?sanitize_text_field($request->get_param('abi_proc1')):'';
		$abi_proc2_label = $request->has_param('abi_proc2_label')?sanitize_text_field($request->get_param('abi_proc2_label')):'';
		$abi_proc2 = $request->has_param('abi_proc2')?sanitize_text_field($request->get_param('abi_proc2')):'';
		$abi_proc3_label = $request->has_param('abi_proc3_label')?sanitize_text_field($request->get_param('abi_proc3_label')):'';
		$abi_proc3 = $request->has_param('abi_proc3')?sanitize_text_field($request->get_param('abi_proc3')):'';
		$abi_proc4_label = $request->has_param('abi_proc4_label')?sanitize_text_field($request->get_param('abi_proc4_label')):'';
		$abi_proc4 = $request->has_param('abi_proc4')?sanitize_text_field($request->get_param('abi_proc4')):'';
		$abi_images = $request->has_param('abi_images')?array_map('absint',$request->get_param('abi_images')):'';
		
		$data = $this->get_data($abi_type);
		$abi_data = $this->item_data_from_data($abi, $data);

		$new_abi_data = [
			'content' => $abi_content,
			'proc1_label' => $abi_proc1_label,
			'proc1' => $abi_proc1,
			'proc2_label' => $abi_proc2_label,
			'proc2' => $abi_proc2,
			'proc3_label' => $abi_proc3_label,
			'proc3' => $abi_proc3,
			'proc4_label' => $abi_proc4_label,
			'proc4' => $abi_proc4,
			'note' => $abi_note,
			'address' => $abi_address,
			'phone' => $abi_phone,
			'zalo' => $abi_zalo,
			'url0' => $abi_url0,
			'url1' => $abi_url1,
			'url2' => $abi_url2,
			'url3' => $abi_url3,
			'url4' => $abi_url4,
			'url5' => $abi_url5,
			'url6' => $abi_url6,
			'url7' => $abi_url7,
			'url8' => $abi_url8,
			'url9' => $abi_url9,
			'url10' => $abi_url10,
			'images' => $abi_images,
			'file_id' => ($abi_file_id!=0)?$abi_file_id:'',
		];

		if($new_abi_data['file_id']=='' || $new_abi_data['file_id']==0) {
			if(isset($abi_data['file_id']) && $abi_data['file_id']) wp_delete_attachment($abi_data['file_id'], true);
		}

		$data[$abi] = $new_abi_data;

		$this->set_data($abi_type, $data);
		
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

		$abi_type = $request->has_param('abi_type')?absint($request->get_param('abi_type')):0;
		$abi = $request->has_param('abi')?absint($request->get_param('abi')):0;

		$abi_type_term = get_term_by( 'term_id', $abi_type, 'abi_type' );
		$abi_post = get_post($abi);
		
		if ($abi_type_term === false) {
			return $this->error( 'rest_abi_type_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$abi_post || $abi_post->post_type !== 'abi') {
			return $this->error( 'rest_abi_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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

				$abi_data = $this->item_data_from_data($abi, $data);

				if($abi_data['file_id']) wp_delete_attachment($abi_data['file_id'], true);

				$abi_data['file_id'] = $attach_id;

				$data[$abi] = $abi_data;

				$this->set_data($abi_type, $data);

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
		$abi_type = $request->has_param('abi_type')?absint($request->get_param('abi_type')):0;
		$abi = $request->has_param('abi')?absint($request->get_param('abi')):0;

		$abi_type_term = get_term_by( 'term_id', $abi_type, 'abi_type' );
		$abi_post = get_post($abi);
		
		if ($abi_type_term === false) {
			return $this->error( 'rest_abi_type_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$abi_post || $abi_post->post_type !== 'abi') {
			return $this->error( 'rest_abi_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$abi_data = $this->get_abi_data($abi, $abi_type);

		$file_url = (isset($abi_data['file_id']) && $abi_data['file_id']!='')?wp_get_attachment_url($abi_data['file_id']):'';

		ob_start();
		?>
		<form id="frm-edit-abi" method="POST" action="" enctype="multipart/form-data">
			<input type="hidden" id="abi_type" name="abi_type" value="<?=$abi_type?>">
			<input type="hidden" id="abi" name="abi" value="<?=$abi?>">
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
							wp_editor( $abi_data['content'], 'abi_content', $settings);
							?>
							<input type="hidden" id="abi_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($abi_data['proc1_label']!='')?esc_html($abi_data['proc1_label']):''; ?>" name="abi_proc1_label" id="abi_proc1_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo ($abi_data['proc1']!='')?esc_html(date('Y-m-d', strtotime($abi_data['proc1']))):''; ?>" name="abi_proc1" id="abi_proc1">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($abi_data['proc2_label']!='')?esc_html($abi_data['proc2_label']):''; ?>" name="abi_proc2_label" id="abi_proc2_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo ($abi_data['proc2']!='')?esc_html(date('Y-m-d', strtotime($abi_data['proc2']))):''; ?>" name="abi_proc2" id="abi_proc2">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($abi_data['proc3_label']!='')?esc_html($abi_data['proc3_label']):''; ?>" name="abi_proc3_label" id="abi_proc3_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo ($abi_data['proc3']!='')?esc_html(date('Y-m-d', strtotime($abi_data['proc3']))):''; ?>" name="abi_proc3" id="abi_proc3">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($abi_data['proc4_label']!='')?esc_html($abi_data['proc4_label']):''; ?>" name="abi_proc4_label" id="abi_proc4_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo ($abi_data['proc4']!='')?esc_html(date('Y-m-d', strtotime($abi_data['proc4']))):''; ?>" name="abi_proc4" id="abi_proc4">
							</div>
							<div class="mb-3">
								Ghi chú
								<input type="text" id="abi_note" name="abi_note" class="form-control" value="<?php echo esc_attr($abi_data['note']); ?>">
							</div>
							<div class="mb-3">
								Địa chỉ
								<input type="text" id="abi_address" name="abi_address" class="form-control" value="<?php echo esc_attr($abi_data['address']); ?>">
							</div>
							<div class="mb-3">
								Số điện thoại
								<input type="text" id="abi_phone" name="abi_phone" class="form-control" value="<?php echo esc_attr($abi_data['phone']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo
								<input type="text" id="abi_zalo" name="abi_zalo" class="form-control" value="<?php echo esc_attr($abi_data['zalo']); ?>">
							</div>
							<div class="mb-3">
								Link media
								<input type="text" id="abi_url0" name="abi_url0" class="form-control" value="<?php echo ($abi_data['url0'])?esc_url($abi_data['url0']):''; ?>">
							</div>
							<div class="mb-3">
								Link 1
								<input type="text" id="abi_url1" name="abi_url1" class="form-control" value="<?php echo ($abi_data['url1'])?esc_url($abi_data['url1']):''; ?>">
							</div>
							<div class="mb-3">
								Link 2
								<input type="text" id="abi_url2" name="abi_url2" class="form-control" value="<?php echo ($abi_data['url2'])?esc_url($abi_data['url2']):''; ?>">
							</div>
							<div class="mb-3">
								Link 3
								<input type="text" id="abi_url3" name="abi_url3" class="form-control" value="<?php echo ($abi_data['url3'])?esc_url($abi_data['url3']):''; ?>">
							</div>
							<div class="mb-3">
								Link 4
								<input type="text" id="abi_url4" name="abi_url4" class="form-control" value="<?php echo ($abi_data['url4'])?esc_url($abi_data['url4']):''; ?>">
							</div>
							<div class="mb-3">
								Link 5
								<input type="text" id="abi_url5" name="abi_url5" class="form-control" value="<?php echo ($abi_data['url5'])?esc_url($abi_data['url5']):''; ?>">
							</div>
							<div class="mb-3">
								Link 6
								<input type="text" id="abi_url6" name="abi_url6" class="form-control" value="<?php echo ($abi_data['url6'])?esc_url($abi_data['url6']):''; ?>">
							</div>
							<div class="mb-3">
								Link 7
								<input type="text" id="abi_url7" name="abi_url7" class="form-control" value="<?php echo ($abi_data['url7'])?esc_url($abi_data['url7']):''; ?>">
							</div>
							<div class="mb-3">
								Link 8
								<input type="text" id="abi_url8" name="abi_url8" class="form-control" value="<?php echo ($abi_data['url8'])?esc_url($abi_data['url8']):''; ?>">
							</div>
							<div class="mb-3">
								Link 9
								<input type="text" id="abi_url9" name="abi_url9" class="form-control" value="<?php echo ($abi_data['url9'])?esc_url($abi_data['url9']):''; ?>">
							</div>
							<div class="mb-3">
								Link 10
								<input type="text" id="abi_url10" name="abi_url10" class="form-control" value="<?php echo ($abi_data['url10'])?esc_url($abi_data['url10']):''; ?>">
							</div>
						</div>
					</div>
				</div>
				<div class="mb-3">
					Slice ảnh
					<div class="upload_images_wrap border p-1">
						<div class="upload_images d-flex flex-wrap">
						<?php
						if($abi_data['images']) {
							foreach ($abi_data['images'] as $attachment_id) {
								?>
								<div class="upload_image border m-1 position-relative">
									<input type="hidden" class="upload_image_input" data-name="abi_images[]" name="abi_images[]" value="<?=absint($attachment_id)?>">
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
							<input type="hidden" class="upload_image_input" data-name="abi_images[]" value="">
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
								<input type="hidden" id="abi_file_id" name="abi_file_id" value="<?=esc_attr($abi_data['file_id'])?>">
								<div class="input-group input-group-sm">
									<div class="form-control text-truncate">
										<?php
										if($file_url) {
											echo esc_html(basename($file_url));
										}
										?>	
									</div>
									<button class="btn btn-sm btn-warning" id="abi_remove_file" type="button" <?php disabled( '', $file_url, true ); ?>>Xóa file</button>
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
						<label class="col d-block ps-5" for="abi_file">
							<div class="input-group input-group-sm">
								<div class="form-control text-nowrap text-truncate">Chọn file cần tải lên</div>
								<span class="btn btn-primary">Bấm tải lên</span>
							</div>
							<div style="width: 0;height: 0;overflow: hidden;">
								<input type="file" id="abi_file" name="abi_file" class="form-control">
							</div>
						</label>
					</div>
				</div>
			</div>
			<div id="edit-abi-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-abi-submit">Lưu lại</button>
			</div>
			
		</form>
		<?php
		$form = ob_get_clean();

		return $this->ok( [
					'form' => $form
				] );
	}

	public function get_default_data($abi) {
		return [
			'content' => fw_get_db_post_option($abi, 'abi_content'),
			'content_voice' => fw_get_db_post_option($abi, 'abi_content_voice'),
			'note' => fw_get_db_post_option($abi, 'abi_note'),
			'zalo' => fw_get_db_post_option($abi, 'abi_zalo'),
			'url' => fw_get_db_post_option($abi, 'abi_url'),
			'pcpath' => fw_get_db_post_option($abi, 'abi_pcpath'),
			'url1' => fw_get_db_post_option($abi, 'abi_url1'),
			'url2' => fw_get_db_post_option($abi, 'abi_url2'),
			'url3' => fw_get_db_post_option($abi, 'abi_url3'),
			'url4' => fw_get_db_post_option($abi, 'abi_url4'),
			'url5' => fw_get_db_post_option($abi, 'abi_url5'),
			'url6' => fw_get_db_post_option($abi, 'abi_url6'),
			'url7' => fw_get_db_post_option($abi, 'abi_url7'),
			'url8' => fw_get_db_post_option($abi, 'abi_url8'),
			'url9' => fw_get_db_post_option($abi, 'abi_url9'),
			'url10' => fw_get_db_post_option($abi, 'abi_url10'),
		];
	}

	public function get_data($abi_type) {
		$data = get_term_meta($abi_type, 'abi', true);
		if(!is_array($data)) $data = [];
		return $data;
	}

	public function set_data($abi_type, $data) {
		return update_term_meta( $abi_type, 'abi', $data );
	}

	public function get_abi_data($abi, $abi_type) {
		$data = $this->get_data($abi_type);
		return $this->item_data_from_data($abi, $data);
	}

	public function edit_modal() {
		$this->modal( 'edit-abi', [ 'static' => true ] );
		$this->modal( 'abi-data', [ 'body' => 'Đang tải...' ] );
	}

}
