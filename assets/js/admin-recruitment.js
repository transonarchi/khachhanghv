window.addEventListener('DOMContentLoaded', function(){
	jQuery(function($){
		let phone_number_el = $('#fw-option-recruitment_note');
			phone_number_el.parent().append('<span id="recruitment_note_error" class="required"></span>'),
			ajax_check = null;;

		function check_recruitment_exists() {
			let phone_number = phone_number_el.val(),
				id = $('#post_ID').val(),
				msgrecruitment_note_el = phone_number_el.next('#recruitment_note_error'),
				not_exists = false;

			phone_number = sanitize_phone_number(phone_number);
			
			//msgrecruitment_note_el.html('Đang kiểm tra trùng lặp...');

			if(ajax_check!=null) ajax_check.abort();
	
			ajax_check = $.ajax({
				url: ajaxurl,
				type: 'post',
				dataType: 'json',
				async: false,
				data: {action:'check_recruitment_exists', phone_number:phone_number, id:id, nonce:(window.hvRecruitment ? hvRecruitment.nonce : '')},
				beforeSend: function(xhr) {
					phone_number_el.prop('disabled', true);
				},
				success: function(response) {
					if(response) {
						msgrecruitment_note_el.focus();
						msgrecruitment_note_el.html('Số điện thoại đã tồn tại!');
					} else {
						msgrecruitment_note_el.html('');
						not_exists = true;
					}
				},
				error: function() {
					// Nonce hết hạn (403) hoặc lỗi mạng: không chặn lưu, máy chủ vẫn chuyển nháp nếu trùng.
					msgrecruitment_note_el.html('Không kiểm tra được trùng số điện thoại (có thể phiên đã hết hạn, hãy tải lại trang).');
					not_exists = true;
				},
				complete: function() {
					phone_number_el.prop('disabled', false);
				}
			});
			return not_exists;
		}

		$('#publish').on('click', function(e){
			let not_exists = check_recruitment_exists();
			if(!not_exists) {
				$('html,body').scrollTop($('#fw-option-recruitment_note').closest('.postbox-container').offset().top);
			}
			return not_exists;
		});
		phone_number_el.on('change', function(e){
			check_recruitment_exists();
		});
	});
});