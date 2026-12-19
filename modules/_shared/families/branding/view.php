<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}
$shortcode = $this; // module hiện tại (View_Module::render)

// nút "Gốc/Slides/Thư mục": 'inline' = một hàng (cservice), 'rows' = hai hàng (branding), xem HV_Branding_Family_Module::FAMILY_DEFAULTS
$control_rows = ('rows' === $this->family_arg('control_layout'));
// hàm định dạng nội dung "ÁP DỤNG" trong popover: wp_format_content hoặc wp_get_the_content
$format_content = ('the_content' === $this->family_arg('content_formatter')) ? 'wp_get_the_content' : 'wp_format_content';

/**
 * @var array $atts
 */
$item_cats = get_terms(['taxonomy' => $this->taxonomy(),'parent'=>0]);

if($item_cats) {
?>
<div class="fw-shortcode-<?=$this->slug?>s">
	<div class="accordion">
		<?php
		foreach ($item_cats as $key => $value) {
		?>
		<section class="accordion-item mb-3">
			<h2 class="accordion-header" id="accordion-header-<?=$value->term_id?>">
				<button class="accordion-button text-uppercase" type="button" data-bs-toggle="collapse" data-bs-target="#panels-<?=$key?>" aria-expanded="true" aria-controls="panels-<?=$key?>"><?=esc_html($value->name)?></button>
			</h2>
			<div id="panels-<?=$key?>" class="accordion-collapse collapse show">
				<div class="accordion-body">
					<div class="row items justify-content-center<?php if(!wp_is_mobile()) { ?> <?=$this->slug?>-sortable<?php } ?>">
					<?php
					$items = get_posts([
						'post_type' => $this->post_type(),
						'posts_per_page' => -1,
						'post_status' => 'publish',
						'fields' => 'ids',
						'tax_query' => [
							'cat' => [
								'taxonomy' => $this->taxonomy(),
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
					if($items) {
						foreach($items as $item_id) {
							
							$default = $shortcode->get_default_data($item_id);

							$default_files = [];

							if($default['file1']) $default_files['file1'] = $default['file1'];
							if($default['file2']) $default_files['file2'] = $default['file2'];
							if($default['file3']) $default_files['file3'] = $default['file3'];
							if($default['file4']) $default_files['file4'] = $default['file4'];
							if($default['file5']) $default_files['file5'] = $default['file5'];

							$item_data = $shortcode->get_data($item_id);

							$item_removed = get_post_meta( $item_id, '_'.$this->slug.'_removed', true );
							$item_hide = get_post_meta( $item_id, '_'.$this->slug.'_hide', true );

							$item_class = '';

							if($item_hide=='no') {
								$item_class .= ' active';
							}

							if($item_removed=='yes') {
								$item_class .= ' removed';
							}
							
							?>
							<div class="col-lg-3 col-md-6 <?=$this->slug?>-item <?=$this->slug?>-item-<?=$item_id?> mb-4<?=$item_class?>" data-id="<?=$item_id?>">
								<div class="<?=$this->slug?> <?=$this->slug?>-<?=$item_id?> h-100 bg-black border border-dark position-relative pb-5">
									<div class="row g-0 progressing-bar <?=$this->slug?>-progress text-center text-yellow">
										<div class="col <?=$this->slug?>-proc1">
										<?php
										if($item_data['proc1']!='') {
											?>
											<div class="bg-danger" title="<?=esc_attr($item_data['proc1_label'])?>">
												<?php echo esc_html(date('d/m', strtotime($item_data['proc1']))); ?>
											</div>
											<?php
										}
										?>
										</div>
										<div class="col <?=$this->slug?>-proc2">
											<?php
											if($item_data['proc2']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($item_data['proc2_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($item_data['proc2']))); ?>
												</div>
												<?php
											}
											?>
										</div>
										<div class="col <?=$this->slug?>-proc3">
											<?php
											if($item_data['proc3']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($item_data['proc3_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($item_data['proc3']))); ?>
												</div>
												<?php
											}
											?>
										</div>
										<div class="col <?=$this->slug?>-proc4">
											<?php
											if($item_data['proc4']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($item_data['proc4_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($item_data['proc4']))); ?>
												</div>
												<?php
											}
											?>
										</div>	
									</div>
									<div class="<?=$this->slug?>-thumbnail position-relative">
										<div class="<?=$this->slug?>-control position-absolute top-0 start-0 p-1 z-3 d-flex">
											<div class="<?=$this->slug?>-default-content">
											<?php
											if($default['content']!='') {
												$require_content = '<div class="copy-text">'.wp_format_content($default['content']).'</div><div class="text-end mb-3">';

												if(isset($default['content_voice']['attachment_id'])) {
													$require_content .= '<div class="require-content-voice d-flex">'.wp_audio_shortcode(['src'=>$default['content_voice']['url'], 'preload'  => 'none', 'class'=>'wp-audio-shortcode', 'style'=>'width: 300px;']);

													$require_content .= '<a href="'.admin_url("admin-ajax.php").'?action=force_download_attachment&id='.$default['content_voice']['attachment_id'].'" download class="audio-download d-flex align-items-center px-2 text-white"><span class="dashicons dashicons-download" target="_blank"></span></a></div>';
												}

												$require_content .= '<a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
												?>
												<button type="button" class="btn-shadow btn btn-sm btn-primary fw-bold me-1" data-bs-toggle="popover"<?php echo (isset($default['content_voice']['attachment_id']))?' data-bs-custom-class="popover-has-voice"':''?> data-bs-title="Nội dung yêu cầu" data-bs-content="<?=esc_attr($require_content)?>" data-bs-html="true" data-bs-sanitize="false">Đề bài</button>
												<?php
											}
											?>
											</div>
											<div class="<?=$this->slug?>-content">
											<?php
											if($item_data['content']!='') {
												$content = '<div class="copy-text">'.$format_content($item_data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
												?>
												<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
												<?php
											}
											?>
											</div>
										</div>

										<div class="thumbnail-image position-absolute w-100 h-100 start-0 top-0 border-bottom border-top border-dark">
											<?php
											if(has_post_thumbnail( $item_id )) {
												echo get_the_post_thumbnail( $item_id, 'full' );
											} else {
												?>
												<div class="thumbnail-title d-flex w-100 h-100 align-items-center text-center justify-content-center">
													<?=nl2br(esc_textarea(get_post_meta($item_id, '_thumbnail_title', true)))?>
												</div>
												<?php
											}
											?>
										</div>

										<div class="<?=$this->slug?>-control position-absolute bottom-0 end-0 m-1 d-flex">
											<?php if(current_user_can($this->cap_edit())) { ?>
											<button class="btn-shadow <?=$this->slug?>-toggle btn btn-sm btn-danger text-yellow ms-1" type="button" data-<?=$this->slug?>="<?=$item_id?>" data-<?=$this->slug?>-title="<?php echo esc_attr(get_the_title( $item_id )); ?>" data-bs-toggle="tooltip" data-bs-custom-class="violet-tooltip" title="<?php echo ($item_removed!='yes')?'Loại bỏ':'Sử dụng'; ?>"></button>

											<button class="btn-shadow <?=$this->slug?>-hide btn btn-sm btn-danger text-yellow ms-1" type="button" data-<?=$this->slug?>="<?=$item_id?>" data-<?=$this->slug?>-title="<?php echo esc_attr(get_the_title( $item_id )); ?>" data-bs-toggle="tooltip" data-bs-custom-class="violet-tooltip" title="<?php echo ($item_hide=='no')?'Ẩn':'Hiện'; ?>"></button>

											<a href="<?php echo esc_url( get_edit_post_link( $item_id ) ); ?>" class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" target="blank" title="Sửa chi tiết"><span class="dashicons dashicons-edit-page"></span></a>

											<button type="button" class="btn btn-sm btn-danger btn-shadow text-yellow fw-bold ms-1" data-bs-toggle="modal" data-bs-target="#edit-<?=$this->slug?>s" data-<?=$this->slug?>="<?=$item_id?>" data-<?=$this->slug?>s-title="<?php echo esc_attr(get_the_title( $item_id )); ?>"><span class="dashicons dashicons-edit" title="Sửa nhanh"></span></button>
											<?php } ?>
										</div>

										<div class="<?=$this->slug?>-control zalo-link position-absolute top-0 end-0 p-1 d-flex">
										<?php if($item_data['zalo']) { ?>
											<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="<?=esc_url($item_data['zalo'])?>" target="_blank">Zalo</a>
										<?php } ?>
										<?php if($default['zalo']) { ?>
											<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="<?=esc_url($default['zalo'])?>" target="_blank">Zalo</a>
										<?php } ?>
										</div>

										<?php
										// nút "Thư mục" (pcpath), dùng ở cả hai bố cục: hàng riêng phía trên ('rows') hoặc cuối hàng ('inline')
										$pcpath_button = function() use ($default, $control_rows) {
											if($default['pcpath']) { ?>
											<a class="btn btn-sm btn-primary btn-shadow<?=$control_rows?' fw-bold':''?> me-1<?=$control_rows?' mt-2':''?>" href="openfolder://open?path=<?=esc_attr($default['pcpath'])?>" target="_blank">Thư mục</a>
											<?php }
										};
										?>
										<div class="<?=$this->slug?>-control position-absolute start-0 bottom-0 p-1 z-3<?=$control_rows?'':' d-flex'?>">
											<?php if($control_rows) { ?>
											<div class="d-flex">
												<?php $pcpath_button(); ?>
											</div>
											<div class="d-flex">
											<?php } ?>
											<?php if($default['url']) { ?>
											<a class="btn btn-sm btn-primary btn-shadow<?=$control_rows?' fw-bold':''?> me-1<?=$control_rows?' mt-2':''?>" href="<?=esc_url($default['url'])?>" target="_blank">Gốc</a>
											<?php } ?>

											<div class="<?=$this->slug?>-slides fw-bold me-1<?=$control_rows?' mt-2':''?> text-uppercase pswp-gallery">
												<?php
												if($default['slides']) {
													$shown_images = 0; // số ảnh hợp lệ đã in (ảnh đầu tiên là nút bấm)
													foreach ($default['slides'] as $key => $slide) {
														$src_full = wp_get_attachment_image_src( $slide['attachment_id'], 'full', false );
														if(empty($src_full)) {
															continue; // ảnh mất tệp (không lấy được kích thước)
														}
														if($shown_images++==0) {
														?>
														<a class="btn btn-sm btn-primary btn-shadow" href="<?=esc_url($src_full[0])?>" data-pswp-width="<?=$src_full[1]?>" data-pswp-height="<?=$src_full[2]?>">Slice</a>
														<?php
														} else {
														?>
														<a class="d-none" href="<?=esc_url($src_full[0])?>" data-pswp-width="<?=$src_full[1]?>" data-pswp-height="<?=$src_full[2]?>"></a>
														<?php
														}
													}
												}
												?>
											</div>

											<?php if($control_rows) { ?>
											</div>
											<?php } else { $pcpath_button(); } ?>
										</div>
									</div>
									<div class="<?=$this->slug?>-info text-center px-1 pb-3">
										<div class="<?=$this->slug?>-title pt-3 mb-2 fs-5 text-green text-uppercase">
											<?php echo esc_html(get_the_title( $item_id )); ?>
										</div>
										<?php
	
										if($default['phone']) {
											$phone_number_2 = sanitize_phone_number($default['phone']);
											?>
											<div class="<?=$this->slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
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

										if($item_data['phone']) {
											$phone_number_2 = sanitize_phone_number($item_data['phone']);
											?>
											<div class="<?=$this->slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
												<span class="text-red fw-bold"><?php echo esc_html($item_data['phone']); ?></span>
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

										if($item_data['phone2']) {
											$phone_number_2 = sanitize_phone_number($item_data['phone2']);
											?>
											<div class="<?=$this->slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
												<span class="text-red fw-bold"><?php echo esc_html($item_data['phone2']); ?></span>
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

										if($item_data['phone3']) {
											$phone_number_2 = sanitize_phone_number($item_data['phone3']);
											?>
											<div class="<?=$this->slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
												<span class="text-red fw-bold"><?php echo esc_html($item_data['phone3']); ?></span>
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

										if($item_data['phone4']) {
											$phone_number_2 = sanitize_phone_number($item_data['phone4']);
											?>
											<div class="<?=$this->slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
												<span class="text-red fw-bold"><?php echo esc_html($item_data['phone4']); ?></span>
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

										if($item_data['phone5']) {
											$phone_number_2 = sanitize_phone_number($item_data['phone5']);
											?>
											<div class="<?=$this->slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
												<span class="text-red fw-bold"><?php echo esc_html($item_data['phone5']); ?></span>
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
										
										if($default['note']) {
										?>
										<div class="<?=$this->slug?>-note mt-2">
											<div class="text-yellow fw-bold"><?php echo esc_html($default['note']); ?></div>
										</div>
										<?php
										}

										if($item_data['note']) {
										?>
										<div class="<?=$this->slug?>-note mt-2">
											<div class="text-red fw-bold"><?php echo esc_html($item_data['note']); ?></div>
										</div>
										<?php
										}

										if($default_files) {
										?>
										<div class="d-flex flex-wrap justify-content-center <?=$this->slug?>-files mt-2">
											<?php
											if(isset($default_files['file1'])) {
												$file_url = wp_get_attachment_url($default_files['file1']['attachment_id']);
												?>
												<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 1</a>
												<?php
											}
											if(isset($default_files['file2'])) {
												$file_url = wp_get_attachment_url($default_files['file2']['attachment_id']);
												?>
												<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 2</a>
												<?php
											}
											if(isset($default_files['file3'])) {
												$file_url = wp_get_attachment_url($default_files['file3']['attachment_id']);
												?>
												<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 3</a>
												<?php
											}
											if(isset($default_files['file4'])) {
												$file_url = wp_get_attachment_url($default_files['file4']['attachment_id']);
												?>
												<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 4</a>
												<?php
											}
											if(isset($default_files['file5'])) {
												$file_url = wp_get_attachment_url($default_files['file5']['attachment_id']);
												?>
												<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 5</a>
												<?php
											}
											?>
										</div>
										<?php } ?>

										<?php

										if($item_data['file1'] || $item_data['file2'] || $item_data['file3'] || $item_data['file4'] || $item_data['file5']) { ?>
										<div class="d-flex flex-wrap justify-content-center <?=$this->slug?>-files mt-2">
											<?php
											if($item_data['file1']) {
												$file_url = wp_get_attachment_url($item_data['file1']);
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 1</a>
												<?php
											}
											if($item_data['file2']) {
												$file_url = wp_get_attachment_url($item_data['file2']);
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 2</a>
												<?php
											}
											if($item_data['file3']) {
												$file_url = wp_get_attachment_url($item_data['file3']);
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 3</a>
												<?php
											}
											if($item_data['file4']) {
												$file_url = wp_get_attachment_url($item_data['file4']);
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 4</a>
												<?php
											}
											if($item_data['file5']) {
												$file_url = wp_get_attachment_url($item_data['file5']);
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 5</a>
												<?php
											}
											?>
										</div>
										<?php } ?>

										<div class="d-flex flex-wrap justify-content-center <?=$this->slug?>-urls mt-2">
											<?php
											if($item_data['url']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($item_data['url'])?>" target="_blank">Link dữ liệu</a>
												<?php
											}
											?>
										</div>
									</div>

									<button type="button" class="arrange-item btn btn-sm btn-warning dashicons-before dashicons-arrow-up-alt position-absolute start-0 bottom-0 ms-1 mb-1" data-direction="start" data-id="<?=$item_id?>" title="Đẩy lên đầu"></button>
									<button type="button" class="arrange-item btn btn-sm btn-warning dashicons-before dashicons-arrow-down-alt position-absolute end-0 bottom-0 me-1 mb-1" data-direction="end" data-id="<?=$item_id?>" title="Đẩy xuống cuối"></button>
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
