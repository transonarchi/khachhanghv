<?php
/**
 * Lớp dùng chung cho nhóm module: dconstruction, dientuong, mande, structure, transandn (Kỹ thuật, Diện tường, ME, Kết cấu, Trần sàn + ĐN).
 * Trước đây mỗi module 1 bản chép (class + view), chỉ khác slug; nay slug lấy từ $this->slug.
 * Mỗi module chỉ còn modules/<slug>/module.php: return new HV_Dconstruction_Family_Module( '<slug>', [...] ).
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Dconstruction_Family_Module extends \HomeViet\Modules\View_Module
{
	/** View chung của nhóm (View_Module::render). */
	protected function view_file() {
		return __DIR__ . '/view.php';
	}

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
		'note'=>'',
		'zalo1'=>'',
		'zalo2'=>'',
		'zalo3'=>'',
		'zalo4'=>'',
		'zalo5'=>'',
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
	];


	public function rest_api_init() {
		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_dconstruction_data' ], [ 'id' => $this->arg_id() ] );

		$this->route( 'edit-form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [
			'client' => $this->arg_id(),
			$this->slug => $this->arg_id(),
		] );

		$this->route( 'get-info', WP_REST_Server::READABLE, [ $this, 'get_info' ], [
			'client' => $this->arg_id(),
			$this->slug => $this->arg_id(),
		] );

		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_dconstruction' ] );

		$this->route( 'toggle-hide', WP_REST_Server::CREATABLE, [ $this, 'dconstruction_toggle_hide' ], [
			'client' => $this->arg_id(),
			$this->slug => $this->arg_id(),
		] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'dconstruction_toggle' ], [
			'client' => $this->arg_id(),
			$this->slug => $this->arg_id(),
		] );

		$this->route( 'sort', WP_REST_Server::CREATABLE, [ $this, 'sort' ], [ 'ids' => $this->arg_ids() ] );

		$this->route( 'arrange-item', 'POST', [ $this, 'arrange_item' ], [
			'id' => $this->arg_id(),
			'ids' => $this->arg_ids(),
			'direction' => $this->arg_direction(),
		] );
	}

	public function dconstruction_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, ($this->slug . '_removed') );
	}

	public function dconstruction_toggle_hide( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, ($this->slug . '_hide') );
	}

	public function update_dconstruction(\WP_REST_Request $request) {
		$client = $request->get_param('client');
		$dconstruction = $request->get_param($this->slug);

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$dconstruction_post = get_post($dconstruction);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$dconstruction_post || $dconstruction_post->post_type !== $this->slug) {
			return $this->error( ('rest_' . $this->slug . '_not_found'), 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}
			
		$required_content = $request->has_param('required_content')?wp_kses_post($request->get_param('required_content')):'';

		$dconstruction_required_label = $request->has_param(($this->slug . '_required_label'))?sanitize_text_field($request->get_param(($this->slug . '_required_label'))):'';
		$dconstruction_required = $request->has_param(($this->slug . '_required'))?sanitize_text_field($request->get_param(($this->slug . '_required'))):'';
		$dconstruction_created_label = $request->has_param(($this->slug . '_created_label'))?sanitize_text_field($request->get_param(($this->slug . '_created_label'))):'';
		$dconstruction_created = $request->has_param(($this->slug . '_created'))?sanitize_text_field($request->get_param(($this->slug . '_created'))):'';
		$dconstruction_completed_label = $request->has_param(($this->slug . '_completed_label'))?sanitize_text_field($request->get_param(($this->slug . '_completed_label'))):'';
		$dconstruction_completed = $request->has_param(($this->slug . '_completed'))?sanitize_text_field($request->get_param(($this->slug . '_completed'))):'';
		$dconstruction_sent_label = $request->has_param(($this->slug . '_sent_label'))?sanitize_text_field($request->get_param(($this->slug . '_sent_label'))):'';
		$dconstruction_sent = $request->has_param(($this->slug . '_sent'))?sanitize_text_field($request->get_param(($this->slug . '_sent'))):'';

		$dconstruction_note = $request->has_param(($this->slug . '_note'))?sanitize_text_field($request->get_param(($this->slug . '_note'))):'';
		$dconstruction_zalo1 = $request->has_param(($this->slug . '_zalo1'))?sanitize_text_field($request->get_param(($this->slug . '_zalo1'))):'';
		$dconstruction_zalo2 = $request->has_param(($this->slug . '_zalo2'))?sanitize_text_field($request->get_param(($this->slug . '_zalo2'))):'';
		$dconstruction_zalo3 = $request->has_param(($this->slug . '_zalo3'))?sanitize_text_field($request->get_param(($this->slug . '_zalo3'))):'';
		$dconstruction_zalo4 = $request->has_param(($this->slug . '_zalo4'))?sanitize_text_field($request->get_param(($this->slug . '_zalo4'))):'';
		$dconstruction_zalo5 = $request->has_param(($this->slug . '_zalo5'))?sanitize_text_field($request->get_param(($this->slug . '_zalo5'))):'';
		$dconstruction_url1 = $request->has_param(($this->slug . '_url1'))?sanitize_text_field($request->get_param(($this->slug . '_url1'))):'';
		$dconstruction_url2 = $request->has_param(($this->slug . '_url2'))?sanitize_text_field($request->get_param(($this->slug . '_url2'))):'';
		$dconstruction_url3 = $request->has_param(($this->slug . '_url3'))?sanitize_text_field($request->get_param(($this->slug . '_url3'))):'';
		$dconstruction_url4 = $request->has_param(($this->slug . '_url4'))?sanitize_text_field($request->get_param(($this->slug . '_url4'))):'';
		$dconstruction_url5 = $request->has_param(($this->slug . '_url5'))?sanitize_text_field($request->get_param(($this->slug . '_url5'))):'';
		$dconstruction_url6 = $request->has_param(($this->slug . '_url6'))?sanitize_text_field($request->get_param(($this->slug . '_url6'))):'';
		$dconstruction_url7 = $request->has_param(($this->slug . '_url7'))?sanitize_text_field($request->get_param(($this->slug . '_url7'))):'';
		$dconstruction_url8 = $request->has_param(($this->slug . '_url8'))?sanitize_text_field($request->get_param(($this->slug . '_url8'))):'';
		$dconstruction_url9 = $request->has_param(($this->slug . '_url9'))?sanitize_text_field($request->get_param(($this->slug . '_url9'))):'';
		$dconstruction_url10 = $request->has_param(($this->slug . '_url10'))?sanitize_text_field($request->get_param(($this->slug . '_url10'))):'';


		$data = $this->get_data($client);
		//$<slug>_data = $this->item_data_from_data($<slug>, $data);

		$new_dconstruction_data = [
			'required_content' => $required_content,
			'required_label' => $dconstruction_required_label,
			'required' => $dconstruction_required,
			'created_label' => $dconstruction_created_label,
			'created' => $dconstruction_created,
			'completed_label' => $dconstruction_completed_label,
			'completed' => $dconstruction_completed,
			'sent_label' => $dconstruction_sent_label,
			'sent' => $dconstruction_sent,
			'note' => $dconstruction_note,
			'zalo1' => $dconstruction_zalo1,
			'zalo2' => $dconstruction_zalo2,
			'zalo3' => $dconstruction_zalo3,
			'zalo4' => $dconstruction_zalo4,
			'zalo5' => $dconstruction_zalo5,
			'url1' => $dconstruction_url1,
			'url2' => $dconstruction_url2,
			'url3' => $dconstruction_url3,
			'url4' => $dconstruction_url4,
			'url5' => $dconstruction_url5,
			'url6' => $dconstruction_url6,
			'url7' => $dconstruction_url7,
			'url8' => $dconstruction_url8,
			'url9' => $dconstruction_url9,
			'url10' => $dconstruction_url10,
			
		];


		$data[$dconstruction] = $new_dconstruction_data;

		$this->set_data( $client, $data );

		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}

	public function get_info(\WP_REST_Request $request) {
		$client = $request->get_param('client');
		$dconstruction = $request->get_param($this->slug);

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$dconstruction_post = get_post($dconstruction);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$dconstruction_post || $dconstruction_post->post_type !== $this->slug) {
			return $this->error( ('rest_' . $this->slug . '_not_found'), 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response = [
			'required_content' => '',
			'info' => '',
			'zalo' => ''
		];
		
		$default_data = $this->get_default_data($dconstruction);

		$dconstruction_data = $this->get_dconstruction_data($dconstruction, $client);

		$response['required'] = ($dconstruction_data['required']!='')?'<div class="bg-danger" title="'.esc_attr($dconstruction_data['required_label']).'" data-bs-toggle="tooltip">'.esc_html(date('d/m', strtotime($dconstruction_data['required']))).'</div>':'';
		$response['created'] = ($dconstruction_data['created']!='')?'<div class="bg-danger" title="'.esc_attr($dconstruction_data['created_label']).'" data-bs-toggle="tooltip">'.esc_html(date('d/m', strtotime($dconstruction_data['created']))).'</div>':'';
		$response['completed'] = ($dconstruction_data['completed']!='')?'<div class="bg-danger" title="'.esc_attr($dconstruction_data['completed_label']).'" data-bs-toggle="tooltip">'.esc_html(date('d/m', strtotime($dconstruction_data['completed']))).'</div>':'';
		$response['sent'] = ($dconstruction_data['sent']!='')?'<div class="bg-danger" title="'.esc_attr($dconstruction_data['sent_label']).'" data-bs-toggle="tooltip">'.esc_html(date('d/m', strtotime($dconstruction_data['sent']))).'</div>':'';

		ob_start();
		
		if($dconstruction_data['required_content']!='') {
			$required_content = '<div class="copy-text">'.wp_format_content($dconstruction_data['required_content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($required_content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response['required_content'] = ob_get_clean();

		ob_start();
		if($default_data['stage_options']) {
			?>
			<div class="<?php echo $this->slug; ?>-state-options mt-3 d-flex justify-content-center align-items-center flex-wrap">
			<?php
			foreach ($default_data['stage_options'] as $op) {
				if($op['images']) {
				?>
				<div class="m-1 pswp-gallery">
					<?php
					$shown_images = 0; // số ảnh hợp lệ đã in (ảnh đầu tiên là nút bấm)
					foreach ($op['images'] as $key => $value) {
						$src_full = wp_get_attachment_image_src( $value['attachment_id'], 'full' );
						if(empty($src_full)) {
							continue; // ảnh mất tệp (không lấy được kích thước)
						}
						if($shown_images++==0) {
						?>
						<a class="btn btn-sm btn-primary" href="<?=esc_url($src_full[0])?>" data-pswp-width="<?=$src_full[1]?>" data-pswp-height="<?=$src_full[2]?>"><?=esc_html($op['name'])?></a>
						<?php
						} else {
						?>
						<a class="d-none" href="<?=esc_url($src_full[0])?>" data-pswp-width="<?=$src_full[1]?>" data-pswp-height="<?=$src_full[2]?>"></a>
						<?php	
						}
					}
					?>		
				</div>
				<?php
				}
			}
			?>	
			</div>
			<?php
		}
		?>
		<div class="<?php echo $this->slug; ?>-title pt-3 mb-1 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $dconstruction )); ?>
		</div>
		
		<?php
		if($dconstruction_data['note']) {
			?>
			<div class="mb-2 text-red fw-bold"><?=esc_html($dconstruction_data['note'])?></div>
			<?php
		}

		if($dconstruction_data['zalo1']!='' || $dconstruction_data['zalo2']!='' || $dconstruction_data['zalo3']!='' || $dconstruction_data['zalo4']!='' || $dconstruction_data['zalo5']!='') {
		?>
		<div class="d-flex flex-wrap justify-content-center advisory-zalos mb-2">
			<?php
			if($dconstruction_data['zalo1']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($dconstruction_data['zalo1'])?>" target="_blank">Zalo 1</a>
				<?php
			}

			if($dconstruction_data['zalo2']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($dconstruction_data['zalo2'])?>" target="_blank">Zalo 2</a>
				<?php
			}

			if($dconstruction_data['zalo3']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($dconstruction_data['zalo3'])?>" target="_blank">Zalo 3</a>
				<?php
			}

			if($dconstruction_data['zalo4']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($dconstruction_data['zalo4'])?>" target="_blank">Zalo 4</a>
				<?php
			}

			if($dconstruction_data['zalo5']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($dconstruction_data['zalo5'])?>" target="_blank">Zalo 5</a>
				<?php
			}
			?>
		</div>
		<?php
		}
		if($dconstruction_data['url1']!='' || $dconstruction_data['url2']!='' || $dconstruction_data['url3']!='' || $dconstruction_data['url4']!='' || $dconstruction_data['url5']!='' || $dconstruction_data['url6']!='' || $dconstruction_data['url7']!='' || $dconstruction_data['url8']!='' || $dconstruction_data['url9']!='' || $dconstruction_data['url10']!='') {
		?>
		<div class="d-flex flex-wrap justify-content-center advisory-urls mb-2">
			<?php
			if($dconstruction_data['url1']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($dconstruction_data['url1'])?>" target="_blank">Link 1</a>
				<?php
			}

			if($dconstruction_data['url2']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($dconstruction_data['url2'])?>" target="_blank">Link 2</a>
				<?php
			}

			if($dconstruction_data['url3']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($dconstruction_data['url3'])?>" target="_blank">Link 3</a>
				<?php
			}

			if($dconstruction_data['url4']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($dconstruction_data['url4'])?>" target="_blank">Link 4</a>
				<?php
			}

			if($dconstruction_data['url5']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($dconstruction_data['url5'])?>" target="_blank">Link 5</a>
				<?php
			}

			if($dconstruction_data['url6']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($dconstruction_data['url6'])?>" target="_blank">Link 6</a>
				<?php
			}

			if($dconstruction_data['url7']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($dconstruction_data['url7'])?>" target="_blank">Link 7</a>
				<?php
			}

			if($dconstruction_data['url8']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($dconstruction_data['url8'])?>" target="_blank">Link 8</a>
				<?php
			}

			if($dconstruction_data['url9']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($dconstruction_data['url9'])?>" target="_blank">Link 9</a>
				<?php
			}

			if($dconstruction_data['url10']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($dconstruction_data['url10'])?>" target="_blank">Link 10</a>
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
		$client = $request->get_param('client');
		$dconstruction = $request->get_param($this->slug);

		$client_term = get_term_by( 'term_id', $client, 'passwords' );
		$dconstruction_post = get_post($dconstruction);

		if ($client_term === false) {
			return $this->error( 'rest_client_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$dconstruction_post || $dconstruction_post->post_type !== $this->slug) {
			return $this->error( ('rest_' . $this->slug . '_not_found'), 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$dconstruction_data = $this->get_dconstruction_data($dconstruction, $client);

		ob_start();
		?>
		<form id="frm-edit-<?php echo $this->slug; ?>" method="POST" action="" enctype="multipart/form-data">
			<input type="hidden" id="client" name="client" value="<?=$client?>">
			<input type="hidden" id="<?php echo $this->slug; ?>" name="<?php echo $this->slug; ?>" value="<?=$dconstruction?>">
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
							wp_editor( $dconstruction_data['required_content'], 'required_content', $settings);
							?>
							<input type="hidden" id="required_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($dconstruction_data['required_label']!='')?esc_html($dconstruction_data['required_label']):''; ?>" name="<?php echo $this->slug; ?>_required_label" id="<?php echo $this->slug; ?>_required_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo ($dconstruction_data['required']!='')?esc_html(date('Y-m-d', strtotime($dconstruction_data['required']))):''; ?>" name="<?php echo $this->slug; ?>_required" id="<?php echo $this->slug; ?>_required">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($dconstruction_data['created_label']!='')?esc_html($dconstruction_data['created_label']):''; ?>" name="<?php echo $this->slug; ?>_created_label" id="<?php echo $this->slug; ?>_created_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo ($dconstruction_data['created']!='')?esc_html(date('Y-m-d', strtotime($dconstruction_data['created']))):''; ?>" name="<?php echo $this->slug; ?>_created" id="<?php echo $this->slug; ?>_created">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($dconstruction_data['completed_label']!='')?esc_html($dconstruction_data['completed_label']):''; ?>" name="<?php echo $this->slug; ?>_completed_label" id="<?php echo $this->slug; ?>_completed_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo ($dconstruction_data['completed']!='')?esc_html(date('Y-m-d', strtotime($dconstruction_data['completed']))):''; ?>" name="<?php echo $this->slug; ?>_completed" id="<?php echo $this->slug; ?>_completed">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($dconstruction_data['sent_label']!='')?esc_html($dconstruction_data['sent_label']):''; ?>" name="<?php echo $this->slug; ?>_sent_label" id="<?php echo $this->slug; ?>_sent_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo ($dconstruction_data['sent']!='')?esc_html(date('Y-m-d', strtotime($dconstruction_data['sent']))):''; ?>" name="<?php echo $this->slug; ?>_sent" id="<?php echo $this->slug; ?>_sent">
							</div>
							<div class="mb-3">
								Ghi chú
								<input type="text" id="<?php echo $this->slug; ?>_note" name="<?php echo $this->slug; ?>_note" class="form-control" value="<?php echo esc_attr($dconstruction_data['note']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo 1
								<input type="text" id="<?php echo $this->slug; ?>_zalo1" name="<?php echo $this->slug; ?>_zalo1" class="form-control" value="<?php echo esc_attr($dconstruction_data['zalo1']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo 2
								<input type="text" id="<?php echo $this->slug; ?>_zalo2" name="<?php echo $this->slug; ?>_zalo2" class="form-control" value="<?php echo esc_attr($dconstruction_data['zalo2']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo 3
								<input type="text" id="<?php echo $this->slug; ?>_zalo3" name="<?php echo $this->slug; ?>_zalo3" class="form-control" value="<?php echo esc_attr($dconstruction_data['zalo3']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo 4
								<input type="text" id="<?php echo $this->slug; ?>_zalo4" name="<?php echo $this->slug; ?>_zalo4" class="form-control" value="<?php echo esc_attr($dconstruction_data['zalo4']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo 5
								<input type="text" id="<?php echo $this->slug; ?>_zalo5" name="<?php echo $this->slug; ?>_zalo5" class="form-control" value="<?php echo esc_attr($dconstruction_data['zalo5']); ?>">
							</div>
							<div class="mb-3">
								Link dữ liệu 1
								<input type="text" id="<?php echo $this->slug; ?>_url1" name="<?php echo $this->slug; ?>_url1" class="form-control" value="<?php echo esc_attr($dconstruction_data['url1']); ?>">
							</div>
							<div class="mb-3">
								Link dữ liệu 2
								<input type="text" id="<?php echo $this->slug; ?>_url2" name="<?php echo $this->slug; ?>_url2" class="form-control" value="<?php echo esc_attr($dconstruction_data['url2']); ?>">
							</div>
							<div class="mb-3">
								Link dữ liệu 3
								<input type="text" id="<?php echo $this->slug; ?>_url3" name="<?php echo $this->slug; ?>_url3" class="form-control" value="<?php echo esc_attr($dconstruction_data['url3']); ?>">
							</div>
							<div class="mb-3">
								Link dữ liệu 4
								<input type="text" id="<?php echo $this->slug; ?>_url4" name="<?php echo $this->slug; ?>_url4" class="form-control" value="<?php echo esc_attr($dconstruction_data['url4']); ?>">
							</div>
							<div class="mb-3">
								Link dữ liệu 5
								<input type="text" id="<?php echo $this->slug; ?>_url5" name="<?php echo $this->slug; ?>_url5" class="form-control" value="<?php echo esc_attr($dconstruction_data['url5']); ?>">
							</div>
							<div class="mb-3">
								Link dữ liệu 6
								<input type="text" id="<?php echo $this->slug; ?>_url6" name="<?php echo $this->slug; ?>_url6" class="form-control" value="<?php echo esc_attr($dconstruction_data['url6']); ?>">
							</div>
							<div class="mb-3">
								Link dữ liệu 7
								<input type="text" id="<?php echo $this->slug; ?>_url7" name="<?php echo $this->slug; ?>_url7" class="form-control" value="<?php echo esc_attr($dconstruction_data['url7']); ?>">
							</div>
							<div class="mb-3">
								Link dữ liệu 8
								<input type="text" id="<?php echo $this->slug; ?>_url8" name="<?php echo $this->slug; ?>_url8" class="form-control" value="<?php echo esc_attr($dconstruction_data['url8']); ?>">
							</div>
							<div class="mb-3">
								Link dữ liệu 9
								<input type="text" id="<?php echo $this->slug; ?>_url9" name="<?php echo $this->slug; ?>_url9" class="form-control" value="<?php echo esc_attr($dconstruction_data['url9']); ?>">
							</div>
							<div class="mb-3">
								Link dữ liệu 10
								<input type="text" id="<?php echo $this->slug; ?>_url10" name="<?php echo $this->slug; ?>_url10" class="form-control" value="<?php echo esc_attr($dconstruction_data['url10']); ?>">
							</div>
							
						</div>
					</div>
				</div>
				
			</div>
			<div id="edit-<?php echo $this->slug; ?>-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-<?php echo $this->slug; ?>-submit">Lưu lại</button>
			</div>	
		</form>
		<?php
		$form = ob_get_clean();

		return $this->ok( [
					'form' => $form
				] );
	}

	public function fetch_dconstruction_data(\WP_REST_Request $request) {
		$id = ($request->has_param('id'))?absint($request->get_param('id')):0;

		if (!$id) {
			return $this->error( ('rest_' . $this->slug . '_not_found'), 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$dconstruction = get_post($id);

		if (!$dconstruction || $dconstruction->post_type !== $this->slug) {
			return $this->error( ('rest_' . $this->slug . '_not_found'), 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$clients = get_terms([
			'taxonomy' => 'passwords',
			'hide_empty' => false,
		]);

		$has_data = false;
		
		ob_start();
		echo ('<table class="' . $this->slug . '-data table table-striped table-hover table-bordered">');
		foreach ($clients as $client) {
			$dconstruction_data = $this->get_dconstruction_data($id, $client->term_id);

			// 'zalo1'=>'',
			// 'zalo2'=>'',
			// 'zalo3'=>'',
			// 'zalo4'=>'',
			// 'zalo5'=>'',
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
			

			if(
				empty($dconstruction_data['zalo1']) && 
				empty($dconstruction_data['zalo2']) && 
				empty($dconstruction_data['zalo3']) && 
				empty($dconstruction_data['zalo4']) && 
				empty($dconstruction_data['zalo5']) && 
				empty($dconstruction_data['url1']) && 
				empty($dconstruction_data['url2']) && 
				empty($dconstruction_data['url3']) && 
				empty($dconstruction_data['url4']) && 
				empty($dconstruction_data['url5']) && 
				empty($dconstruction_data['url6']) && 
				empty($dconstruction_data['url7']) && 
				empty($dconstruction_data['url8']) && 
				empty($dconstruction_data['url9']) && 
				empty($dconstruction_data['url10'])
				
			) {
				continue;
			}

			$has_data = true;
			?>
			<tr class="table-dark">
				<td colspan="2"><h6 class="text-uppercase fw-bold p-0 m-0"><?=esc_html($client->name)?></h6></td>
			</tr>
			<tr>
				<td width="150">Link nhóm zalo 1:</td>
				<td><a href="<?=esc_url($dconstruction_data['zalo1'])?>" target="_blank"><?=esc_url($dconstruction_data['zalo1'])?></a></td>
			</tr>
			<tr>
				<td>Link nhóm zalo 2:</td>
				<td><a href="<?=esc_url($dconstruction_data['zalo2'])?>" target="_blank"><?=esc_url($dconstruction_data['zalo2'])?></a></td>
			</tr>
			<tr>
				<td>Link nhóm zalo 3:</td>
				<td><a href="<?=esc_url($dconstruction_data['zalo3'])?>" target="_blank"><?=esc_url($dconstruction_data['zalo3'])?></a></td>
			</tr>
			<tr>
				<td>Link nhóm zalo 4:</td>
				<td><a href="<?=esc_url($dconstruction_data['zalo4'])?>" target="_blank"><?=esc_url($dconstruction_data['zalo4'])?></a></td>
			</tr>
			<tr>
				<td>Link nhóm zalo 5:</td>
				<td><a href="<?=esc_url($dconstruction_data['zalo5'])?>" target="_blank"><?=esc_url($dconstruction_data['zalo5'])?></a></td>
			</tr>
			<tr>
				<td>Link dữ liệu 1:</td>
				<td><a href="<?=esc_url($dconstruction_data['url1'])?>" target="_blank"><?=esc_url($dconstruction_data['url1'])?></a></td>
			</tr>
			<tr>
				<td>Link dữ liệu 2:</td>
				<td><a href="<?=esc_url($dconstruction_data['url2'])?>" target="_blank"><?=esc_url($dconstruction_data['url2'])?></a></td>
			</tr>
			<tr>
				<td>Link dữ liệu 3:</td>
				<td><a href="<?=esc_url($dconstruction_data['url3'])?>" target="_blank"><?=esc_url($dconstruction_data['url3'])?></a></td>
			</tr>
			<tr>
				<td>Link dữ liệu 4:</td>
				<td><a href="<?=esc_url($dconstruction_data['url4'])?>" target="_blank"><?=esc_url($dconstruction_data['url4'])?></a></td>
			</tr>
			<tr>
				<td>Link dữ liệu 5:</td>
				<td><a href="<?=esc_url($dconstruction_data['url5'])?>" target="_blank"><?=esc_url($dconstruction_data['url5'])?></a></td>
			</tr>
			<tr>
				<td>Link dữ liệu 6:</td>
				<td><a href="<?=esc_url($dconstruction_data['url6'])?>" target="_blank"><?=esc_url($dconstruction_data['url6'])?></a></td>
			</tr>
			<tr>
				<td>Link dữ liệu 7:</td>
				<td><a href="<?=esc_url($dconstruction_data['url7'])?>" target="_blank"><?=esc_url($dconstruction_data['url7'])?></a></td>
			</tr>
			<tr>
				<td>Link dữ liệu 8:</td>
				<td><a href="<?=esc_url($dconstruction_data['url8'])?>" target="_blank"><?=esc_url($dconstruction_data['url8'])?></a></td>
			</tr>
			<tr>
				<td>Link dữ liệu 9:</td>
				<td><a href="<?=esc_url($dconstruction_data['url9'])?>" target="_blank"><?=esc_url($dconstruction_data['url9'])?></a></td>
			</tr>
			<tr>
				<td>Link dữ liệu 10:</td>
				<td><a href="<?=esc_url($dconstruction_data['url10'])?>" target="_blank"><?=esc_url($dconstruction_data['url10'])?></a></td>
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

	public function get_default_data($dconstruction_id) {
		return [
			'stage_options' => fw_get_db_post_option($dconstruction_id, ($this->slug . '_stage_options')),
			'content' => fw_get_db_post_option($dconstruction_id, ($this->slug . '_content')),
			'content_voice' => fw_get_db_post_option($dconstruction_id, ($this->slug . '_content_voice')),
			'zalo' => fw_get_db_post_option($dconstruction_id, ($this->slug . '_zalo')),
			'pcpath' => fw_get_db_post_option($dconstruction_id, ($this->slug . '_pcpath')),
			'url' => fw_get_db_post_option($dconstruction_id, ($this->slug . '_default_url')),
			
		];
	}

	public function set_data($client, $data) {
		return update_term_meta( $client, $this->slug, $data );
	}

	public function get_dconstruction_data($dconstruction, $client) {
		$data = $this->get_data($client);
		return $this->item_data_from_data($dconstruction, $data);
	}

	public function get_data($client) {
		$data = get_term_meta($client, $this->slug, true);
		if(!is_array($data)) $data = [];
		return $data;
	}

	public function edit_modal() {
		$this->modal( ('edit-' . $this->slug), [ 'static' => true ] );
		$this->modal( ($this->slug . '-data'), [ 'body' => 'Đang tải...' ] );
	}

}
