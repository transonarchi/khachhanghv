<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$shortcode = $this; // module hiện tại (View_Module::render)
/**
 * @var array $atts
 */
$mconstruction_cats = get_terms(['taxonomy' => ($this->slug . '_cat'),'parent'=>0]);

if($mconstruction_cats) {
?>
<div class="fw-shortcode-<?php echo $this->slug; ?>s">
	<div class="accordion">
		<?php
		foreach ($mconstruction_cats as $key => $value) {
		?>
		<section class="accordion-item mb-3">
			<h2 class="accordion-header" id="accordion-header-<?=$value->term_id?>">
				<button class="accordion-button text-uppercase" type="button" data-bs-toggle="collapse" data-bs-target="#panels-<?=$key?>" aria-expanded="true" aria-controls="panels-<?=$key?>"><?=esc_html($value->name)?></button>
			</h2>
			<div id="panels-<?=$key?>" class="accordion-collapse collapse show">
				<div class="accordion-body">
					<div class="row items justify-content-center<?php if(!wp_is_mobile()) { ?> <?php echo $this->slug; ?>-sortable<?php } ?>">
					<?php
					$mconstructions = get_posts([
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
					if($mconstructions) {
						foreach($mconstructions as $mconstruction_id) {

							$mconstruction_data = $shortcode->get_data($mconstruction_id);
							?>
							<div class="col-lg-3 col-md-6 <?php echo $this->slug; ?>-item <?php echo $this->slug; ?>-item-<?=$mconstruction_id?> mb-4" data-id="<?=$mconstruction_id?>">
								<div class="<?php echo $this->slug; ?> <?php echo $this->slug; ?>-<?=$mconstruction_id?> h-100 bg-black border border-dark position-relative pb-5">
									<div class="links text-uppercase">
										<div class="row g-0">
											<div class="col <?php echo $this->slug; ?>-web position-relative" data-bs-toggle="tooltip" data-bs-title="Link web">
											<?php
											if($mconstruction_data['web']!='') {
												?>
												<a href="<?=esc_url($mconstruction_data['web'])?>" class="w-100 d-flex justify-content-center align-items-center text-yellow" target="_blank">Web</a>
												<?php
											}
											?>
											</div>
											<div class="col <?php echo $this->slug; ?>-fb position-relative" data-bs-toggle="tooltip" data-bs-title="Link facebook">
											<?php
											if($mconstruction_data['fb']!='') {
												?>
												<a href="<?=esc_url($mconstruction_data['fb'])?>" class="w-100 d-flex justify-content-center align-items-center text-yellow" target="_blank">Face</a>
												<?php
											}
											?>
											</div>
											<div class="col <?php echo $this->slug; ?>-last_date position-relative" data-bs-toggle="tooltip" data-bs-title="Ngày save cũ nhất">
											<?php
											if($mconstruction_data['last_date']!='') {
												$last_date = date('d/m/y', strtotime($mconstruction_data['last_date']));
												?>
												<span class="w-100 d-flex justify-content-center align-items-center text-yellow"><?=esc_html($last_date)?></span>
												<?php
											}
											?>
											</div>
											<div class="col <?php echo $this->slug; ?>-end_date position-relative" data-bs-toggle="tooltip" data-bs-title="Ngày save mới nhất">
											<?php
											if($mconstruction_data['end_date']!='') {
												$end_date = date('d/m/y', strtotime($mconstruction_data['end_date']));
												?>
												<span class="w-100 d-flex justify-content-center align-items-center bg-yellow text-red fw-bold"><?=esc_html($end_date)?></span>
												<?php
											}
											?>
											</div>
										</div>
									</div>
									<div class="<?php echo $this->slug; ?>-thumbnail position-relative">
										<div class="thumbnail-image position-absolute w-100 h-100 start-0 top-0 border-bottom border-top border-dark">
											<?php
											if(has_post_thumbnail( $mconstruction_id )) {
												echo get_the_post_thumbnail( $mconstruction_id, 'full' );
											} else {
												?>
												<div class="thumbnail-title d-flex w-100 h-100 align-items-center text-center justify-content-center">
													<?=nl2br(esc_textarea(get_post_meta($mconstruction_id, '_thumbnail_title', true)))?>
												</div>
												<?php
											}
											?>
										</div>
										<div class="position-absolute <?php echo $this->slug; ?>-links start-0 top-0 d-flex m-1">
											<?php
											if($mconstruction_data['yt']!='') {
												?>
												<a href="<?=esc_url($mconstruction_data['yt'])?>" class="btn btn-sm btn-primary fw-bold me-1" target="_blank">Youtube</a>
												<?php
											}

											if($mconstruction_data['tt']!='') {
												?>
												<a href="<?=esc_url($mconstruction_data['tt'])?>" class="btn btn-sm btn-primary fw-bold me-1" target="_blank">Tiktok</a>
												<?php
											}
											?>
										</div>
										<div class="position-absolute bottom-0 start-0 m-1 d-flex">
											<?php if($mconstruction_data['pcpath']) { ?>
											<a class="btn btn-sm btn-primary btn-shadow fw-bold me-1" href="openfolder://open?path=<?=esc_attr($mconstruction_data['pcpath'])?>" target="_blank">Thư mục</a>
											<?php } ?>
										</div>
										<div class="position-absolute bottom-0 end-0 m-1 d-flex">
											<?php if(current_user_can(('edit_' . $this->slug . 's'))) { ?>
											<a href="<?php echo esc_url( get_edit_post_link( $mconstruction_id ) ); ?>" class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" target="blank" title="Sửa chi tiết"><span class="dashicons dashicons-edit-page"></span></a>

											<button type="button" class="btn btn-sm btn-danger btn-shadow text-yellow fw-bold ms-1" data-bs-toggle="modal" data-bs-target="#edit-<?php echo $this->slug; ?>s" data-<?php echo $this->slug; ?>="<?=$mconstruction_id?>" data-<?php echo $this->slug; ?>s-title="<?php echo esc_attr(get_the_title( $mconstruction_id )); ?>"><span class="dashicons dashicons-edit" title="Sửa nhanh"></span></button>
											<?php } ?>
										</div>
									</div>
									<div class="<?php echo $this->slug; ?>-info text-center px-1">
										<div class="<?php echo $this->slug; ?>-title pt-3 mb-3 fs-5 text-green text-uppercase">
											<?php echo esc_html(get_the_title( $mconstruction_id )); ?>
										</div>
									</div>

									<button type="button" class="arrange-item btn btn-sm btn-warning dashicons-before dashicons-arrow-up-alt position-absolute start-0 bottom-0 ms-1 mb-1" data-direction="start" data-id="<?=$mconstruction_id?>" title="Đẩy lên đầu"></button>
									<button type="button" class="arrange-item btn btn-sm btn-warning dashicons-before dashicons-arrow-down-alt position-absolute end-0 bottom-0 me-1 mb-1" data-direction="end" data-id="<?=$mconstruction_id?>" title="Đẩy xuống cuối"></button>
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
