<?php
/**
 * Module "bidopening" (chuyển từ shortcode Unyson [bidopening]). Khai báo trong modules/bidopening/module.php.
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Bidopening_Module extends \HomeViet\Modules\View_Module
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
		$this->route( 'edit-form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [ 'bidopening' => $this->arg_id() ] );

		$this->route( 'get-info', WP_REST_Server::READABLE, [ $this, 'get_info' ], [ 'bidopening' => $this->arg_id() ] );

		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_bidopening' ] );

		$this->route( 'check-uploaded-chunks', WP_REST_Server::READABLE, [ $this, 'check_uploaded_chunks' ] );

		$this->route( 'chunk-upload', WP_REST_Server::CREATABLE, [ $this, 'chunk_upload' ] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'bidopening_toggle' ], [ 'bidopening' => $this->arg_id() ] );

		$this->route( 'toggle-hide', WP_REST_Server::CREATABLE, [ $this, 'bidopening_toggle_hide' ], [ 'bidopening' => $this->arg_id() ] );

		$this->route( 'sort', WP_REST_Server::CREATABLE, [ $this, 'sort' ], [ 'ids' => $this->arg_ids() ] );

		$this->route( 'arrange-item', 'POST', [ $this, 'arrange_item' ], [
			'id' => $this->arg_id(),
			'ids' => $this->arg_ids(),
			'direction' => $this->arg_direction(),
		] );
	}

	
	public function bidopening_toggle_hide( \WP_REST_Request $request ) {
		return $this->rest_toggle_post_meta( $request, 'show' );
	}

	public function bidopening_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_post_meta( $request, 'removed' );
	}

	public function chunk_upload( \WP_REST_Request $request ) {
		$response_data = [
			'completed' => false,
			'file_id' => 0,
			'url' => '',
			'filename' => '',
			'msg' => ''
		];

		$bidopening = $request->has_param('bidopening')?absint($request->get_param('bidopening')):0;

		$bidopening_post = get_post($bidopening);

		if (!$bidopening_post || $bidopening_post->post_type !== 'bidopening') {
			return $this->error( 'rest_bidopening_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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
				$bidopening_data = $this->get_data($bidopening);

				if($bidopening_data['file_id']) $this->maybe_delete_attachment($bidopening_data['file_id']);

				$bidopening_data['file_id'] = $attach_id;

				$this->set_data($bidopening, $bidopening_data);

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

	public function update_bidopening( \WP_REST_Request $request ) {
		
		$bidopening = $request->has_param('bidopening')?absint($request->get_param('bidopening')):0;

		$bidopening_post = get_post($bidopening);

		if (!$bidopening_post || $bidopening_post->post_type !== 'bidopening') {
			return $this->error( 'rest_bidopening_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$bidopening_content = $request->has_param('bidopening_content')?wp_kses_post($request->get_param('bidopening_content')):'';
		
		$bidopening_note = $request->has_param('bidopening_note')?sanitize_text_field($request->get_param('bidopening_note')):'';
		$bidopening_address = $request->has_param('bidopening_address')?sanitize_text_field($request->get_param('bidopening_address')):'';
		$bidopening_phone = $request->has_param('bidopening_phone')?sanitize_text_field($request->get_param('bidopening_phone')):'';
		
		$bidopening_zalo = $request->has_param('bidopening_zalo')?sanitize_text_field($request->get_param('bidopening_zalo')):'';
		$bidopening_url0 = $request->has_param('bidopening_url0')?sanitize_url($request->get_param('bidopening_url0')):'';
		$bidopening_url1 = $request->has_param('bidopening_url1')?sanitize_url($request->get_param('bidopening_url1')):'';
		$bidopening_url2 = $request->has_param('bidopening_url2')?sanitize_url($request->get_param('bidopening_url2')):'';
		$bidopening_url3 = $request->has_param('bidopening_url3')?sanitize_url($request->get_param('bidopening_url3')):'';
		$bidopening_url4 = $request->has_param('bidopening_url4')?sanitize_url($request->get_param('bidopening_url4')):'';
		$bidopening_url5 = $request->has_param('bidopening_url5')?sanitize_url($request->get_param('bidopening_url5')):'';
		$bidopening_url6 = $request->has_param('bidopening_url6')?sanitize_url($request->get_param('bidopening_url6')):'';
		$bidopening_url7 = $request->has_param('bidopening_url7')?sanitize_url($request->get_param('bidopening_url7')):'';
		$bidopening_url8 = $request->has_param('bidopening_url8')?sanitize_url($request->get_param('bidopening_url8')):'';
		$bidopening_url9 = $request->has_param('bidopening_url9')?sanitize_url($request->get_param('bidopening_url9')):'';
		$bidopening_url10 = $request->has_param('bidopening_url10')?sanitize_url($request->get_param('bidopening_url10')):'';
		
		$bidopening_file_id = $request->has_param('bidopening_file_id')?absint($request->get_param('bidopening_file_id')):0;
		
		$bidopening_proc1_label = $request->has_param('bidopening_proc1_label')?sanitize_text_field($request->get_param('bidopening_proc1_label')):'';
		$bidopening_proc1 = $request->has_param('bidopening_proc1')?sanitize_text_field($request->get_param('bidopening_proc1')):'';
		$bidopening_proc2_label = $request->has_param('bidopening_proc2_label')?sanitize_text_field($request->get_param('bidopening_proc2_label')):'';
		$bidopening_proc2 = $request->has_param('bidopening_proc2')?sanitize_text_field($request->get_param('bidopening_proc2')):'';
		$bidopening_proc3_label = $request->has_param('bidopening_proc3_label')?sanitize_text_field($request->get_param('bidopening_proc3_label')):'';
		$bidopening_proc3 = $request->has_param('bidopening_proc3')?sanitize_text_field($request->get_param('bidopening_proc3')):'';
		$bidopening_proc4_label = $request->has_param('bidopening_proc4_label')?sanitize_text_field($request->get_param('bidopening_proc4_label')):'';
		$bidopening_proc4 = $request->has_param('bidopening_proc4')?sanitize_text_field($request->get_param('bidopening_proc4')):'';
		$bidopening_images = $request->has_param('bidopening_images')?$request->get_param('bidopening_images'):'';
		

		$bidopening_data = $this->get_data($bidopening);

		$new_bidopening_data = [
			'content' => $bidopening_content,
			'proc1_label' => $bidopening_proc1_label,
			'proc1' => $bidopening_proc1,
			'proc2_label' => $bidopening_proc2_label,
			'proc2' => $bidopening_proc2,
			'proc3_label' => $bidopening_proc3_label,
			'proc3' => $bidopening_proc3,
			'proc4_label' => $bidopening_proc4_label,
			'proc4' => $bidopening_proc4,
			'note' => $bidopening_note,
			'address' => $bidopening_address,
			'phone' => $bidopening_phone,
			'zalo' => $bidopening_zalo,
			'url0' => $bidopening_url0,
			'url1' => $bidopening_url1,
			'url2' => $bidopening_url2,
			'url3' => $bidopening_url3,
			'url4' => $bidopening_url4,
			'url5' => $bidopening_url5,
			'url6' => $bidopening_url6,
			'url7' => $bidopening_url7,
			'url8' => $bidopening_url8,
			'url9' => $bidopening_url9,
			'url10' => $bidopening_url10,
			'images' => $bidopening_images,
			'file_id' => ($bidopening_file_id!=0)?$bidopening_file_id:'',
		];

		// B1: tệp chỉ nhận ID đang lưu / ID hợp lệ của chính người dùng, không nhận ID tùy ý từ request
		$new_bidopening_data = $this->guard_item_attachments($new_bidopening_data, $bidopening_data, ['file_id'], ['images']);

		if($new_bidopening_data['file_id']=='' || $new_bidopening_data['file_id']==0) {
			if(isset($bidopening_data['file_id']) && $bidopening_data['file_id']) $this->maybe_delete_attachment($bidopening_data['file_id']);
		}

		$this->set_data($bidopening, $new_bidopening_data);

		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}

	public function get_info( \WP_REST_Request $request ) {

		$bidopening = $request->get_param('bidopening');
		$bidopening_post = get_post($bidopening);
		
		if (!$bidopening_post || $bidopening_post->post_type !== 'bidopening') {
			return $this->error( 'rest_bidopening_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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
		
		$default_data = $this->get_default_data($bidopening);

		$bidopening_data = $this->get_data($bidopening);

		$response['zalo'] = ($bidopening_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($bidopening_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response['zalo'] .= ($default_data['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default_data['zalo']).'" target="_blank">Zalo</a>':'';

		$response['file'] = ($bidopening_data['file_id'])?'<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="'.esc_url(wp_get_attachment_url($bidopening_data['file_id'])).'" target="_blank">TẢI FILE</a>':'';
		
		$response['proc1'] = (isset($bidopening_data['proc1']) && $bidopening_data['proc1']!='')?'<div class="bg-danger" title="'.esc_attr($bidopening_data['proc1_label']).'">'.esc_html(date('d/m', strtotime($bidopening_data['proc1']))).'</div>':'';
		$response['proc2'] = (isset($bidopening_data['proc2']) && $bidopening_data['proc2']!='')?'<div class="bg-danger" title="'.esc_attr($bidopening_data['proc2_label']).'">'.esc_html(date('d/m', strtotime($bidopening_data['proc2']))).'</div>':'';
		$response['proc3'] = (isset($bidopening_data['proc3']) && $bidopening_data['proc3']!='')?'<div class="bg-danger" title="'.esc_attr($bidopening_data['proc3_label']).'">'.esc_html(date('d/m', strtotime($bidopening_data['proc3']))).'</div>':'';
		$response['proc4'] = (isset($bidopening_data['proc4']) && $bidopening_data['proc4']!='')?'<div class="bg-danger" title="'.esc_attr($bidopening_data['proc4_label']).'">'.esc_html(date('d/m', strtotime($bidopening_data['proc4']))).'</div>':'';
		
		if($bidopening_data['url0']) {
			ob_start();
			$url_parse = parse_url($bidopening_data['url0']);
			if(isset($url_parse['path'])) {
				$folder_cat_slug = str_replace('/folder/', '', $url_parse['path']);
				?>
				<a class="media_url media_url_specific btn btn-sm btn-secondary btn-shadow fw-bold" href="<?=esc_url($bidopening_data['url0'])?>" data-slug="<?=esc_attr($folder_cat_slug)?>" target="_blank">Media</a>
				<?php
			}
			$response['url0'] = ob_get_clean();
		}

		ob_start();
		
		if($bidopening_data['content']!='') {
			$content = '<div class="copy-text">'.wp_format_content($bidopening_data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-placement="top" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response['content'] = ob_get_clean();

		if($bidopening_data['images']) {
			ob_start();
			foreach ($bidopening_data['images'] as $index => $attachment_id) {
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
		<div class="bidopening-title pt-3 mb-1 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $bidopening )); ?>
		</div>
		<?php

		if($default_data['note']) {
			$phone_number_2 = sanitize_phone_number($default_data['note']);
			?>
			<div class="bidopening-note mb-1 d-flex justify-content-center align-items-center flex-wrap">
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

		if($bidopening_data['note']) {
			$phone_number_2 = sanitize_phone_number($bidopening_data['note']);
			?>
			<div class="bidopening-note mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($bidopening_data['note']); ?></span>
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

		if($bidopening_data['address']) {
			$phone_number_2 = sanitize_phone_number($bidopening_data['address']);
			?>
			<div class="bidopening-address mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($bidopening_data['address']); ?></span>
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

		if($bidopening_data['phone']) {
			$phone_number_2 = sanitize_phone_number($bidopening_data['phone']);
			?>
			<div class="bidopening-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($bidopening_data['phone']); ?></span>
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
		<div class="d-flex flex-wrap justify-content-center bidopening-urls mb-2">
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
		
		if($bidopening_data['url1']!='' || $bidopening_data['url2']!='' || $bidopening_data['url3']!='' || $bidopening_data['url4']!='' || $bidopening_data['url5']!='' || $bidopening_data['url6']!='' || $bidopening_data['url7']!='' || $bidopening_data['url8']!='' || $bidopening_data['url9']!='' || $bidopening_data['url10']!='') {
		?>
		<div class="d-flex flex-wrap justify-content-center bidopening-urls mb-2">
			<?php
			if($bidopening_data['url1']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidopening_data['url1'])?>" target="_blank">Link 1</a>
				<?php
			}

			if($bidopening_data['url2']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidopening_data['url2'])?>" target="_blank">Link 2</a>
				<?php
			}

			if($bidopening_data['url3']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidopening_data['url3'])?>" target="_blank">Link 3</a>
				<?php
			}

			if($bidopening_data['url4']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidopening_data['url4'])?>" target="_blank">Link 4</a>
				<?php
			}

			if($bidopening_data['url5']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidopening_data['url5'])?>" target="_blank">Link 5</a>
				<?php
			}

			if($bidopening_data['url6']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidopening_data['url6'])?>" target="_blank">Link 6</a>
				<?php
			}

			if($bidopening_data['url7']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidopening_data['url7'])?>" target="_blank">Link 7</a>
				<?php
			}

			if($bidopening_data['url8']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidopening_data['url8'])?>" target="_blank">Link 8</a>
				<?php
			}

			if($bidopening_data['url9']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidopening_data['url9'])?>" target="_blank">Link 9</a>
				<?php
			}

			if($bidopening_data['url10']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($bidopening_data['url10'])?>" target="_blank">Link 10</a>
				<?php
			}
			?>
		</div>
		<?php
		}	

		$response['info'] = ob_get_clean();

		
		return $this->ok( $response );
	}

	public function get_edit_form( \WP_REST_Request $request ) {
		
		$bidopening = $request->get_param('bidopening');

		$bidopening_post = get_post($bidopening);

		if (!$bidopening_post || $bidopening_post->post_type !== 'bidopening') {
			return $this->error( 'rest_bidopening_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$bidopening_data = $this->get_data($bidopening);

		$file_url = (isset($bidopening_data['file_id']) && $bidopening_data['file_id']!='')?wp_get_attachment_url($bidopening_data['file_id']):'';

		ob_start();
		?>
		<form id="frm-edit-bidopening" method="POST" action="" enctype="multipart/form-data">
			<input type="hidden" id="bidopening" name="bidopening" value="<?=$bidopening?>">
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
							wp_editor( $bidopening_data['content'], 'bidopening_content', $settings);
							?>
							<input type="hidden" id="bidopening_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="mb-3 sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($bidopening_data['proc1_label']!='')?esc_html($bidopening_data['proc1_label']):''; ?>" name="bidopening_proc1_label" id="bidopening_proc1_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo ($bidopening_data['proc1']!='')?esc_html(date('Y-m-d', strtotime($bidopening_data['proc1']))):''; ?>" name="bidopening_proc1" id="bidopening_proc1">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($bidopening_data['proc2_label']!='')?esc_html($bidopening_data['proc2_label']):''; ?>" name="bidopening_proc2_label" id="bidopening_proc2_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo ($bidopening_data['proc2']!='')?esc_html(date('Y-m-d', strtotime($bidopening_data['proc2']))):''; ?>" name="bidopening_proc2" id="bidopening_proc2">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($bidopening_data['proc3_label']!='')?esc_html($bidopening_data['proc3_label']):''; ?>" name="bidopening_proc3_label" id="bidopening_proc3_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo ($bidopening_data['proc3']!='')?esc_html(date('Y-m-d', strtotime($bidopening_data['proc3']))):''; ?>" name="bidopening_proc3" id="bidopening_proc3">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($bidopening_data['proc4_label']!='')?esc_html($bidopening_data['proc4_label']):''; ?>" name="bidopening_proc4_label" id="bidopening_proc4_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo ($bidopening_data['proc4']!='')?esc_html(date('Y-m-d', strtotime($bidopening_data['proc4']))):''; ?>" name="bidopening_proc4" id="bidopening_proc4">
							</div>
							<div class="mb-3">
								Ghi chú
								<input type="text" id="bidopening_note" name="bidopening_note" class="form-control" value="<?php echo esc_attr($bidopening_data['note']); ?>">
							</div>
							<div class="mb-3">
								Địa chỉ
								<input type="text" id="bidopening_address" name="bidopening_address" class="form-control" value="<?php echo esc_attr($bidopening_data['address']); ?>">
							</div>
							<div class="mb-3">
								Số điện thoại
								<input type="text" id="bidopening_phone" name="bidopening_phone" class="form-control" value="<?php echo esc_attr($bidopening_data['phone']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo
								<input type="text" id="bidopening_zalo" name="bidopening_zalo" class="form-control" value="<?php echo esc_attr($bidopening_data['zalo']); ?>">
							</div>
							<div class="mb-3">
								Link media
								<input type="text" id="bidopening_url0" name="bidopening_url0" class="form-control" value="<?php echo ($bidopening_data['url0'])?esc_url($bidopening_data['url0']):''; ?>">
							</div>
							<div class="mb-3">
								Link 1
								<input type="text" id="bidopening_url1" name="bidopening_url1" class="form-control" value="<?php echo ($bidopening_data['url1'])?esc_url($bidopening_data['url1']):''; ?>">
							</div>
							<div class="mb-3">
								Link 2
								<input type="text" id="bidopening_url2" name="bidopening_url2" class="form-control" value="<?php echo ($bidopening_data['url2'])?esc_url($bidopening_data['url2']):''; ?>">
							</div>
							<div class="mb-3">
								Link 3
								<input type="text" id="bidopening_url3" name="bidopening_url3" class="form-control" value="<?php echo ($bidopening_data['url3'])?esc_url($bidopening_data['url3']):''; ?>">
							</div>
							<div class="mb-3">
								Link 4
								<input type="text" id="bidopening_url4" name="bidopening_url4" class="form-control" value="<?php echo ($bidopening_data['url4'])?esc_url($bidopening_data['url4']):''; ?>">
							</div>
							<div class="mb-3">
								Link 5
								<input type="text" id="bidopening_url5" name="bidopening_url5" class="form-control" value="<?php echo ($bidopening_data['url5'])?esc_url($bidopening_data['url5']):''; ?>">
							</div>
							<div class="mb-3">
								Link 6
								<input type="text" id="bidopening_url6" name="bidopening_url6" class="form-control" value="<?php echo ($bidopening_data['url6'])?esc_url($bidopening_data['url6']):''; ?>">
							</div>
							<div class="mb-3">
								Link 7
								<input type="text" id="bidopening_url7" name="bidopening_url7" class="form-control" value="<?php echo ($bidopening_data['url7'])?esc_url($bidopening_data['url7']):''; ?>">
							</div>
							<div class="mb-3">
								Link 8
								<input type="text" id="bidopening_url8" name="bidopening_url8" class="form-control" value="<?php echo ($bidopening_data['url8'])?esc_url($bidopening_data['url8']):''; ?>">
							</div>
							<div class="mb-3">
								Link 9
								<input type="text" id="bidopening_url9" name="bidopening_url9" class="form-control" value="<?php echo ($bidopening_data['url9'])?esc_url($bidopening_data['url9']):''; ?>">
							</div>
							<div class="mb-3">
								Link 10
								<input type="text" id="bidopening_url10" name="bidopening_url10" class="form-control" value="<?php echo ($bidopening_data['url10'])?esc_url($bidopening_data['url10']):''; ?>">
							</div>
						</div>
					</div>
				</div>
				<div class="mb-3">
					Slice ảnh
					<div class="upload_images_wrap border p-1">
						<div class="upload_images d-flex flex-wrap">
						<?php
						if($bidopening_data['images']) {
							foreach ($bidopening_data['images'] as $attachment_id) {
								?>
								<div class="upload_image border m-1 position-relative">
									<input type="hidden" class="upload_image_input" data-name="bidopening_images[]" name="bidopening_images[]" value="<?=absint($attachment_id)?>">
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
							<input type="hidden" class="upload_image_input" data-name="bidopening_images[]" value="">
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
								<input type="hidden" id="bidopening_file_id" name="bidopening_file_id" value="<?=esc_attr($bidopening_data['file_id'])?>">
								<div class="input-group input-group-sm">
									<div class="form-control text-truncate">
										<?php
										if($file_url) {
											echo esc_html(basename($file_url));
										}
										?>	
									</div>
									<button class="btn btn-sm btn-warning" id="bidopening_remove_file" type="button" <?php disabled( '', $file_url, true ); ?>>Xóa file</button>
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
						<label class="col d-block ps-5" for="bidopening_file">
							<div class="input-group input-group-sm">
								<div class="form-control text-nowrap text-truncate">Chọn file cần tải lên</div>
								<span class="btn btn-primary">Bấm tải lên</span>
							</div>
							<div style="width: 0;height: 0;overflow: hidden;">
								<input type="file" id="bidopening_file" name="bidopening_file" class="form-control">
							</div>
						</label>
					</div>
				</div>
			</div>
			<div id="edit-bidopening-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-bidopening-submit">Lưu lại</button>
			</div>
		</form>
		<?php
		$form = ob_get_clean();

		return $this->ok( [
					'form' => $form
				] );
	}

	public function get_default_data($bidopening_id) {
		return [
			'content' => fw_get_db_post_option($bidopening_id, 'bidopening_content'),
			'content_voice' => fw_get_db_post_option($bidopening_id, 'bidopening_content_voice'),
			'url' => fw_get_db_post_option($bidopening_id, 'bidopening_url'),
			'zalo' => fw_get_db_post_option($bidopening_id, 'bidopening_zalo'),
			'note' => fw_get_db_post_option($bidopening_id,'bidopening_note'),
			'pcpath' => fw_get_db_post_option($bidopening_id,'bidopening_pcpath'),
			'url1' => fw_get_db_post_option($bidopening_id,'bidopening_url1'),
			'url2' => fw_get_db_post_option($bidopening_id,'bidopening_url2'),
			'url3' => fw_get_db_post_option($bidopening_id,'bidopening_url3'),
			'url4' => fw_get_db_post_option($bidopening_id,'bidopening_url4'),
			'url5' => fw_get_db_post_option($bidopening_id,'bidopening_url5'),
			'url6' => fw_get_db_post_option($bidopening_id,'bidopening_url6'),
			'url7' => fw_get_db_post_option($bidopening_id,'bidopening_url7'),
			'url8' => fw_get_db_post_option($bidopening_id,'bidopening_url8'),
			'url9' => fw_get_db_post_option($bidopening_id,'bidopening_url9'),
			'url10' => fw_get_db_post_option($bidopening_id,'bidopening_url10'),
		];
	}

	public function set_data($bidopening_id, $data) {
		return update_post_meta($bidopening_id, '_data', $data);
	}

	public function get_data($bidopening_id) {
		$bidopening_data = get_post_meta($bidopening_id, '_data', true);
		if(empty($bidopening_data)) $bidopening_data = [];
		$bidopening_data += $this->default;
		return $bidopening_data;
	}

	public function edit_modal() {
		$this->modal( 'edit-bidopening', [ 'static' => true ] );
	}

}
