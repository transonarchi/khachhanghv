<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$shortcode = $this; // module hiện tại (View_Module::render)

/**
 * @var array $atts
 */
global $current_ppcustomer;

$slug = esc_attr($shortcode->slug()); // tiền tố class/id HTML theo slug module (dùng chung cho các module cùng kiểu)

$pprogress_cats = get_terms(['taxonomy' => $shortcode->taxonomy(),'parent'=>0]);

if($pprogress_cats && $current_ppcustomer) {

	$pprogress_show = get_term_meta($current_ppcustomer->term_id, $shortcode->slug().'_show', true);
	if(empty($pprogress_show)) $pprogress_show = [];

	$pprogress_removed = get_term_meta($current_ppcustomer->term_id, $shortcode->slug().'_removed', true);
	if(empty($pprogress_removed)) $pprogress_removed = [];

	$data = $shortcode->get_data($current_ppcustomer->term_id);

	?>
	<div class="fw-shortcode-<?=$slug?>s">
		<div class="accordion">
		<?php
		foreach ($pprogress_cats as $key => $value) {
		?>
		<section class="accordion-item mb-3">
			<h2 class="accordion-header" id="accordion-header-<?=$value->term_id?>">
				<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#panels-<?=$value->term_id?>" aria-expanded="true" aria-controls="panels-<?=$value->term_id?>"><?=esc_html($value->name)?></button>
			</h2>
			<div id="panels-<?=$value->term_id?>" class="accordion-collapse collapse show">
  				<div class="accordion-body">
					<div class="row items justify-content-center<?php if(!wp_is_mobile()) { ?> <?=$slug?>-sortable<?php } ?>">
					<?php
					$pprogresss = get_posts([
						'post_type' => $shortcode->post_type(),
						'posts_per_page' => -1,
						'post_status' => 'publish',
						'fields' => 'ids',
						'tax_query' => [
							'cat' => [
								'taxonomy' => $shortcode->taxonomy(),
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
					if($pprogresss) {
						foreach($pprogresss as $pprogress_id) {
							
							$default = $shortcode->get_default_data($pprogress_id);

							$pprogress_data = $shortcode->item_data_from_data($pprogress_id, $data);

							$item_class = '';

							if(in_array($pprogress_id, $pprogress_show)) {
								$item_class .= ' active';
							}

							if(in_array($pprogress_id, $pprogress_removed)) {
								$item_class .= ' removed';
							}
							?>
							<div class="col-lg-3 col-md-6 <?=$slug?>-item <?=$slug?>-item-<?=$pprogress_id?> mb-4<?=$item_class?>" data-id="<?=$pprogress_id?>">
								<div class="<?=$slug?> <?=$slug?>-<?=$pprogress_id?> border border-dark h-100 bg-black position-relative pb-5">
									<div class="row g-0 progressing-bar <?=$slug?>-progress text-center text-yellow">
										<div class="col <?=$slug?>-proc1">
										<?php
										if($pprogress_data['proc1']!='') {
											?>
											<div class="bg-danger" title="<?=esc_attr($pprogress_data['proc1_label'])?>">
												<?php echo esc_html(date('d/m', strtotime($pprogress_data['proc1']))); ?>
											</div>
											<?php
										}
										?>
										</div>
										<div class="col <?=$slug?>-proc2">
											<?php
											if($pprogress_data['proc2']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($pprogress_data['proc2_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($pprogress_data['proc2']))); ?>
												</div>
												<?php
											}
											?>
										</div>
										<div class="col <?=$slug?>-proc3">
											<?php
											if($pprogress_data['proc3']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($pprogress_data['proc3_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($pprogress_data['proc3']))); ?>
												</div>
												<?php
											}
											?>
										</div>
										<div class="col <?=$slug?>-proc4">
											<?php
											if($pprogress_data['proc4']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($pprogress_data['proc4_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($pprogress_data['proc4']))); ?>
												</div>
												<?php
											}
											?>
										</div>	
									</div>
									<div class="<?=$slug?>-thumbnail position-relative">
										<div class="<?=$slug?>-images position-absolute w-100 h-100<?php echo ($pprogress_data['images'])?' z-2':''; ?>">
											<?php
											if($pprogress_data['images']) {
												$index = 0;
												foreach ($pprogress_data['images'] as $attachment_id) {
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
											}
											?>
										</div>
										<div class="<?=$slug?>-control position-absolute top-0 start-0 p-1 z-3 d-flex flex-wrap">
											<div class="<?=$slug?>-default-content">
											<?php
											if($default['content']!='') {
												$pprogress_content = '<div class="copy-text">'.wp_format_content($default['content']).'</div><div class="text-end mb-3">';

												if(isset($default['content_voice']['attachment_id'])) {
													$pprogress_content .= '<div class="require-content-voice d-flex">'.wp_audio_shortcode(['src'=>$default['content_voice']['url'], 'preload'  => 'none', 'class'=>'wp-audio-shortcode', 'style'=>'width: 300px;']);

													$pprogress_content .= '<a href="'.admin_url("admin-ajax.php").'?action=force_download_attachment&id='.$default['content_voice']['attachment_id'].'" download class="audio-download d-flex align-items-center px-2 text-white"><span class="dashicons dashicons-download" target="_blank"></span></a></div>';
												}

												$pprogress_content .= '<a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
												?>
												<button type="button" class="btn-shadow btn btn-sm btn-primary fw-bold me-1" data-bs-toggle="popover"<?php echo (isset($default['content_voice']['attachment_id']))?' data-bs-custom-class="popover-has-voice"':''?> data-bs-title="Nội dung yêu cầu" data-bs-content="<?=esc_attr($pprogress_content)?>" data-bs-html="true" data-bs-sanitize="false">Đề bài</button>
												<?php
											}
											?>
											</div>
											<div class="<?=$slug?>-content">
											<?php
										
											if($pprogress_data['content']!='') {
												$content = '<div class="copy-text">'.wp_get_the_content($pprogress_data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
												?>
												<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
												<?php
											}
											?>
											</div>
											<div class="w-100 mt-2">
												<div class="file-download">
												<?php
												if($pprogress_data['file_id']!='') {
													$attachment_url = wp_get_attachment_url($pprogress_data['file_id']);
													if($attachment_url) {
													?>
													<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="<?=esc_url($attachment_url)?>" target="_blank">TẢI FILE</a>
													<?php
													}
												}
												?>
												</div>
											</div>
										</div>
										<div class="thumbnail-image position-absolute w-100 h-100 start-0 top-0 border-top border-bottom border-dark">
											<?php
											if(has_post_thumbnail( $pprogress_id )) {
												echo get_the_post_thumbnail( $pprogress_id, 'full' );
											} else {
												?>
												<span class="thumbnail-title d-flex w-100 h-100 align-items-center text-center justify-content-center">
													<?=nl2br(esc_textarea(get_post_meta($pprogress_id, '_thumbnail_title', true)))?>
												</span>
												<?php
											}
											?>
										</div>

										<div class="<?=$slug?>-control position-absolute bottom-0 end-0 m-1 z-3">
										<?php if($shortcode->can_edit()) { ?>
											<div class="d-flex mt-2 justify-content-end">
												<button class="<?=$slug?>-data btn btn-sm btn-info ms-1 dashicons-before dashicons-info-outline" type="button" data-bs-toggle="modal" data-bs-target="#<?=$slug?>-data" data-<?=$slug?>="<?=$pprogress_id?>" data-<?=$slug?>-title="<?php echo esc_attr(get_the_title( $pprogress_id )); ?>">
												</button>
											</div>
											<div class="d-flex mt-2 justify-content-end">
												<button class="<?=$slug?>-toggle btn btn-sm btn-danger ms-1" type="button" data-ppcustomer="<?=$current_ppcustomer->term_id?>" data-<?=$slug?>="<?=$pprogress_id?>" data-<?=$slug?>-title="<?php echo esc_attr(get_the_title( $pprogress_id )); ?>" title="<?php echo (in_array($pprogress_id, $pprogress_removed))?'Sử dụng':'Loại bỏ'; ?>"></button>

												<button class="<?=$slug?>-show btn btn-sm btn-danger text-yellow ms-1" type="button" data-ppcustomer="<?=$current_ppcustomer->term_id?>" data-<?=$slug?>="<?=$pprogress_id?>" data-<?=$slug?>-title="<?php echo esc_attr(get_the_title( $pprogress_id )); ?>" title="Ẩn/Hiện"></button>

												<a href="<?php echo esc_url(get_edit_post_link( $pprogress_id )); ?>" class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" target="blank" title="Sửa chi tiết"><span class="dashicons dashicons-edit-page"></span></a>
											
												<button type="button" class="btn btn-sm btn-danger btn-shadow text-yellow fw-bold ms-1" data-bs-toggle="modal" data-bs-target="#edit-<?=$slug?>" data-ppcustomer="<?=$current_ppcustomer->term_id?>" data-<?=$slug?>="<?=$pprogress_id?>" data-<?=$slug?>-title="<?php echo esc_attr(get_the_title( $pprogress_id )); ?>"><span class="dashicons dashicons-edit" title="Sửa nhanh"></span></button>
											</div>
										<?php } ?>
										</div>
										
										<div class="<?=$slug?>-control zalo-link position-absolute top-0 end-0 p-1 d-flex z-3">
										<?php if($pprogress_data['zalo']) { ?>
											<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="<?=esc_url($pprogress_data['zalo'])?>" target="_blank">Zalo</a>
										<?php } ?>
										<?php if($default['zalo']) { ?>
											<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="<?=esc_url($default['zalo'])?>" target="_blank">Zalo</a>
										<?php } ?>
										</div>

										<div class="<?=$slug?>-control position-absolute start-0 bottom-0 p-1 z-3">
											<div class="d-flex">
												<?php
												if($default['pcpath']) {
												?>
												<a class="btn btn-sm btn-primary btn-shadow fw-bold me-1 mt-2" href="openfolder://open?path=<?=esc_attr($default['pcpath'])?>" target="_blank">Thư mục</a>
												<?php
												}
												?>
											</div>
											<div class="d-flex">
												<?php
												if($default['estimate']) {
												?>
												<a class="btn btn-sm btn-primary btn-shadow fw-bold me-1 mt-2" href="<?=esc_url($default['estimate'])?>" target="_blank">Gốc</a>
												<?php
												}

												if($default['media_link']) {
													$url_parse = parse_url($default['media_link']);
													$folder_cat_slug = str_replace('/folder/', '', $url_parse['path']);
													?>
													<a class="media_url btn btn-sm btn-secondary btn-shadow fw-bold me-1 mt-2" href="<?=esc_url($default['media_link'])?>" data-host="<?=esc_attr($url_parse['host'])?>" data-slug="<?=esc_attr($folder_cat_slug)?>" target="_blank">Media</a>
													<?php
												}
												?>
												<div class="<?=$slug?>-media">
												<?php
												if($pprogress_data['media_link']) {
													$url_parse = parse_url($pprogress_data['media_link']);
													$folder_cat_slug = str_replace('/folder/', '', $url_parse['path']);
													?>
													<a class="media_url media_url_specific btn btn-sm btn-secondary btn-shadow fw-bold me-1 mt-2" href="<?=esc_url($pprogress_data['media_link'])?>" data-host="<?=esc_attr($url_parse['host'])?>" data-slug="<?=esc_attr($folder_cat_slug)?>" target="_blank">Media</a>
													<?php
												}
												?>
												</div>
											</div>
										</div>
									</div>
									<div class="<?=$slug?>-info text-center px-1 pb-2">
										<div class="<?=$slug?>-title pt-3 mb-1 fs-5 text-green text-uppercase">
											<?php echo esc_html(get_the_title( $pprogress_id )); ?>
										</div>
										<?php

										if($default['phone']) {
											$phone_number_2 = sanitize_phone_number($default['phone']);
											?>
											<div class="<?=$slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
												<span class="text-yellow fw-bold"><?php echo esc_html($default['phone']); ?></span>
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

										if($pprogress_data['phone']) {
											$phone_number_2 = sanitize_phone_number($pprogress_data['phone']);
											?>
											<div class="<?=$slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
												<span class="text-red fw-bold"><?php echo esc_html($pprogress_data['phone']); ?></span>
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

										if($default['pconnect']) {
											$phone_number_2 = sanitize_phone_number($default['pconnect']);
											?>
											<div class="<?=$slug?>-pconnect mb-1 d-flex justify-content-center align-items-center flex-wrap">
												<span class="text-yellow fw-bold"><?php echo esc_html($default['pconnect']); ?></span>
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

										if($pprogress_data['pconnect']) {
											$phone_number_2 = sanitize_phone_number($pprogress_data['pconnect']);
											?>
											<div class="<?=$slug?>-pconnect mb-1 d-flex justify-content-center align-items-center flex-wrap">
												<span class="text-red fw-bold"><?php echo esc_html($pprogress_data['pconnect']); ?></span>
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

										
										?>
										<div class="<?=$slug?>-estimate d-flex justify-content-center align-items-center flex-wrap">
											<?php if($pprogress_data['estimate']) { ?>
											<a href="<?=esc_url($pprogress_data['estimate'])?>" class="btn btn-sm btn-danger m-1" target="_blank">Chi tiết</a>
											<?php } ?>
											<?php if($pprogress_data['progress']) { ?>
											<a href="<?=esc_url($pprogress_data['progress'])?>" class="btn btn-sm btn-danger m-1" target="_blank">Tiến độ</a>
											<?php } ?>
											<?php if($default['location']) { ?>
											<a href="<?=esc_url($default['location'])?>" class="btn btn-sm btn-primary m-1" target="_blank">Định vị</a>
											<?php } ?>
										</div>
											
										<div class="d-flex flex-wrap justify-content-center <?=$slug?>-links">
											<?php
											if($pprogress_data['link1']!='') {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link1'])?>" target="_blank">Link 1</a>
												<?php
											}
											if($pprogress_data['link2']!='') {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link2'])?>" target="_blank">Link 2</a>
												<?php
											}
											if($pprogress_data['link3']!='') {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link3'])?>" target="_blank">Link 3</a>
												<?php
											}
											if($pprogress_data['link4']!='') {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link4'])?>" target="_blank">Link 4</a>
												<?php
											}
											if($pprogress_data['link5']!='') {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link5'])?>" target="_blank">Link 5</a>
												<?php
											}
											if($pprogress_data['link6']!='') {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link6'])?>" target="_blank">Link 6</a>
												<?php
											}
											if($pprogress_data['link7']!='') {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link7'])?>" target="_blank">Link 7</a>
												<?php
											}
											if($pprogress_data['link8']!='') {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link8'])?>" target="_blank">Link 8</a>
												<?php
											}
											if($pprogress_data['link9']!='') {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link9'])?>" target="_blank">Link 9</a>
												<?php
											}
											if($pprogress_data['link10']!='') {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($pprogress_data['link10'])?>" target="_blank">Link 10</a>
												<?php
											}
											?>
										</div>
									</div>

									<button type="button" class="arrange-item btn btn-sm btn-warning dashicons-before dashicons-arrow-up-alt position-absolute start-0 bottom-0 ms-1 mb-1" data-direction="start" data-id="<?=$pprogress_id?>" title="Đẩy lên đầu"></button>
									<button type="button" class="arrange-item btn btn-sm btn-warning dashicons-before dashicons-arrow-down-alt position-absolute end-0 bottom-0 me-1 mb-1" data-direction="end" data-id="<?=$pprogress_id?>" title="Đẩy xuống cuối"></button>
								</div>
							</div>
					<?php }
					}
					?>
					</div>
				</div>
			</div>
		</section>
		<?php
		}
		?>
		</div>
	</div>
	<?php
}