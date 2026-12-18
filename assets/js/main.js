window.addEventListener('focusin', function(e) {
    try {
        if (e.target && e.target.closest && e.target.closest('.mce-window, .moxman-window, .tam-assetmanager-dialog')) {
            // chặn propagation để Bootstrap modal không chặn focus
            e.stopImmediatePropagation && e.stopImmediatePropagation();
            e.stopPropagation && e.stopPropagation();
            return;
        }
    } catch (ex) {
        // ignore
    }
}, true); // <-- capture = true

window.addEventListener('DOMContentLoaded', function(){
	const popoverTriggerList = document.querySelectorAll('[data-bs-toggle="popover"]');
	const popoverList = [...popoverTriggerList].map(popoverTriggerEl => {
		
		// 1. Khởi tạo Popover như cũ
	    const popover = new bootstrap.Popover(popoverTriggerEl, {
	        html: true, 
	        sanitize: false
	    });
	    // 2. Lắng nghe sự kiện "đã hiển thị" của Popover này
	    popoverTriggerEl.addEventListener('shown.bs.popover', () => {
	        // Tìm thẻ audio của WordPress bên trong Popover vừa hiện
	        // Bootstrap tạo một phần tử popover mới trong DOM, thường có class .popover
	        jQuery('.popover-body .wp-audio-shortcode').each(function() {
	            const $this = jQuery(this);
	            
	            // Kiểm tra nếu nó chưa được khởi tạo MediaElement (tránh init trùng lặp)
	            if (!$this.closest('.mejs-container').length) {
	                $this.mediaelementplayer({
	                    audioWidth: '300px', // Đảm bảo full chiều rộng của popover
	                    alwaysShowControls: true,
	                    features: ['playpause', 'progress', 'current', 'duration', 'volume']
	                });
	            }
	        });
	    });

	    // 3. (Mẹo thêm) Tự động dừng nhạc khi đóng Popover
	    popoverTriggerEl.addEventListener('hide.bs.popover', () => {
	        jQuery('.popover-body audio').each(function() {
	            if (this.player && !this.player.paused) {
	                this.player.pause();
	            }
	        });
	    });

	    return popover;
	});

	const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
	const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));

});

