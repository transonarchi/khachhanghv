<?php
namespace HomeViet;

class Footer {
	private static $instance = null;

	private function __construct() {
		add_action( 'template_redirect', [$this, 'display_footer_html'] );
		add_action( 'wp_footer', [$this, 'custom_scripts'], 100 );

	}

	public function site_footer() {
	
		?>
		<footer id="site-footer">
			
		</footer>
		<?php
	}

	public function custom_scripts() {
		$custom_script = fw_get_db_settings_option('footer_code', '');
		if(''!=$custom_script) {
			echo $custom_script;
		}
		?>
		
		<?php
	}

	public function modals() {
		?>
		<div class="modal" id="modal-popup-content" tabindex="-1">
			<div class="modal-dialog m-0">
				<div class="modal-content rounded-0 border-0">
					<button type="button" class="p-0 position-absolute close-button text-red z-3" data-bs-dismiss="modal" aria-label="Đóng lại" style="left:30px;"><span class="dashicons dashicons-no-alt"></span></button>
					<div class="modal-body p-0"></div>
				</div>
			</div>
		</div>

		<!-- Modal -->
		<div class="modal fade" id="users_can_edit_modal" data-bs-backdrop="static" tabindex="-1" aria-labelledby="users_can_edit_modal_label" aria-hidden="true">
			<div class="modal-dialog">
				<form class="modal-content" method="post">
					<div class="modal-header">
						<h1 class="modal-title fs-5" id="users_can_edit_modal_label">Thêm người dùng</h1>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body">
						<div class="mb-3"><select name="select_users[]" multiple class="select_users"></select></div>
						<div class="mb-3"><select name="select_cap" class="select_cap"></select></div>
					</div>
					<div class="modal-footer">
						<div class="response me-2"></div>
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng lại</button>
						<button type="submit" class="btn btn-primary">Lưu cài đặt</button>
					</div>
				</form>
			</div>
		</div>

		<?php // Modal ghi chú quyền chứa wp_editor() (nạp cả TinyMCE): chỉ in cho quản trị ở trang module, nơi có nút sửa (Template_Tags::permission_note) ?>
		<?php if ( has_role( 'administrator' ) && Assets::needs_editor_media() ) : ?>
		<!-- Modal -->
		<div class="modal fade" id="permission_note_edit_modal" data-bs-backdrop="static" tabindex="-1" aria-labelledby="permission_note_edit_modal_label" aria-hidden="true">
			<div class="modal-dialog modal-xl">
				<form class="modal-content" method="post" action="<?=esc_url(admin_url('admin-ajax.php'))?>">
					<div class="modal-header">
						<h1 class="modal-title fs-5" id="permission_note_edit_modal_label">Sửa ghi chú quyền</h1>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body">
						<input type="hidden" name="action" value="update_permission_note">
						<input type="hidden" name="object_type" value="">
						<input type="hidden" name="object_id" value="">
						<?php
						wp_editor(
							'',
							'_permission_note',
							array(
								'media_buttons' => false,
								'textarea_name' => '_permission_note',
								'textarea_rows' => 10,
								'editor_height' => 400,
								'teeny'         => false,
								'quicktags'     => true
							)
						);
						?>
						<!-- <textarea name="_permission_note" class=""></textarea> -->
					</div>
					<div class="modal-footer">
						<div class="response me-2">Phản hồi</div>
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng lại</button>
						<button type="submit" class="btn btn-primary">Lưu thay đổi</button>
					</div>
				</form>
			</div>
		</div>
		<?php endif; ?>
		<?php
	}

	public function goto_top_button() {
		?>
		<button type="button" id="gototop" class="btn btn-sm btn-primary dashicons-before dashicons-arrow-up-alt position-fixed bottom-0 end-0 me-3 mb-3"></button>
		<?php
	}

	public function display_footer_html() {
		global $popup;
		if( !$popup ) {
			add_action('wp_footer', [$this, 'site_footer'], 10);
			add_action('wp_footer', [$this, 'modals'], 99);
			add_action('wp_footer', [$this, 'goto_top_button'], 99);
	
		}
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Footer::instance();