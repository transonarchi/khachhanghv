<?php
/**
 * Module "contract" (chuyển từ shortcode Unyson [contract]). Khai báo trong modules/contract/module.php.
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Contract_Module extends \HomeViet\Modules\View_Module
{
	public $default = [
		'required_content'=>'',
		'required_label'=>'',
		'required'=>'',
		'created_label'=>'',
		'created'=>'',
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
	];


	public function rest_api_init() {
		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_contract_data' ], [ 'id' => $this->arg_id() ] );

		$this->route( 'attachment-delete', WP_REST_Server::DELETABLE, [ $this, 'attachment_delete' ], [ 'attachment' => $this->arg_id() ] );

		$this->route( 'edit-form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [
			'client' => $this->arg_id(),
			'contract' => $this->arg_id(),
		] );

		$this->route( 'get-info', WP_REST_Server::READABLE, [ $this, 'get_info' ], [
			'client' => $this->arg_id(),
			'contract' => $this->arg_id(),
		] );

		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_contract' ] );

		$this->route( 'toggle-hide', WP_REST_Server::CREATABLE, [ $this, 'contract_toggle_hide' ], [
			'client' => $this->arg_id(),
			'contract' => $this->arg_id(),
		] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'contract_toggle' ], [
			'client' => $this->arg_id(),
			'contract' => $this->arg_id(),
		] );

		$this->route( 'sort', WP_REST_Server::CREATABLE, [ $this, 'sort' ], [ 'ids' => $this->arg_ids() ] );

		$this->route( 'arrange-item', 'POST', [ $this, 'arrange_item' ], [
			'id' => $this->arg_id(),
			'ids' => $this->arg_ids(),
			'direction' => $this->arg_direction(),
		] );
	}

	public function contract_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'contract_removed' );
	}

	public function contract_toggle_hide( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'contract_hide' );
	}

	public function update_contract(\WP_REST_Request $request) {
		$client = $request->has_param('client')?absint($request->get_param('client')):0;
		$contract = $request->has_param('contract')?absint($request->get_param('contract')):0;

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$contract_post = get_post($contract);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$contract_post || $contract_post->post_type !== 'contract') {
			return $this->error( 'rest_contract_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$required_content = $request->has_param('required_content')?wp_kses_post($request->get_param('required_content')):'';
		$contract_value = $request->has_param('contract_value')?sanitize_text_field($request->get_param('contract_value')):'';
		$contract_unit = $request->has_param('contract_unit')?sanitize_text_field($request->get_param('contract_unit')):'';
		$contract_zalo = $request->has_param('contract_zalo')?sanitize_text_field($request->get_param('contract_zalo')):'';
		$contract_url = $request->has_param('contract_url')?sanitize_url($request->get_param('contract_url')):'';
		$contract_url2 = $request->has_param('contract_url2')?sanitize_url($request->get_param('contract_url2')):'';
		$contract_url3 = $request->has_param('contract_url3')?sanitize_url($request->get_param('contract_url3')):'';

		$contract_required_label = $request->has_param('contract_required_label')?sanitize_text_field($request->get_param('contract_required_label')):'';
		$contract_required = $request->has_param('contract_required')?sanitize_text_field($request->get_param('contract_required')):'';
		$contract_created_label = $request->has_param('contract_created_label')?sanitize_text_field($request->get_param('contract_created_label')):'';
		$contract_created = $request->has_param('contract_created')?sanitize_text_field($request->get_param('contract_created')):'';
		$contract_completed_label = $request->has_param('contract_completed_label')?sanitize_text_field($request->get_param('contract_completed_label')):'';
		$contract_completed = $request->has_param('contract_completed')?sanitize_text_field($request->get_param('contract_completed')):'';
		$contract_sent_label = $request->has_param('contract_sent_label')?sanitize_text_field($request->get_param('contract_sent_label')):'';
		$contract_sent = $request->has_param('contract_sent')?sanitize_text_field($request->get_param('contract_sent')):'';

		$contract_file1 = $request->has_param('contract_file1')?absint($request->get_param('contract_file1')):'';
		$contract_file2 = $request->has_param('contract_file2')?absint($request->get_param('contract_file2')):'';
		$contract_file3 = $request->has_param('contract_file3')?absint($request->get_param('contract_file3')):'';
		$contract_file4 = $request->has_param('contract_file4')?absint($request->get_param('contract_file4')):'';
		$contract_file5 = $request->has_param('contract_file5')?absint($request->get_param('contract_file5')):'';
		$contract_file6 = $request->has_param('contract_file6')?absint($request->get_param('contract_file6')):'';
		$contract_file7 = $request->has_param('contract_file7')?absint($request->get_param('contract_file7')):'';
		$contract_file8 = $request->has_param('contract_file8')?absint($request->get_param('contract_file8')):'';
		$contract_file9 = $request->has_param('contract_file9')?absint($request->get_param('contract_file9')):'';
		$contract_file10 = $request->has_param('contract_file10')?absint($request->get_param('contract_file10')):'';

		$data = $this->get_data($contract);
		$contract_data = $this->item_data_from_data($client, $data);

		$new_contract_data = [
			'required_content' => $required_content,
			'required_label' => $contract_required_label,
			'required' => $contract_required,
			'created_label' => $contract_created_label,
			'created' => $contract_created,
			'completed_label' => $contract_completed_label,
			'completed' => $contract_completed,
			'sent_label' => $contract_sent_label,
			'sent' => $contract_sent,
			'value' => $contract_value,
			'unit' => $contract_unit,
			'zalo' => $contract_zalo,
			'url' => $contract_url,
			'url2' => $contract_url2,
			'url3' => $contract_url3,
			'file1' => $contract_file1,
			'file2' => $contract_file2,
			'file3' => $contract_file3,
			'file4' => $contract_file4,
			'file5' => $contract_file5,
			'file6' => $contract_file6,
			'file7' => $contract_file7,
			'file8' => $contract_file8,
			'file9' => $contract_file9,
			'file10' => $contract_file10,
		];

		// B1: tệp chỉ nhận ID đang lưu / ID hợp lệ của chính người dùng, không nhận ID tùy ý từ request
		$new_contract_data = $this->guard_item_attachments($new_contract_data, $contract_data, [], ['file1', 'file2', 'file3', 'file4', 'file5', 'file6', 'file7', 'file8', 'file9', 'file10']);

		$data[$client] = $new_contract_data;

		$this->set_data( $contract, $data );

		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}

	public function get_info(\WP_REST_Request $request) {
		$client = $request->get_param('client');
		$contract = $request->get_param('contract');

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$contract_post = get_post($contract);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$contract_post || $contract_post->post_type !== 'contract') {
			return $this->error( 'rest_contract_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response = [
			'required_content' => '',
			'info' => '',
			'zalo' => ''
		];

		/*
		$default_zalo = fw_get_db_post_option($contract,'contract_zalo');
		$default_data = [
			'value' => fw_get_db_post_option($contract,'contract_value'),
			'unit' => fw_get_db_post_option($contract,'contract_unit'),
		];

		$default_file1 = fw_get_db_post_option($contract,'contract_file1');
		$default_file2 = fw_get_db_post_option($contract,'contract_file2');
		$default_file3 = fw_get_db_post_option($contract,'contract_file3');
		$default_file4 = fw_get_db_post_option($contract,'contract_file4');
		$default_file5 = fw_get_db_post_option($contract,'contract_file5');
		$default_file6 = fw_get_db_post_option($contract,'contract_file6');
		$default_file7 = fw_get_db_post_option($contract,'contract_file7');
		$default_file8 = fw_get_db_post_option($contract,'contract_file8');
		$default_file9 = fw_get_db_post_option($contract,'contract_file9');
		$default_file10 = fw_get_db_post_option($contract,'contract_file10');
		*/

		$default_data = $this->get_default_data($contract);

		$contract_data = $this->get_contract_data($contract, $client);

		$response['zalo'] = ($contract_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($contract_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response['zalo'] .= ($default_data['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default_data['zalo']).'" target="_blank">Zalo</a>':'';

		$response['required'] = ($contract_data['required']!='')?'<div class="bg-danger" title="'.esc_attr($contract_data['required_label']).'">'.esc_html(date('d/m', strtotime($contract_data['required']))).'</div>':'';
		$response['created'] = ($contract_data['created']!='')?'<div class="bg-danger" title="'.esc_attr($contract_data['created_label']).'">'.esc_html(date('d/m', strtotime($contract_data['created']))).'</div>':'';
		$response['completed'] = ($contract_data['completed']!='')?'<div class="bg-danger" title="'.esc_attr($contract_data['completed_label']).'">'.esc_html(date('d/m', strtotime($contract_data['completed']))).'</div>':'';
		$response['sent'] = ($contract_data['sent']!='')?'<div class="bg-danger" title="'.esc_attr($contract_data['sent_label']).'">'.esc_html(date('d/m', strtotime($contract_data['sent']))).'</div>':'';

		ob_start();
		
		if($contract_data['required_content']!='') {
			$required_content = '<div class="copy-text">'.wp_format_content($contract_data['required_content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($required_content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response['required_content'] = ob_get_clean();

		ob_start();
		?>
		<div class="contract-title pt-3 mb-1 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $contract )); ?>
		</div>

		<?php
		$contract_value = ($contract_data['value']!='')?$contract_data['value']:$default_data['value'];
		if($contract_value!='') {
			$phone_number_2 = sanitize_phone_number($contract_value);
			?>
			<div class="contract-value mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-<?=(($contract_data['value']!='')?'red':'yellow')?> fw-bold"><?php echo esc_html($contract_value); ?></span>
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
		
		$contract_unit = ($contract_data['unit']!='')?$contract_data['unit']:$default_data['unit'];

		if($contract_unit!='') {
		?>
		<div class="contract-unit mb-1">
			<div class="text-<?=(($contract_data['unit']!='')?'red':'yellow')?> fw-bold"><?php echo esc_html($contract_unit); ?></div>
		</div>
		<?php
		}
		?>

		<div class="d-flex flex-wrap justify-content-center contract-links mb-2">
			<?php
			if($contract_data['url']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($contract_data['url'])?>" target="_blank">Bản 1</a>
				<?php
			}
			if($contract_data['url2']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($contract_data['url2'])?>" target="_blank">Bản 2</a>
				<?php
			}
			if($contract_data['url3']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($contract_data['url3'])?>" target="_blank">Bản 3</a>
				<?php
			}
			?>
		</div>

		<?php if( $default_data['file1'] || $default_data['file2'] || $default_data['file3'] || $default_data['file4'] || $default_data['file5'] || $default_data['file6'] || $default_data['file7'] || $default_data['file8'] || $default_data['file9'] || $default_data['file10'] ) { ?>
		<div class="d-flex flex-wrap justify-content-center contract-files mb-2">
			<?php
			if($default_data['file1']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['file1']['url'])?>" target="_blank">File 1</a>
				<?php
			}
			if($default_data['file2']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['file2']['url'])?>" target="_blank">File 2</a>
				<?php
			}
			if($default_data['file3']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['file3']['url'])?>" target="_blank">File 3</a>
				<?php
			}
			if($default_data['file4']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['file4']['url'])?>" target="_blank">File 4</a>
				<?php
			}
			if($default_data['file5']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['file5']['url'])?>" target="_blank">File 5</a>
				<?php
			}
			if($default_data['file6']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['file6']['url'])?>" target="_blank">File 6</a>
				<?php
			}
			if($default_data['file7']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['file7']['url'])?>" target="_blank">File 7</a>
				<?php
			}
			if($default_data['file8']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['file8']['url'])?>" target="_blank">File 8</a>
				<?php
			}
			if($default_data['file9']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['file9']['url'])?>" target="_blank">File 9</a>
				<?php
			}
			if($default_data['file10']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['file10']['url'])?>" target="_blank">File 10</a>
				<?php
			}
			?>
		</div>
		<?php } ?>

		<?php if($contract_data['file1'] || $contract_data['file2'] || $contract_data['file3'] || $contract_data['file4'] || $contract_data['file5'] || $contract_data['file6'] || $contract_data['file7'] || $contract_data['file8'] || $contract_data['file9'] || $contract_data['file10']) { ?>
		<div class="d-flex flex-wrap justify-content-center contract-files mb-3">
			<?php
			if($contract_data['file1']) {
				$file_url = wp_get_attachment_url($contract_data['file1']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 1</a>
				<?php
			}
			if($contract_data['file2']) {
				$file_url = wp_get_attachment_url($contract_data['file2']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 2</a>
				<?php
			}
			if($contract_data['file3']) {
				$file_url = wp_get_attachment_url($contract_data['file3']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 3</a>
				<?php
			}
			if($contract_data['file4']) {
				$file_url = wp_get_attachment_url($contract_data['file4']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 4</a>
				<?php
			}
			if($contract_data['file5']) {
				$file_url = wp_get_attachment_url($contract_data['file5']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 5</a>
				<?php
			}
			if($contract_data['file6']) {
				$file_url = wp_get_attachment_url($contract_data['file6']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 6</a>
				<?php
			}
			if($contract_data['file7']) {
				$file_url = wp_get_attachment_url($contract_data['file7']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 7</a>
				<?php
			}
			if($contract_data['file8']) {
				$file_url = wp_get_attachment_url($contract_data['file8']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 8</a>
				<?php
			}
			if($contract_data['file9']) {
				$file_url = wp_get_attachment_url($contract_data['file9']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 9</a>
				<?php
			}
			if($contract_data['file10']) {
				$file_url = wp_get_attachment_url($contract_data['file10']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 10</a>
				<?php
			}
			?>
		</div>
		<?php
		}

		$response['info'] = ob_get_clean();

		return $this->ok( $response );
	}

	public function get_edit_form(\WP_REST_Request $request) {
		$client = $request->has_param('client')?absint($request->get_param('client')):0;
		$contract = $request->has_param('contract')?absint($request->get_param('contract')):0;

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$contract_post = get_post($contract);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$contract_post || $contract_post->post_type !== 'contract') {
			return $this->error( 'rest_contract_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$contract_data = $this->get_contract_data($contract, $client);

		ob_start();
		?>
		<form id="frm-edit-contract" method="POST" action="">
			<input type="hidden" id="client" name="client" value="<?=$client?>">
			<input type="hidden" id="contract" name="contract" value="<?=$contract?>">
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
									'toolbar1' => 'bold,italic,underline,alignleft,aligncenter,alignright,alignjustify,link,unlink,bullist,numlist,fullscreen',
									'toolbar2' => 'fontsizeselect,forecolor,pastetext,removeformat,charmap',
									'content_style' => 'body { font-family: Arial, Helvetica, sans-serif; font-size: 16px; }',
									'fontsize_formats' => "8px 10px 12px 14px 16px 18px 20px 22px 24px 26px 28px 30px 32px 34px 36px 38px 40px 48px"
								]
							];
							wp_editor( $contract_data['required_content'], 'required_content', $settings);
							?>
							<input type="hidden" id="required_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="mb-3 sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($contract_data['required_label']!='')?esc_html($contract_data['required_label']):''; ?>" name="contract_required_label" id="contract_required_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo ($contract_data['required']!='')?esc_html(date('Y-m-d', strtotime($contract_data['required']))):''; ?>" name="contract_required" id="contract_required">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($contract_data['created_label']!='')?esc_html($contract_data['created_label']):''; ?>" name="contract_created_label" id="contract_created_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo ($contract_data['created']!='')?esc_html(date('Y-m-d', strtotime($contract_data['created']))):''; ?>" name="contract_created" id="contract_created">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($contract_data['completed_label']!='')?esc_html($contract_data['completed_label']):''; ?>" name="contract_completed_label" id="contract_completed_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo ($contract_data['completed']!='')?esc_html(date('Y-m-d', strtotime($contract_data['completed']))):''; ?>" name="contract_completed" id="contract_completed">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($contract_data['sent_label']!='')?esc_html($contract_data['sent_label']):''; ?>" name="contract_sent_label" id="contract_sent_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo ($contract_data['sent']!='')?esc_html(date('Y-m-d', strtotime($contract_data['sent']))):''; ?>" name="contract_sent" id="contract_sent">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại
								<input type="text" id="contract_value" name="contract_value" class="form-control" value="<?php echo esc_attr($contract_data['value']); ?>">
							</div>
							<div class="mb-3">
								Người kết nối
								<input type="text" id="contract_unit" name="contract_unit" class="form-control" value="<?php echo esc_attr($contract_data['unit']); ?>">
							</div>
							<div class="mb-3">
								URL nhóm zalo
								<input type="text" id="contract_zalo" name="contract_zalo" class="form-control" value="<?php echo esc_attr($contract_data['zalo']); ?>">
							</div>
							<div class="mb-3">
								Hợp đồng bản 1
								<input type="text" id="contract_url" name="contract_url" class="form-control" value="<?php echo ($contract_data['url'])?esc_url($contract_data['url']):''; ?>">
							</div>
							<div class="mb-3">
								Hợp đồng bản 2
								<input type="text" id="contract_url2" name="contract_url2" class="form-control" value="<?php echo ($contract_data['url2'])?esc_url($contract_data['url2']):''; ?>">
							</div>
							<div class="mb-3">
								Hợp đồng bản 3
								<input type="text" id="contract_url3" name="contract_url3" class="form-control" value="<?php echo ($contract_data['url3'])?esc_url($contract_data['url3']):''; ?>">
							</div>
							<div class="mb-3">
								File 1
								<div class="contract-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="contract_file" name="contract_file1" value="<?php echo ($contract_data['file1'])?absint($contract_data['file1']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($contract_data['file1']) {
												echo esc_html(basename(wp_get_attachment_url($contract_data['file1'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($contract_data['file1'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger contract_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 2
								<div class="contract-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="contract_file" name="contract_file2" value="<?php echo ($contract_data['file2'])?absint($contract_data['file2']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($contract_data['file2']) {
												echo esc_html(basename(wp_get_attachment_url($contract_data['file2'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($contract_data['file2'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger contract_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 3
								<div class="contract-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="contract_file" name="contract_file3" value="<?php echo ($contract_data['file3'])?absint($contract_data['file3']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($contract_data['file3']) {
												echo esc_html(basename(wp_get_attachment_url($contract_data['file3'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($contract_data['file3'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger contract_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 4
								<div class="contract-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="contract_file" name="contract_file4" value="<?php echo ($contract_data['file4'])?absint($contract_data['file4']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($contract_data['file4']) {
												echo esc_html(basename(wp_get_attachment_url($contract_data['file4'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($contract_data['file4'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger contract_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 5
								<div class="contract-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="contract_file" name="contract_file5" value="<?php echo ($contract_data['file5'])?absint($contract_data['file5']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($contract_data['file5']) {
												echo esc_html(basename(wp_get_attachment_url($contract_data['file5'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($contract_data['file5'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger contract_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 6
								<div class="contract-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="contract_file" name="contract_file6" value="<?php echo ($contract_data['file6'])?absint($contract_data['file6']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($contract_data['file6']) {
												echo esc_html(basename(wp_get_attachment_url($contract_data['file6'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($contract_data['file6'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger contract_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 7
								<div class="contract-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="contract_file" name="contract_file7" value="<?php echo ($contract_data['file7'])?absint($contract_data['file7']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($contract_data['file7']) {
												echo esc_html(basename(wp_get_attachment_url($contract_data['file7'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($contract_data['file7'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger contract_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 8
								<div class="contract-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="contract_file" name="contract_file8" value="<?php echo ($contract_data['file8'])?absint($contract_data['file8']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($contract_data['file8']) {
												echo esc_html(basename(wp_get_attachment_url($contract_data['file8'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($contract_data['file8'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger contract_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 9
								<div class="contract-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="contract_file" name="contract_file9" value="<?php echo ($contract_data['file9'])?absint($contract_data['file9']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($contract_data['file9']) {
												echo esc_html(basename(wp_get_attachment_url($contract_data['file9'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($contract_data['file9'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger contract_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 10
								<div class="contract-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="contract_file" name="contract_file10" value="<?php echo ($contract_data['file10'])?absint($contract_data['file10']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($contract_data['file10']) {
												echo esc_html(basename(wp_get_attachment_url($contract_data['file10'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($contract_data['file10'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger contract_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div id="edit-contract-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-contract-submit">Lưu lại</button>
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
		$contract = $request->has_param('contract')?absint($request->get_param('contract')):0;
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['file1', 'file2', 'file3', 'file4', 'file5', 'file6', 'file7', 'file8', 'file9', 'file10'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$contract_post = get_post($contract);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$contract_post || $contract_post->post_type !== 'contract') {
			return $this->error( 'rest_contract_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$attachment_id) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$data = $this->get_data($contract);
		$contract_data = $this->item_data_from_data($client, $data);

		// Chỉ xóa tệp đang thuộc đúng phần tử này, tránh xóa nhầm tệp bất kỳ trong Media
		if (!$this->attachment_in_item($attachment_id, $contract_data, $option)) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không thuộc phần tử này hoặc đã bị xóa trước đó.', 404 );
		}

		$deleted = $this->maybe_delete_attachment($attachment_id);
		$contract_data[$option] = '';
		$data[$client] = $contract_data;
		$this->set_data($contract, $data);

		return $this->ok( $deleted );
	}

	public function fetch_contract_data(\WP_REST_Request $request) {
		$id = ($request->has_param('id'))?absint($request->get_param('id')):0;

		if (!$id) {
			return $this->error( 'rest_contract_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$contract = get_post($id);

		if (!$contract || $contract->post_type !== 'contract') {
			return $this->error( 'rest_contract_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$clients = get_terms([
			'taxonomy' => 'passwords',
			'hide_empty' => false,
		]);
		
		$has_data = false;

		ob_start();
		echo '<table class="contract-data table table-striped table-hover table-bordered">';
		foreach ($clients as $client) {
			$contract_data = $this->get_contract_data($id, $client->term_id);

			// 'zalo'=>'',
			// 'url'=>'',
			// 'url2'=>'',
			// 'url3'=>'',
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

			if(
				empty($contract_data['zalo']) && 
				empty($contract_data['url']) && 
				empty($contract_data['url2']) &&
				empty($contract_data['url3']) &&
				!($contract_data['file1']>0) &&
				!($contract_data['file2']>0) &&
				!($contract_data['file3']>0) &&
				!($contract_data['file4']>0) &&
				!($contract_data['file5']>0) &&
				!($contract_data['file6']>0) &&
				!($contract_data['file7']>0) &&
				!($contract_data['file8']>0) &&
				!($contract_data['file9']>0) &&
				!($contract_data['file10']>0)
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
				<td><a href="<?=esc_url($contract_data['zalo'])?>" target="_blank"><?=esc_url($contract_data['zalo'])?></a></td>
			</tr>
			<tr>
				<td>Hợp đồng bản 1:</td>
				<td><a href="<?=esc_url($contract_data['url'])?>" target="_blank"><?=esc_url($contract_data['url'])?></a></td>
			</tr>
			<tr>
				<td>Hợp đồng bản 2:</td>
				<td><a href="<?=esc_url($contract_data['url2'])?>" target="_blank"><?=esc_url($contract_data['url2'])?></a></td>
			</tr>
			<tr>
				<td>Hợp đồng bản 3:</td>
				<td><a href="<?=esc_url($contract_data['url3'])?>" target="_blank"><?=esc_url($contract_data['url3'])?></a></td>
			</tr>
			<tr>
				<td>File 1:</td>
				<td>
				<?php
				if($contract_data['file1']>0) {
					$attachment_url = wp_get_attachment_url($contract_data['file1']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$contract_data['file1']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file1" data-contract="<?=$id?>" data-attachment="<?=$contract_data['file1']?>" data-basename="<?=esc_attr($basename)?>" class="contract-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($contract_data['file2']>0) {
					$attachment_url = wp_get_attachment_url($contract_data['file2']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$contract_data['file2']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file2" data-contract="<?=$id?>" data-attachment="<?=$contract_data['file2']?>" data-basename="<?=esc_attr($basename)?>" class="contract-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($contract_data['file3']>0) {
					$attachment_url = wp_get_attachment_url($contract_data['file3']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$contract_data['file3']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file3" data-contract="<?=$id?>" data-attachment="<?=$contract_data['file3']?>" data-basename="<?=esc_attr($basename)?>" class="contract-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($contract_data['file4']>0) {
					$attachment_url = wp_get_attachment_url($contract_data['file4']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$contract_data['file4']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file4" data-contract="<?=$id?>" data-attachment="<?=$contract_data['file4']?>" data-basename="<?=esc_attr($basename)?>" class="contract-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($contract_data['file5']>0) {
					$attachment_url = wp_get_attachment_url($contract_data['file5']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$contract_data['file5']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file5" data-contract="<?=$id?>" data-attachment="<?=$contract_data['file5']?>" data-basename="<?=esc_attr($basename)?>" class="contract-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($contract_data['file6']>0) {
					$attachment_url = wp_get_attachment_url($contract_data['file6']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$contract_data['file6']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file6" data-contract="<?=$id?>" data-attachment="<?=$contract_data['file6']?>" data-basename="<?=esc_attr($basename)?>" class="contract-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($contract_data['file7']>0) {
					$attachment_url = wp_get_attachment_url($contract_data['file7']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$contract_data['file7']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file7" data-contract="<?=$id?>" data-attachment="<?=$contract_data['file7']?>" data-basename="<?=esc_attr($basename)?>" class="contract-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($contract_data['file8']>0) {
					$attachment_url = wp_get_attachment_url($contract_data['file8']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$contract_data['file8']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file8" data-contract="<?=$id?>" data-attachment="<?=$contract_data['file8']?>" data-basename="<?=esc_attr($basename)?>" class="contract-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($contract_data['file9']>0) {
					$attachment_url = wp_get_attachment_url($contract_data['file9']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$contract_data['file9']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file9" data-contract="<?=$id?>" data-attachment="<?=$contract_data['file9']?>" data-basename="<?=esc_attr($basename)?>" class="contract-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($contract_data['file10']>0) {
					$attachment_url = wp_get_attachment_url($contract_data['file10']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$contract_data['file10']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-client="<?=$client->term_id?>" data-option="file10" data-contract="<?=$id?>" data-attachment="<?=$contract_data['file10']?>" data-basename="<?=esc_attr($basename)?>" class="contract-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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

	public function set_data($contract, $data) {
		return update_post_meta($contract, '_data', $data);
	}

	public function get_default_data($contract) {
		return [
			'content' => fw_get_db_post_option($contract,'contract_content'),
			'content_voice' => fw_get_db_post_option($contract,'contract_content_voice'),
			'value' => fw_get_db_post_option($contract,'contract_value'),
			'unit' => fw_get_db_post_option($contract,'contract_unit'),
			'zalo' => fw_get_db_post_option($contract,'contract_zalo'),
			'url' => fw_get_db_post_option($contract,'contract_url'),
			'pcpath' => fw_get_db_post_option($contract,'contract_pcpath'),
			'file1' => fw_get_db_post_option($contract,'contract_file1'),
			'file2' => fw_get_db_post_option($contract,'contract_file2'),
			'file3' => fw_get_db_post_option($contract,'contract_file3'),
			'file4' => fw_get_db_post_option($contract,'contract_file4'),
			'file5' => fw_get_db_post_option($contract,'contract_file5'),
			'file6' => fw_get_db_post_option($contract,'contract_file6'),
			'file7' => fw_get_db_post_option($contract,'contract_file7'),
			'file8' => fw_get_db_post_option($contract,'contract_file8'),
			'file9' => fw_get_db_post_option($contract,'contract_file9'),
			'file10' => fw_get_db_post_option($contract,'contract_file10'),
		];
	}

	public function get_data($contract) {
		$data = get_post_meta($contract, '_data', true);
		if(!is_array($data)) $data = [];
		return $data;
	}

	public function get_contract_data($contract, $client) {
		$data = $this->get_data($contract);
		return $this->item_data_from_data($client, $data);
	}

	public function edit_modal() {
		$this->modal( 'edit-contract', [ 'static' => true, 'dialog' => 'modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable' ] );
		$this->modal( 'contract-data', [ 'body' => 'Đang tải...' ] );
	}

}
