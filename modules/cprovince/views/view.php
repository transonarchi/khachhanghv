<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$shortcode = $this; // module hiện tại (View_Module::render)

/**
 * @var array $atts
 */
global $current_client;

$cpricing_cats = get_terms(['taxonomy' => 'cpricing_cat','parent'=>0]);

if($cpricing_cats && $current_client) {

	$cprovince_hide = get_term_meta($current_client->term_id, 'cprovince_hide', true);
	if(empty($cprovince_hide)) $cprovince_hide = [];

	$cprovince_removed = get_term_meta($current_client->term_id, 'cprovince_removed', true);
	if(empty($cprovince_removed)) $cprovince_removed = [];

	$data = $shortcode->get_data($current_client->term_id);
	?>
	<div class="fw-shortcode-cprovinces">
		<div class="accordion">
		<?php
		foreach ($cpricing_cats as $key => $value) {
			$cprovinces = get_posts([
				'post_type' => 'cprovince',
				'posts_per_page' => -1,
				'post_status' => 'publish',
				'fields' => 'ids',
				'tax_query' => [
					'cat' => [
						'taxonomy' => 'cpricing_cat',
						'field' => 'id',
						'terms' => [$value->term_id]
					]
				],
				'orderby' => [
					'menu_order' => 'ASC',
					'date' => 'DESC',
					'ID' => 'DESC'
				]
			]);

			if($cprovinces) {
			?>
			<section class="accordion-item mb-3">
				<h2 class="accordion-header" id="accordion-header-<?=$value->term_id?>">
					<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#panels-<?=$value->term_id?>" aria-expanded="true" aria-controls="panels-<?=$value->term_id?>"><?=esc_html($value->name)?></button>
				</h2>
				<div id="panels-<?=$value->term_id?>" class="accordion-collapse collapse show">
	  				<div class="accordion-body">
						<div class="row items justify-content-center<?php if(!wp_is_mobile()) { ?> cprovince-sortable<?php } ?>">
						<?php
						foreach($cprovinces as $cprovince_id) {
							$default_data = $shortcode->get_default_data($cprovince_id);

							$cprovince_data = $shortcode->item_data_from_data($cprovince_id, $data);

							$item_class = '';

							if(in_array($cprovince_id, $cprovince_hide)) {
								$item_class .= ' active';
							}

							if(in_array($cprovince_id, $cprovince_removed)) {
								$item_class .= ' removed';
							}
							?>
							<div class="col-lg-3 col-md-6 estimate-item cprovince-item cprovince-item-<?=$cprovince_id?> mb-4<?=$item_class?>" data-id="<?=$cprovince_id?>">
								<div class="cprovince cprovince-<?=$cprovince_id?> border border-dark h-100 bg-black position-relative pb-5">
									<div class="row g-0 progressing-bar cprovince-progress text-center text-yellow">
										<div class="col estimate-required cprovince-required">
										<?php
										if($cprovince_data['required']!='') {
											?>
											<div class="bg-danger" title="<?=esc_attr($cprovince_data['required_label'])?>">
												<?php echo esc_html(date('d/m', strtotime($cprovince_data['required']))); ?>
											</div>
											<?php
										}
										?>
										</div>
										<div class="col estimate-received cprovince-received">
											<?php
											if($cprovince_data['received']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($cprovince_data['received_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($cprovince_data['received']))); ?>
												</div>
												<?php
											}
											?>
										</div>
										<div class="col estimate-completed cprovince-completed">
											<?php
											if($cprovince_data['completed']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($cprovince_data['completed_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($cprovince_data['completed']))); ?>
												</div>
												<?php
											}
											?>
										</div>
										<div class="col estimate-sent cprovince-sent">
											<?php
											if($cprovince_data['sent']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($cprovince_data['sent_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($cprovince_data['sent']))); ?>
												</div>
												<?php
											}
											?>
										</div>	
									</div>
									<div class="cprovince-thumbnail position-relative">
										<div class="cprovince-control position-absolute top-0 start-0 p-1 z-3 d-flex flex-wrap">
											<div class="cprovince-require-content">
											<?php
											if($default_data['content']!='') {
												$cprovince_content = '<div class="copy-text">'.wp_format_content($default_data['content']).'</div><div class="text-end mb-3">';

												if(isset($default_data['content_voice']['attachment_id'])) {
													$cprovince_content .= '<div class="require-content-voice d-flex">'.wp_audio_shortcode(['src'=>$default_data['content_voice']['url'], 'preload'  => 'none', 'class'=>'wp-audio-shortcode', 'style'=>'width: 300px;']);

													$cprovince_content .= '<a href="'.admin_url("admin-ajax.php").'?action=force_download_attachment&id='.$default_data['content_voice']['attachment_id'].'" download class="audio-download d-flex align-items-center px-2 text-white"><span class="dashicons dashicons-download" target="_blank"></span></a></div>';
												}

												$cprovince_content .= '<a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
												?>
												<button type="button" class="btn-shadow btn btn-sm btn-primary fw-bold me-1" data-bs-toggle="popover"<?php echo (isset($default_data['content_voice']['attachment_id']))?' data-bs-custom-class="popover-has-voice"':''?> data-bs-title="Nội dung yêu cầu" data-bs-content="<?=esc_attr($cprovince_content)?>" data-bs-html="true" data-bs-sanitize="false">Đề bài</button>
												<?php
											}
											?>
											</div>
											<div class="required-content">
											<?php
											if($cprovince_data['required_content']!='') {
												$required_content = '<div class="copy-text">'.wp_get_the_content($cprovince_data['required_content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
												?>
												<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($required_content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
												<?php
											}
											?>
											</div>
											
											<div class="w-100 pt-2">
												<div class="file-download my-1">
												<?php
												if($cprovince_data['file_id']!='') {
													$attachment_url = wp_get_attachment_url($cprovince_data['file_id']);
													if($attachment_url) {
													?>
													<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="<?=esc_url($attachment_url)?>" target="_blank">DỰ TOÁN</a>
													<?php
													}
												} elseif(isset($default_data['file']['attachment_id'])) {
													$attachment_url = wp_get_attachment_url($default_data['file']['attachment_id']);
													if($attachment_url) {
													?>
													<a class="btn-shadow btn btn-sm btn-primary fw-bold me-1" href="<?=esc_url($attachment_url)?>" target="_blank">DỰ TOÁN</a>
													<?php
													}
												}
												?>
												</div>
												<?php
												if($default_data['profile']) {
													$cprovince_profile_url = wp_get_attachment_url($default_data['profile']['attachment_id']);
													if($cprovince_profile_url) {
													?>
													<div class="my-1"><a class="btn-shadow btn btn-sm btn-primary fw-bold" href="<?=esc_url($cprovince_profile_url)?>" target="_blank">HSNL</a></div>
													<?php
													}
												}

												if($default_data['sample']) {
													$cprovince_sample_url = wp_get_attachment_url($default_data['sample']['attachment_id']);
													if($cprovince_sample_url) {
													?>
													<div class="my-1"><a class="btn-shadow btn btn-sm btn-primary fw-bold" href="<?=esc_url($cprovince_sample_url)?>" target="_blank">NHÀ MẪU</a></div>
													<?php
													}
												}

												if($default_data['contract']) {
													$cprovince_contract_url = wp_get_attachment_url($default_data['contract']['attachment_id']);
													if($cprovince_contract_url) {
													?>
													<div class="my-1"><a class="btn-shadow btn btn-sm btn-primary fw-bold" href="<?=esc_url($cprovince_contract_url)?>" target="_blank">HỢP ĐỒNG</a></div>
													<?php
													}
												}
												?>	
											</div>
										</div>
										<div class="thumbnail-image position-absolute w-100 h-100 start-0 top-0 border-top border-bottom border-dark">
											<?php
											if(has_post_thumbnail( $cprovince_id )) {
												echo get_the_post_thumbnail( $cprovince_id, 'full' );
											} else {
												?>
												<div class="thumbnail-title d-flex w-100 h-100 align-items-center text-center justify-content-center">
													<?=nl2br(esc_textarea(get_post_meta($cprovince_id, '_thumbnail_title', true)))?>
												</div>
												<?php
											}
											?>
										</div>

										<div class="cprovince-control position-absolute bottom-0 end-0 m-1">
											<?php if(current_user_can('edit_cprovinces')) { ?>
											<div class="d-flex mt-2 justify-content-end">
												<button class="cprovince-data btn btn-sm btn-info ms-1 dashicons-before dashicons-info-outline" type="button" data-bs-toggle="modal" data-bs-target="#cprovince-data" data-cprovince="<?=$cprovince_id?>" data-cprovince-title="<?php echo esc_attr(get_the_title( $cprovince_id )); ?>">
												</button>
											</div>
											<div class="d-flex mt-2 justify-content-end">
												<button class="cprovince-toggle btn btn-sm btn-danger ms-1" type="button" data-client="<?=$current_client->term_id?>" data-cprovince="<?=$cprovince_id?>" data-cprovince-title="<?php echo esc_attr(get_the_title( $cprovince_id )); ?>" title="<?php echo (in_array($cprovince_id, $cprovince_removed))?'Sử dụng':'Loại bỏ'; ?>"></button>

												<button class="cprovince-hide btn btn-sm btn-danger text-yellow ms-1" type="button" data-client="<?=$current_client->term_id?>" data-cprovince="<?=$cprovince_id?>" data-cprovince-title="<?php echo esc_attr(get_the_title( $cprovince_id )); ?>" title="Ẩn/Hiện"></button>

												<a href="<?php echo get_edit_post_link( $cprovince_id ); ?>" class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" target="blank" title="Sửa chi tiết"><span class="dashicons dashicons-edit-page"></span></a>
												
												<button type="button" class="btn btn-sm btn-danger btn-shadow text-yellow fw-bold ms-1" data-bs-toggle="modal" data-bs-target="#edit-cprovince" data-client="<?=$current_client->term_id?>" data-cprovince="<?=$cprovince_id?>" data-cprovince-title="<?php echo esc_attr(get_the_title( $cprovince_id )); ?>"><span class="dashicons dashicons-edit" title="Sửa nhanh"></span></button>
												<?php } ?>
											</div>
										</div>
										
										<div class="cprovince-control zalo-link position-absolute top-0 end-0 p-1 d-flex">
										<?php if($cprovince_data['zalo']) { ?>
											<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="<?=esc_url($cprovince_data['zalo'])?>" target="_blank">Zalo</a>
										<?php } ?>
										<?php if($default_data['zalo']) { ?>
											<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="<?=esc_url($default_data['zalo'])?>" target="_blank">Zalo</a>
										<?php } ?>
										</div>

										<div class="cprovince-control position-absolute start-0 bottom-0 p-1 z-3 d-flex">
											<?php if($default_data['url']) { ?>
											<a class="btn btn-sm btn-primary btn-shadow fw-bold me-1" href="<?=esc_url($default_data['url'])?>" target="_blank">Gốc</a>
											<?php } ?>
											<?php if($default_data['pcpath']) { ?>
											<a class="btn btn-sm btn-primary btn-shadow fw-bold me-1" href="openfolder://open?path=<?=esc_attr($default_data['pcpath'])?>" target="_blank">Thư mục</a>
											<?php } ?>
										</div>
									</div>
									<div class="cprovince-info text-center px-1">
										<div class="cprovince-title pt-3 mb-1 fs-5 text-green text-uppercase">
											<?php echo esc_html(get_the_title( $cprovince_id )); ?>
										</div>
										
										<?php
										$cprovince_value = ($cprovince_data['value']!='')?$cprovince_data['value']:$default_data['value'];
										
										if($cprovince_value!='') {
											$phone_number_2 = sanitize_phone_number($cprovince_value);
											?>
											<div class="cprovince-value mb-1 d-flex justify-content-center align-items-center flex-wrap">
												<span class="text-<?=(($cprovince_data['value']!='')?'red':'yellow')?> fw-bold"><?php echo esc_html($cprovince_value); ?></span>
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

										$cprovince_unit = ($cprovince_data['unit']!='')?$cprovince_data['unit']:$default_data['unit'];
										if($cprovince_unit) {
										?>
										<div class="cprovince-unit mb-1">
											<div class="text-<?=(($cprovince_data['unit']!='')?'red':'yellow')?> fw-bold"><?php echo esc_html($cprovince_unit); ?></div>
										</div>
										<?php
										}
										?>

										<div class="d-flex flex-wrap justify-content-center cprovince-url mb-3">
											<?php
											if($cprovince_data['file1']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($cprovince_data['file1']))?>" target="_blank">Slice 1</a>
												<?php
											}
											if(isset($cprovince_data['url']) && $cprovince_data['url']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprovince_data['url'])?>" target="_blank">Link 1</a>
												<?php
											}
											if($cprovince_data['file2']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($cprovince_data['file2']))?>" target="_blank">Slice 2</a>
												<?php
											}
											if(isset($cprovince_data['url2']) && $cprovince_data['url2']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprovince_data['url2'])?>" target="_blank">Link 2</a>
												<?php
											}
											if($cprovince_data['file3']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($cprovince_data['file3']))?>" target="_blank">Slice 3</a>
												<?php
											}
											if(isset($cprovince_data['url3']) && $cprovince_data['url3']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprovince_data['url3'])?>" target="_blank">Link 3</a>
												<?php
											}
											if($cprovince_data['file4']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($cprovince_data['file4']))?>" target="_blank">Slice 4</a>
												<?php
											}
											if(isset($cprovince_data['url4']) && $cprovince_data['url4']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprovince_data['url4'])?>" target="_blank">Link 4</a>
												<?php
											}
											if($cprovince_data['file5']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($cprovince_data['file5']))?>" target="_blank">Slice 5</a>
												<?php
											}
											if(isset($cprovince_data['url5']) && $cprovince_data['url5']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprovince_data['url5'])?>" target="_blank">Link 5</a>
												<?php
											}
											if($cprovince_data['file6']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($cprovince_data['file6']))?>" target="_blank">Slice 6</a>
												<?php
											}
											if(isset($cprovince_data['url6']) && $cprovince_data['url6']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprovince_data['url6'])?>" target="_blank">Link 6</a>
												<?php
											}
											if($cprovince_data['file7']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($cprovince_data['file7']))?>" target="_blank">Slice 7</a>
												<?php
											}
											if(isset($cprovince_data['url7']) && $cprovince_data['url7']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprovince_data['url7'])?>" target="_blank">Link 7</a>
												<?php
											}
											if($cprovince_data['file8']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($cprovince_data['file8']))?>" target="_blank">Slice 8</a>
												<?php
											}
											if(isset($cprovince_data['url8']) && $cprovince_data['url8']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprovince_data['url8'])?>" target="_blank">Link 8</a>
												<?php
											}
											if($cprovince_data['file9']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($cprovince_data['file9']))?>" target="_blank">Slice 9</a>
												<?php
											}
											if(isset($cprovince_data['url9']) && $cprovince_data['url9']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprovince_data['url9'])?>" target="_blank">Link 9</a>
												<?php
											}
											if($cprovince_data['file10']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1 text-yellow" href="<?=esc_url(wp_get_attachment_url($cprovince_data['file10']))?>" target="_blank">Slice 10</a>
												<?php
											}
											if(isset($cprovince_data['url10']) && $cprovince_data['url10']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($cprovince_data['url10'])?>" target="_blank">Link 10</a>
												<?php
											}
											?>
										</div>
									</div>

									<button type="button" class="arrange-item btn btn-sm btn-warning dashicons-before dashicons-arrow-up-alt position-absolute start-0 bottom-0 ms-1 mb-1" data-direction="start" data-id="<?=$cprovince_id?>" title="Đẩy lên đầu"></button>
									<button type="button" class="arrange-item btn btn-sm btn-warning dashicons-before dashicons-arrow-down-alt position-absolute end-0 bottom-0 me-1 mb-1" data-direction="end" data-id="<?=$cprovince_id?>" title="Đẩy xuống cuối"></button>
								</div>
							</div>
						<?php
						}
						?>
						</div>
					</div>
				</div>
			</section>
			<?php
			}
		}
		?>
		</div>
	</div>
	<?php
}