jQuery(function($){
	const $adminbar = $('#wpadminbar');
	const $site_header = $('#site-header');

	if($('#gototop-sentinel').length>0) {
		const gototopObserver = new IntersectionObserver((entries) => {
			entries.forEach(entry => {
				if(entry.isIntersecting) {
					$('#gototop').removeClass('active');
				} else {
					$('#gototop').addClass('active');
				}
			});
		}, {
			root: null,
			rootMargin: '0px 0px 0px 0px', 
			threshold: [0, 1]
		});
		gototopObserver.observe($('#gototop-sentinel').get(0));
	}

	$('#gototop').on('click', function(){
		$("html, body").animate({
			scrollTop: 0
		}, 300, 'linear');
	});

	$('#users_can_edit_modal form').on('submit', function(e){
		e.preventDefault();
		
		let $frm = $(this),
			select_users = $frm.find('select.select_users').val(),
			select_cap = $frm.find('select.select_cap').val(),
			submit_btn = $frm.find('button[type="submit"]'),
			$temp = $('#users-can-selection .user-can-item'),
			$selected = $('#users-can-selected'),
			$edit_button = $('#users_can_edit_modal_button'),
			users = $edit_button.data('users');

		submit_btn.prop('disabled', true);

		fetch(API.root+"/v1/users_can/add", {
			method: "POST",
			headers: {
				"Content-Type": "application/json",
				"X-WP-Nonce": API.nonce
			},
			body: JSON.stringify({
				select_users: select_users,
				select_cap: select_cap
			})
		})
		.then(response => {
			if (!response.ok) {
				//alert("Network response was not ok " + response.statusText);
			}
			return response.json(); // chuyển kết quả thành JSON
		})
		.then(response => {
			if(response.items.length>0) {
				$.each(response.items, function(i, item){
					users.push(item.id);
					let $item_html = $temp.clone();
					
					$item_html.removeClass('d-none');
					$item_html.find('.uname').html(item.display_name);

					let $a_remove = $item_html.find('.remove-user-cap');
					$a_remove.attr('data-id', item.id);
					$a_remove.attr('data-cap', item.cap);

					$selected.append($item_html);
				});
				
				$edit_button.attr('data-users', '['+users+']');
			} else {
				$selected.html('');
				$edit_button.attr('data-users', '[]');
				$edit_button.data('users', []);
			}

			$('#users_can_edit_modal .btn-close').trigger('click');
		}).finally(()=>{
			submit_btn.prop('disabled', false);	
		});

		return false;
	});

	$(document).on('click', 'a.remove-user-cap', function(e){
		e.preventDefault();
		let $a = $(this),
			$item = $a.closest('.user-can-item'),
			id = $a.data('id'),
			cap = $a.data('cap'),
			$edit_button = $('#users_can_edit_modal_button'),
			users = $edit_button.data('users');

		$a.addClass('disabled');
		$item.css('opacity', 0.6);
		
		fetch(API.root+"/v1/users_can/remove", {
			method: "POST",
			headers: {
				"Content-Type": "application/json",
				"X-WP-Nonce": API.nonce
			},
			body: JSON.stringify({
				cap: cap,
				id: id
			})
		})
		.then(response => {
			if (!response.ok) {
				//alert("Network response was not ok " + response.statusText);
			}
			return response.json(); // chuyển kết quả thành JSON
		})
		.then(response => {
			if(response) {
				users.splice(users.indexOf(id), 1);
				$edit_button.attr('data-users', '['+users+']');
				$edit_button.data('users', users);
				$item.remove();
			} else {
				$a.removeClass('disabled');
				$item.css('opacity', 1);
			}
		});

		return false;
	});

	$('#users_can_edit_modal').on('shown.bs.modal', function (event) {
		let $modal = $(this),
			$button = $(event.relatedTarget)
			,$users = $('#users-can-selected')
			,caps = $button.data('caps')
			,users = $button.data('users')
			,$select_users = $modal.find('select.select_users')
			,$select_cap = $modal.find('select.select_cap')
			;

		if (!$select_cap.hasClass('select2-hidden-accessible')) {
			$select_cap.select2({
				dropdownParent: $('#users_can_edit_modal'),
				width: '100%',
				data: caps
			});
		}

		let _users = [];

		if(theme.users.length>0) {
			$.each(theme.users, function(i,item){
				if(!users.includes(item.id)) {
					_users.push(item);
				}
			});
		}

		// tránh init trùng
		if (!$select_users.hasClass('select2-hidden-accessible')) {
			$select_users.select2({
				multiple: true,
				dropdownParent: $('#users_can_edit_modal'),
				width: '100%',
				data: _users,
				placeholder: 'Chọn người dùng',
				allowClear: true
			});
		}

	}).on('hidden.bs.modal', function (e) {
		let $modal = $(this)
			,$select_users = $modal.find('select.select_users')
			,$select_cap = $modal.find('select.select_cap')
			;

		if ($select_users.hasClass('select2-hidden-accessible')) {
			$select_users.select2('destroy');
		}
		if ($select_cap.hasClass('select2-hidden-accessible')) {
			$select_cap.select2('destroy');
		}
		// reset option để lần sau load lại sạch
		$select_users.empty();
		$select_cap.empty();


	});

	let drive_folders = [];
	$('a.drive_url').each(function(){
		let $a = $(this);
		if($a.data('folder')!='') {
			drive_folders.push($a.data('folder'));
		}
	});
	checkEmptyFolder(drive_folders);

	let media_slugs = [];
	let media_hosts = [];
	$('a.media_url').each(function(){
		let $a = $(this);
		if($a.data('slug')!='') {
			media_slugs.push($a.data('slug'));
			media_hosts.push($a.data('host'));
		}
	});
	checkEmptyMedia(media_slugs, media_hosts);

	// edit permission note
	$('#permission_note_edit_modal').on('show.bs.modal', function (event) {
		let $modal = $(this),
			$button = $(event.relatedTarget)
			,object_type = $button.data('object-type')
			,object_id = $button.data('object-id')
			,note = $('#permission_note .permission_note_value').html()
			,editorId = '_permission_note'
			;

		$modal.find('.response').html('');

		$modal.find('[name="object_type"]').val(object_type);
		$modal.find('[name="object_id"]').val(object_id);
		//$modal.find('[name="_permission_note"]').val(note);

		wp.editor.remove(editorId);

		wp.editor.initialize(editorId, {
			tinymce: {
				wpautop: true,
				height: 400,
				plugins: 'lists link textcolor colorpicker',
				toolbar1: 'formatselect fontselect fontsizeselect bold italic forecolor removeformat | alignleft aligncenter alignright alignjustify | bullist numlist | link',
				content_style: 'body { font-family: Arial, Helvetica, sans-serif; font-size: 16px; }',
				fontsize_formats: '8px 10px 12px 14px 16px 18px 20px 22px 24px 26px 28px 30px 32px 34px 36px 38px 40px 48px'
			},
			quicktags: true,
			media_buttons: false,
		});

		if (tinymce.get(editorId)) {
			tinymce.get(editorId).setContent(note);  // Visual mode
		}

		$('#' + editorId).val(note); // Text mode (Quicktags)
		
	}).on('hidden.bs.modal', function (e) {
		let $modal = $(this);

		$modal.find('[name="object_type"]').val('');
		$modal.find('[name="object_id"]').val('');
		$modal.find('[name="_permission_note"]').val('');

		wp.editor.remove('_permission_note');
	});

	$('#permission_note_edit_modal form').on('submit', function(e){
		let $form = $(this),
			$modal = $form.closest('.modal'),
			$permission_note = $('#permission_note'),
			$response = $modal.find('.response'),
			$submit_button = $form.find('button[type="submit"]');

		$submit_button.prop('disabled', true);

		tinyMCE.triggerSave(); // ⬅️ BẮT BUỘC TRƯỚC serialize()

		$.ajax({
			url: $form.attr('action')+'?nonce='+theme.nonce,
			type: 'post',
			data: $form.serialize(),
			dataType: 'json',
			beforeSend: function() {
				$response.html('<div class="text-primary">Đang xử lý...</div>');
			},
			success: function(response) {
				if(response.status==1) {
					$permission_note.find('.permission_note_value').html(response.data);
					if(response.data!='') {
						$permission_note.removeClass('empty-note');
					} else {
						$permission_note.addClass('empty-note');
					}
					$modal.find('.btn-close').trigger('click');
				} else {
					$response.html('<div class="text-danger">Lỗi chưa xác định.</div>');
				}

				$response.html(response.msg);
			},
			error: function(xhr) {
				$response.html('<div class="text-danger">Có lỗi xảy ra. Tải lại trang rồi thử lại.</div>');
			},
			complete: function(xhr) {
				$submit_button.prop('disabled', false);
			}
		});

		return false;
	});

	function removeAccents(str) {
        return str.normalize('NFD')
                  .replace(/[\u0300-\u036f]/g, '')
                  .replace(/đ/g, 'd').replace(/Đ/g, 'D')
                  .toLowerCase();
    }

    let $ancho = $('#ancho');
    let $ancho_fixed = $('#ancho-fixed');
    let $ancho_list = $('#ancho-list');
    let $ancho_list_fixed = $('#ancho-list-fixed');
	let $ancho_search = $('#ancho-search');
    
	if($ancho.length>0) {
		$('.accordion-header').each(function(index, el){
			let $el = $(el);
			$ancho_list.append('<li><a class="dropdown-item" href="javascript:void(0)" data-to="'+($el.attr('id'))+'"><span class="d-flex border-bottom pb-2"><span class="d-block me-1">'+(index+1)+'.</span><span class="d-block">'+($el.text())+'</span></span></li>');
		});
	}

	/*
	 * Lọc các <li> của 1 danh sách mục lục theo từ khóa, không phân biệt dấu/hoa thường.
	 * Gõ nhiều từ cách nhau bởi khoảng trắng: mục phải chứa ĐỦ các từ (không cần đúng thứ tự),
	 * vd "tang 2 bep" khớp "Bếp tầng 2". Trả về số mục còn hiện.
	 */
	function filterAnchoList($list, keyword) {
		let words = removeAccents(keyword).trim().split(/\s+/).filter(Boolean),
			visible = 0;
		$list.children('li').each(function() {
			let $li = $(this),
				text = $li.data('search');
			if(text === undefined) {
				// Cache chuỗi không dấu cho lần gõ sau, tránh normalize lại từng phím.
				text = removeAccents($li.text());
				$li.data('search', text);
			}
			let match = words.every(function(w){ return text.indexOf(w) > -1; });
			$li.toggle(match);
			if(match) visible++;
		});
		return visible;
	}

	$ancho_search.on('keyup change', function(e){
		filterAnchoList($ancho_list, $(this).val());
	});

	if($ancho_fixed.length>0) {
		$('.accordion-header').each(function(index, el){
			let $el = $(el);
			$ancho_list_fixed.append('<li><a class="d-flex px-3 py-2" href="javascript:void(0)" data-to="'+($el.attr('id'))+'"><span class="d-block me-1 text-white">'+(index+1)+'.</span><span class="d-block text-white">'+($el.text())+'</span></a></li>');
		});

		let $ancho_search_fixed = $('#ancho-search-fixed'),
			$ancho_fixed_empty = $('#ancho-fixed-empty');

		if($ancho_list_fixed.children('li').length === 0) {
			// Trang không có mục nào thì ô lọc vô nghĩa.
			$('#ancho-search-fixed-wrap').addClass('d-none');
		}

		// 'input' bắt cả gõ phím, dán, và nút xóa (x) của input type="search".
		$ancho_search_fixed.on('input change', function(){
			let visible = filterAnchoList($ancho_list_fixed, $(this).val());
			$ancho_fixed_empty.toggleClass('d-none', visible > 0);
		}).on('keydown', function(e){
			if(e.key === 'Escape') {
				$(this).val('').trigger('input');
			} else if(e.key === 'Enter') {
				// Enter = nhảy tới mục đầu tiên đang hiện.
				e.preventDefault();
				$ancho_list_fixed.children('li:visible').first().find('a').trigger('click');
			}
		});
	}

	$(document).on('click', '#ancho-list-fixed a, #ancho-list a', function(e){
		let $this = $(this);
		let $to = $('#'+$this.data('to'));
		const scrollTop = window.scrollY || document.documentElement.scrollTop;
		const screenWidth = window.innerWidth;
		let sticky_height = (screenWidth>600) ? $('#wpadminbar').outerHeight()+$('#site-header').outerHeight()+$('#client-heading').outerHeight() : $('#site-header').outerHeight()+$('#client-heading').outerHeight();

		$ancho_search.val('').change();

		$("html, body").animate({
			scrollTop: $to.offset().top - sticky_height
		}, 500, 'linear');

		return false;
	});

	let lastScrollTop = 0;
	if($site_header.length>0) {
		const resizeObserver = new ResizeObserver((entries) => {
			for (const entry of entries) {
				$('#main-nav-2 ul.menu ul.sub-menu').each(function(){
					let $this = $(this);
					let top = $this.offset().top - $(window).scrollTop();
					$this.attr('style','--offset-top:'+top+'px');
				});
				
				let win_width = $(window).width();
				$('#main-nav-2 ul.menu ul.sub-menu').each(function(index){
					let $sub_menu = $(this),
						$wrap_sub = $sub_menu.parent();
					let delta = $wrap_sub.offset().left + $sub_menu.width() - win_width;
					if( delta>0 ) {
						$sub_menu.css('right', '1px');
						$sub_menu.css('left', 'auto');
					} else {
						$sub_menu.css('left', '0');
						$sub_menu.css('right', 'auto');
					}
				});
			}
		});
		resizeObserver.observe($site_header.get(0));
	}

	$('a[href$="#"]').on('click', function(e){
		e.preventDefault();
		return false;
	});

	// xử lý sub menu
	$(document).on('click', 'a.toggle-sub-menu', function(e){
		e.preventDefault();
		//e.stopPropagation();
		let $this = $(this);
		$this.closest('li').siblings().find('ul.sub-menu').removeClass('open');
		$this.next('ul.sub-menu').toggleClass('open');
	});
	
	$('body').on('click', function(e){
		let $that = $(e.target);
		if(!($that.hasClass('toggle-sub-menu') || $that.hasClass('term-push-button')))
			$('ul.sub-menu').removeClass('open');
	});

	$('#modal-video-player').on('show.bs.modal', function (event) {
		let $modal = $(this),
			$button = $(event.relatedTarget),
			video = $button.data('video'),
			url = $button.data('url');
		$('#video-player').html(video.content);
		if(url!='') {
			$('#video-link').html('<a href="'+url+'" class="btn btn-sm btn-danger">Xem chi tiết</a>');
		}
		if(video.type=='youtube') {
			let h,w;
			if($(window).width()>768) {
				h = $(window).innerHeight()-100;
				w = 16*h/9;
			} else {
				w = $(window).width() - 24;
				h = 9*w/16;
			}
			$('#video-player').addClass('ratio ratio-16x9').height(h).width(w);
		} else {
			$('#video-player').removeClass('ratio ratio-16x9').removeAttr('style');
		}
	}).on('shown.bs.modal', function (event) {
		$(this).css('display', 'flex');
		if($(this).find('video').length>0) {
			$(this).find('video').get(0).play();
		}
	}).on('hidden.bs.modal', function (e) {
		$('#video-player').html('<div class="ratio ratio-16x9"></div>');
	});

	function matchKWS(params, data) {
		// If there are no search terms, return all of the data
		if ($.trim(params.term) === '') {
			return null;
		}

		// Do not display the item if there is no 'text' property
		if (typeof data.text === 'undefined') {
			return null;
		}

		// `params.term` should be the term that is used for searching
		// `data.text` is the text that is displayed for the data object
		if (data.text.toLowerCase().indexOf(params.term.toLowerCase()) > -1) {
			var modifiedData = $.extend({}, data, true);

			// You can return modified objects from here
			// This includes matching the `children` how you want in nested data sets
			return modifiedData;
		}

		// Return `null` if the term should not be displayed
		return null;
	}

	const chs_sentinel = document.querySelector('#client-heading-sticky-sentinel');
	const client_heading = document.querySelector('.client-heading.position-sticky');

	const topHeight = $site_header.outerHeight()+$adminbar.outerHeight();

	if(chs_sentinel!==null) {
		const stickyObserver = new IntersectionObserver((entries) => {
			entries.forEach(entry => {
				const isBelowSentinel = entry.boundingClientRect.top < topHeight;

				if (!entry.isIntersecting && isBelowSentinel) {
					client_heading.classList.add('is-stuck');
				} 
				else if (entry.isIntersecting || !isBelowSentinel) {
					client_heading.classList.remove('is-stuck');
				}
			});
		}, {
			root: null,
			rootMargin: `-${topHeight}px 0px 0px 0px`, 
			threshold: 0
		});
		stickyObserver.observe(chs_sentinel);
	}

	var lightbox = new PhotoSwipeLightbox({
		gallery: '.pswp-gallery',
		children: 'a',
		pswpModule: PhotoSwipe 
	});
	lightbox.init();

	$('body').on('click', function (e) {
		$('[data-bs-toggle="popover"]').each(function () {
			// hide any open popovers when the anywhere else in the body is clicked
			if (!$(this).is(e.target) && $(this).has(e.target).length === 0 && $('.popover').has(e.target).length === 0) {
				$(this).popover('hide');
			}
		});
	});

	$(document).on('click', 'a.zalo-copy', function(e){
		e.preventDefault();

		let $this = $(this), $wrap = $this.closest('.popover-body'), text = $wrap.find('.copy-text').get(0).innerText;

		CopyToClipboard(text.trim().replace(/\n{2}/g, '\n'));

		//Gỡ tooltip cũ (nếu có)
		if (bootstrap.Tooltip.getInstance(this)) {
			bootstrap.Tooltip.getInstance(this).dispose();
		}

		$this.attr('title', 'Đã sao chép!');

		// Tạo tooltip
		const tooltip = new bootstrap.Tooltip(this, {
			trigger: 'manual',
			placement: 'top',
		});

		tooltip.show();

		// Ẩn sau 3 giây (tuỳ chỉnh nếu cần)
		setTimeout(() => tooltip.hide(), 3000);
	});


	$('.term-push-button').on('click', function(e){
		let $that = $(this), $li = $that.closest('li'), ids = [], tax = $li.data('tax'), id = $li.data('id'), direction = ($that.hasClass('term-push-top'))?'top':'';

		$li.siblings().each(function(){
			ids.push($(this).data('id'));
		});
		
		if(direction=='top') {
			ids.unshift(id);
		} else {
			ids.push(id);
		}
		
		$that.prop('disabled', true);

		fetch(API.root+"/v1/term/sort", {
			method: "POST",
			headers: {
				"Content-Type": "application/json",
				"X-WP-Nonce": API.nonce
			},
			body: JSON.stringify({
				tax:tax,
				ids:ids
			})
		})
		.then(response => {
			if (!response.ok) {
				// Lấy nội dung lỗi JSON từ WP_Error (nếu có) rồi ném (throw) lỗi ra ngoài
				return response.json().then(errBody => {
					const error = new Error(errBody.message || `Lỗi HTTP: ${response.status}`);
					error.status = response.status;
					error.code = errBody.code;
					throw error; // Lệnh throw này sẽ đẩy luồng dữ liệu nhảy xuống .catch()
				});
			}
			// Nếu thành công, parse JSON và chuyển tiếp sang .then() tiếp theo
			return response.json();
		})
		.then(response => {
			if(response.success) {
				$('ul.sub-'+tax+'-menu').each((i,el) => {
					let $ul = $(el), $li = $ul.find('[data-id="'+id+'"]');
					if(direction=='top') {
						$li.prependTo($ul);
					} else {
						$li.appendTo($ul);
					}
				});
			}
		})
		.catch(error => {
			// Phân phối xử lý dựa trên mã lỗi HTTP
			if (error.status === 401) {
				console.log('Hết phiên đăng nhập. Vui lòng đăng nhập lại!');
			} else if (error.status === 403) {
				// Xử lý khi bị chặn bởi permission_callback
				console.log(`Từ chối truy cập [${error.code}]: Bạn không có quyền.`);
			} else if (error.status === 404) {
				console.log('Tham số không tồn tại hoặc đã bị xóa!');
			} else if (!error.status) {
				// Lỗi không có trạng thái HTTP thường là lỗi rớt mạng (Network Error) hoặc chặn CORS
				console.log('Không thể kết nối tới máy chủ. Vui lòng kiểm tra đường truyền.');
			}
			alert(error.message);
		})
		.finally(()=>{
			$that.prop('disabled', false);
		});
	
	});

	// Menu ngang (#nav-container-2): thu/mở và nhớ trạng thái giữa các trang.
	// Trạng thái lưu ở localStorage (khóa hv_hmenu_collapsed = '1' khi thu); script trong <head>
	// (inc/class-head.php) gắn class hmenu-collapsed lên <html> khi tải trang để không bị nhấp nháy.
	// Chưa chọn gì (lần đầu vào site) => mở.
	// animate=false: đổi trạng thái ngay, không hiệu ứng. save=false: chỉ đổi giao diện, không ghi nhớ.
	const HV_HMENU_KEY = 'hv_hmenu_collapsed';
	function setHorizontalMenu(open, animate, save) {
		const $navContainer2 = $('#nav-container-2');
		if(!$navContainer2.length) return;
		const root = document.documentElement;

		root.classList.toggle('hmenu-collapsed', !open);
		if(open) {
			$navContainer2.removeClass('hide-menu');
			animate ? $navContainer2.stop(true, true).slideDown() : $navContainer2.stop(true, true).show();
			root.style.setProperty('--site-header--height', root.style.getPropertyValue('--site-header--height-hold').trim());
		} else {
			$navContainer2.addClass('hide-menu');
			animate ? $navContainer2.stop(true, true).slideUp() : $navContainer2.stop(true, true).hide();
			root.style.setProperty('--site-header--height', '0px');
		}

		// localStorage có thể bị chặn (chế độ riêng tư) => bỏ qua, chỉ không nhớ được
		if(save !== false) {
			try {
				if(open) {
					localStorage.removeItem(HV_HMENU_KEY);
				} else {
					localStorage.setItem(HV_HMENU_KEY, '1');
				}
			} catch(err) {}
		}
	}

	function isHorizontalMenuSaved() {
		try { return localStorage.getItem(HV_HMENU_KEY) === '1'; } catch(err) { return false; }
	}

	$('.toggle-menu').on('click', function(e){
		setHorizontalMenu($('#nav-container-2').hasClass('hide-menu'), true);
	});

	// Bấm một mục menu ngang để chuyển trang => thu menu và nhớ là thu, trang mới tải lên vẫn đóng.
	// Chỉ tính link thật (bỏ qua nút mở sub menu, link "#", nút sắp xếp, link mở tab mới).
	$('#nav-container-2').on('click', 'a[href]', function(e){
		const $a = $(this);
		const href = $a.attr('href') || '';
		if($a.hasClass('toggle-sub-menu') || href === '' || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) return;
		if($a.attr('target') === '_blank' || e.ctrlKey || e.metaKey || e.shiftKey || e.which === 2) return;
		try { localStorage.setItem(HV_HMENU_KEY, '1'); } catch(err) {}
	});

	// Đồng bộ giao diện với trạng thái đã nhớ (không ghi lại, không hiệu ứng).
	function syncHorizontalMenu() {
		const collapsed = isHorizontalMenuSaved();
		if(collapsed !== $('#nav-container-2').hasClass('hide-menu')) {
			setHorizontalMenu(!collapsed, false, false);
		}
	}
	syncHorizontalMenu();

	// Trình duyệt khôi phục trang từ bfcache (Back/Forward): script không chạy lại, DOM giữ nguyên
	// trạng thái lúc rời trang => đọc lại trạng thái đã nhớ.
	window.addEventListener('pageshow', function(ev){
		if(ev.persisted) syncHorizontalMenu();
	});

	// Thu/mở cột "nhảy tới mục" bên trái (desktop). Hiệu ứng nằm ở CSS (class ancho-collapsed trên <html>).
	// Trạng thái lưu ở localStorage (khóa hv_ancho_collapsed); script trong <head> (inc/class-head.php)
	// gắn lại class khi tải trang.
	const $html = $(document.documentElement);
	const $toggleAncho = $('.toggle-ancho');

	// Đồng bộ aria-expanded với trạng thái đã khôi phục từ localStorage
	$toggleAncho.attr('aria-expanded', $html.hasClass('ancho-collapsed') ? 'false' : 'true');

	$toggleAncho.on('click', function(e){
		const collapse = !$html.hasClass('ancho-collapsed');

		$html.toggleClass('ancho-collapsed', collapse);
		$(this).attr('aria-expanded', collapse ? 'false' : 'true');

		// localStorage có thể bị chặn (chế độ riêng tư, chặn dữ liệu trang) => bỏ qua, chỉ không nhớ được
		try {
			if(collapse) {
				localStorage.setItem('hv_ancho_collapsed', '1');
			} else {
				localStorage.removeItem('hv_ancho_collapsed');
			}
		} catch(err) {}

		// Vùng nội dung đổi chiều rộng: phát sự kiện resize khi chuyển động xong để
		// các lưới tự tính lại bố cục (Isotope, Owl...) và vị trí sub menu.
		// (Bỏ qua transitionend nổi bọt từ phần tử con; chỉ bắt đúng padding-left của #site-body.)
		$('#site-body').off('transitionend.ancho').on('transitionend.ancho', function(ev){
			if(ev.target === this && ev.originalEvent && ev.originalEvent.propertyName === 'padding-left') {
				$(this).off('transitionend.ancho');
				window.dispatchEvent(new Event('resize'));
			}
		});
	});
});// jQuery


