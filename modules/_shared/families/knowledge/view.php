<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}
$shortcode = $this; // module hiện tại (View_Module::render)

/**
 * @var array $atts
 */
$knowledge_cats = get_terms(['taxonomy' => ($this->slug . '_cat'),'parent'=>0]);

if($knowledge_cats) {
?>
<div class="fw-shortcode-<?php echo $this->slug; ?>s">
	<div class="accordion">
		<?php
		foreach ($knowledge_cats as $key => $value) {
			$knowledges = get_posts([
				'post_type' => $this->slug,
				'posts_per_page' => -1,
				'post_status' => 'publish',
				'fields' => 'ids',
				'tax_query' => [
					'cat' => [
						'taxonomy' => ($this->slug . '_cat'),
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
			if($knowledges) {
			?>
			<section class="accordion-item mb-3">
				<h2 class="accordion-header" id="accordion-header-<?=$value->term_id?>">
					<button class="accordion-button text-uppercase" type="button" data-bs-toggle="collapse" data-bs-target="#panels-<?=$key?>" aria-expanded="true" aria-controls="panels-<?=$key?>"><?=esc_html($value->name)?></button>
				</h2>
				<div id="panels-<?=$key?>" class="accordion-collapse collapse show">
					<div class="accordion-body">
						<div class="row items justify-content-center<?php if(!wp_is_mobile()) { ?> <?php echo $this->slug; ?>-sortable<?php } ?>">
						<?php
						foreach($knowledges as $knowledge_id) {
							$default = $shortcode->get_default_data($knowledge_id);

							$knowledge_data = $shortcode->get_data($knowledge_id);

							$knowledge_removed = get_post_meta( $knowledge_id, ('_' . $this->slug . '_removed'), true );
							$knowledge_hide = get_post_meta( $knowledge_id, ('_' . $this->slug . '_hide'), true );

							$item_class = '';

							if($knowledge_hide=='no') {
								$item_class .= ' active';
							}

							if($knowledge_removed=='yes') {
								$item_class .= ' removed';
							}
							
							?>
							<div class="col-lg-3 col-md-6 <?php echo $this->slug; ?>-item <?php echo $this->slug; ?>-item-<?=$knowledge_id?> mb-4<?=$item_class?>" data-id="<?=$knowledge_id?>">
								<div class="<?php echo $this->slug; ?> <?php echo $this->slug; ?>-<?=$knowledge_id?> h-100 bg-black border border-dark position-relative pb-5">
									<div class="row g-0 progressing-bar <?php echo $this->slug; ?>-progress text-center text-yellow">
										<div class="col <?php echo $this->slug; ?>-proc1">
										<?php
										if($knowledge_data['proc1']!='') {
											?>
											<div class="bg-danger" title="<?=esc_attr($knowledge_data['proc1_label'])?>">
												<?php echo esc_html(date('d/m', strtotime($knowledge_data['proc1']))); ?>
											</div>
											<?php
										}
										?>
										</div>
										<div class="col <?php echo $this->slug; ?>-proc2">
											<?php
											if($knowledge_data['proc2']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($knowledge_data['proc2_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($knowledge_data['proc2']))); ?>
												</div>
												<?php
											}
											?>
										</div>
										<div class="col <?php echo $this->slug; ?>-proc3">
											<?php
											if($knowledge_data['proc3']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($knowledge_data['proc3_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($knowledge_data['proc3']))); ?>
												</div>
												<?php
											}
											?>
										</div>
										<div class="col <?php echo $this->slug; ?>-proc4">
											<?php
											if($knowledge_data['proc4']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($knowledge_data['proc4_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($knowledge_data['proc4']))); ?>
												</div>
												<?php
											}
											?>
										</div>	
									</div>
									<div class="<?php echo $this->slug; ?>-thumbnail position-relative">
										<div class="<?php echo $this->slug; ?>-control position-absolute top-0 start-0 p-1 z-3 d-flex">
											<div class="<?php echo $this->slug; ?>-default-content">
											<?php
											if($default['content']!='') {
												$knowledge_content = '<div class="copy-text">'.wp_format_content($default['content']).'</div><div class="text-end mb-3">';

												if(isset($default['content_voice']['attachment_id'])) {
													$knowledge_content .= '<div class="require-content-voice d-flex">'.wp_audio_shortcode(['src'=>$default['content_voice']['url'], 'preload'  => 'none', 'class'=>'wp-audio-shortcode', 'style'=>'width: 300px;']);

													$knowledge_content .= '<a href="'.admin_url("admin-ajax.php").'?action=force_download_attachment&id='.$default['content_voice']['attachment_id'].'" download class="audio-download d-flex align-items-center px-2 text-white"><span class="dashicons dashicons-download" target="_blank"></span></a></div>';
												}

												$knowledge_content .= '<a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
												?>
												<button type="button" class="btn-shadow btn btn-sm btn-primary fw-bold me-1" data-bs-toggle="popover"<?php echo (isset($default['content_voice']['attachment_id']))?' data-bs-custom-class="popover-has-voice"':''?> data-bs-title="Nội dung yêu cầu" data-bs-content="<?=esc_attr($knowledge_content)?>" data-bs-html="true" data-bs-sanitize="false">Đề bài</button>
												<?php
											}
											?>
											</div>
											<div class="<?php echo $this->slug; ?>-content">
											<?php
											if($knowledge_data['content']!='') {
												$content = '<div class="copy-text">'.wp_format_content($knowledge_data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
												?>
												<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
												<?php
											}
											?>
											</div>
										</div>

										<div class="thumbnail-image position-absolute w-100 h-100 start-0 top-0 border-bottom border-top border-dark">
											<?php
											if(has_post_thumbnail( $knowledge_id )) {
												echo get_the_post_thumbnail( $knowledge_id, 'full' );
											} else {
												?>
												<div class="thumbnail-title d-flex w-100 h-100 align-items-center text-center justify-content-center">
													<?=nl2br(esc_textarea(get_post_meta($knowledge_id, '_thumbnail_title', true)))?>
												</div>
												<?php
											}
											?>
										</div>

										<div class="<?php echo $this->slug; ?>-control position-absolute bottom-0 end-0 m-1 d-flex">
											<?php if(current_user_can(('edit_' . $this->slug . 's'))) { ?>

											<button class="btn-shadow <?php echo $this->slug; ?>-toggle btn btn-sm btn-danger text-yellow ms-1" type="button" data-<?php echo $this->slug; ?>="<?=$knowledge_id?>" data-<?php echo $this->slug; ?>-title="<?php echo esc_attr(get_the_title( $knowledge_id )); ?>" data-bs-toggle="tooltip" data-bs-custom-class="violet-tooltip" title="<?php echo ($knowledge_removed!='yes')?'Loại bỏ':'Sử dụng'; ?>"></button>

											<button class="btn-shadow <?php echo $this->slug; ?>-hide btn btn-sm btn-danger text-yellow ms-1" type="button" data-<?php echo $this->slug; ?>="<?=$knowledge_id?>" data-<?php echo $this->slug; ?>-title="<?php echo esc_attr(get_the_title( $knowledge_id )); ?>" data-bs-toggle="tooltip" data-bs-custom-class="violet-tooltip" title="<?php echo ($knowledge_hide=='no')?'Ẩn':'Hiện'; ?>"></button>

											<a href="<?php echo esc_url( get_edit_post_link( $knowledge_id ) ); ?>" class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" target="blank" title="Sửa chi tiết"><span class="dashicons dashicons-edit-page"></span></a>

											<button type="button" class="btn btn-sm btn-danger btn-shadow text-yellow fw-bold ms-1" data-bs-toggle="modal" data-bs-target="#edit-<?php echo $this->slug; ?>s" data-<?php echo $this->slug; ?>="<?=$knowledge_id?>" data-<?php echo $this->slug; ?>s-title="<?php echo esc_attr(get_the_title( $knowledge_id )); ?>"><span class="dashicons dashicons-edit" title="Sửa nhanh"></span></button>
											<?php } ?>
										</div>

										<div class="<?php echo $this->slug; ?>-control zalo-link position-absolute top-0 end-0 p-1 d-flex">
										<?php if($knowledge_data['zalo']) { ?>
											<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="<?=esc_url($knowledge_data['zalo'])?>" target="_blank">Zalo</a>
										<?php } ?>
										<?php if($default['zalo']) { ?>
											<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="<?=esc_url($default['zalo'])?>" target="_blank">Zalo</a>
										<?php } ?>
										</div>

										<div class="<?php echo $this->slug; ?>-control position-absolute start-0 bottom-0 p-1 z-3 d-flex">
											<?php if($default['url']) { ?>
											<a class="btn btn-sm btn-primary btn-shadow fw-bold me-1" href="<?=esc_url($default['url'])?>" target="_blank">Gốc</a>
											<?php } ?>
											<?php if($default['pcpath']) { ?>
											<a class="btn btn-sm btn-primary btn-shadow fw-bold me-1" href="openfolder://open?path=<?=esc_attr($default['pcpath'])?>" target="_blank">Thư mục</a>
											<?php } ?>
										</div>
									</div>
									<div class="<?php echo $this->slug; ?>-info text-center px-1 pb-3">
										<div class="<?php echo $this->slug; ?>-title pt-3 mb-2 fs-5 text-green text-uppercase">
											<?php echo esc_html(get_the_title( $knowledge_id )); ?>
										</div>
										
										<?php
										if($default['note']) {
										?>
										<div class="<?php echo $this->slug; ?>-note mt-2 d-flex justify-content-center">
										<?php
											$phone_number = sanitize_phone_number($default['note']);
											if($phone_number!='') { ?>
											<div class="btn-group btn-group-sm m-1">
												<span class="btn btn-primary user-select active"><?php echo esc_html($default['note']); ?></span>
												<a class="btn btn-warning d-flex align-items-center" href="<?=esc_url(zalo_chat_url($phone_number))?>" target="_blank">Zalo</a>
											</div>
											<?php } ?>
										</div>
										<?php } ?>
										
										<?php
										if($knowledge_data['phone']) {
										?>
										<div class="<?php echo $this->slug; ?>-phone mt-2 d-flex justify-content-center">
										<?php
											$phone_number = sanitize_phone_number($knowledge_data['phone']);
											if($phone_number!='') { ?>
											<div class="btn-group btn-group-sm m-1">
												<span class="btn btn-danger user-select active"><?php echo esc_html($knowledge_data['phone']); ?></span>
												<a class="btn btn-warning d-flex align-items-center" href="<?=esc_url(zalo_chat_url($phone_number))?>" target="_blank">Zalo</a>
											</div>
											<?php } ?>
										</div>
										<?php } ?>

										<div class="d-flex flex-wrap justify-content-center <?php echo $this->slug; ?>-urls mt-2">
											<?php
											if($knowledge_data['url']) {
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($knowledge_data['url'])?>" target="_blank">Link dữ liệu</a>
												<?php
											}
											?>
										</div>
									</div>
									
									<button type="button" class="arrange-item btn btn-sm btn-warning dashicons-before dashicons-arrow-up-alt position-absolute start-0 bottom-0 ms-1 mb-1" data-direction="start" data-id="<?=$knowledge_id?>" title="Đẩy lên đầu"></button>
									<button type="button" class="arrange-item btn btn-sm btn-warning dashicons-before dashicons-arrow-down-alt position-absolute end-0 bottom-0 me-1 mb-1" data-direction="end" data-id="<?=$knowledge_id?>" title="Đẩy xuống cuối"></button>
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
