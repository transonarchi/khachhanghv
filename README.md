# Home Việt - App (theme khachhanghv)

Theme WordPress tự viết cho app quản lý nội bộ **khachhanghomeviet.com** (Công ty CP Thiết kế Home Việt – KTS. Trần Sơn).
Tác giả: Quách Quang Ngọc. File này là ghi chú kiến trúc để người (hoặc Claude) sửa code sau này nắm nhanh bối cảnh.

## Yêu cầu

- WordPress. **Unyson đã đóng gói trong theme** (`framework/`), không cần cài plugin Unyson (xem bên dưới).
- PHP ≥ 8.0 (Google API Client v2.18).
- Plugin tùy chọn mà theme có tích hợp: Action Scheduler (WooCommerce/Rank Math...), FileBird, Custom Taxonomy Order NE.

## Cấu trúc

| Đường dẫn | Vai trò |
|---|---|
| `functions.php` | Nạp `vendor/autoload.php` và khởi tạo `HomeViet\Theme` |
| `inc/class-theme.php` | Nạp các module; tạo role `manager` khi kích hoạt theme |
| `inc/class-authentication.php` | Bắt buộc đăng nhập toàn site, cho qua REST/AJAX/Cron, chặn index |
| `inc/class-custom-types.php` | Đăng ký ~64 CPT + taxonomy (mỗi CPT có `capability_type` riêng, `map_meta_cap => true`) |
| `inc/class-header.php` | Menu quản lý ở header, dựng theo option `menu_top/middle/bottom`: `Header::menu_html()` sinh mọi mục từ bảng `Type_Catalog::MENUS` + `CONTEXTS` (không còn hàm `<slug>_menu()`), `page_menu_html()` dùng chung với dòng MÁY/HẠNG MỤC |
| `inc/class-api.php` | REST `theme-api/v1/*` dùng chung: phân quyền user, Google Drive, đếm media |
| `inc/admin/` | Màn hình admin: post type dùng lớp chung `Admin_Post_Types` (`class-admin-post-types.php`: meta box, cột, CSS, lọc nhóm, sắp xếp, ô "Tiêu đề ảnh thumbnail" có nonce, in bằng `esc_textarea`), taxonomy dùng lớp chung `Admin_Taxonomies` (`class-admin-taxonomies.php`); file riêng chỉ cho code riêng thật: taxonomy `passwords`, `province`, `hotel_project`; post type `class-admin-duplicate-web-fb.php` (3 module Ảnh), `class-admin-recruitment.php`, `class-admin-xuonggo.php` |
| `inc/class-type-catalog.php` | Bảng khai báo `Type_Catalog::TAXONOMIES`: 88 taxonomy admin, mỗi dòng gồm `kind` (`count`/`named`/`plain`/`phone`), nhãn cột, CSS; thêm taxonomy mới = thêm 1 dòng. `Type_Catalog::POST_TYPES`: 73 post type admin, mỗi dòng khai báo `css`, `no_parent_box`, `boxes`, `columns`, `unset_date`, `cat_filter`, `admin_order`, `extra` (xem chú thích trong bảng); thêm post type mới = thêm 1 dòng. `Type_Catalog::MENUS`: 73 mục menu header (thứ tự = thứ tự lựa chọn ở Theme Settings > Sắp xếp menu, `menu-settings.php` lấy nhãn từ đây), mỗi dòng gồm `label`, `ctx` (taxonomy ngữ cảnh: có thì menu có menu con theo term; quyền xem menu luôn là `read_<slug>s`/`edit_<slug>s`); `Type_Catalog::CONTEXTS`: 17 taxonomy ngữ cảnh (biến toàn cục `current_*`, tham số URL, `sortable` cho Chủ đầu tư); thêm menu mới = thêm 1 dòng |
| `modules/` | Mỗi chức năng nghiệp vụ 1 thư mục (xem *Kiến trúc module*); REST riêng `theme-api/v1/<slug>/*` |
| `framework-customizations/extensions/shortcodes/shortcodes/` | Chỉ còn shortcode bố cục của page builder (section, column, text-block...) |
| `libs/` | Thư viện front-end (Bootstrap 5, Select2, PhotoSwipe, Isotope, Owl, mark.js) |

### Unyson đóng gói trong theme
`framework/` là Unyson 2.7.31 kèm extension builder, shortcodes, page-builder. `inc/unyson-loader.php` nạp nó khi plugin Unyson không bật,
nên **không cần cài plugin Unyson** nữa. Option/settings/metabox Unyson và dữ liệu trong DB giữ nguyên.
Bản trong theme có 1 chỗ sửa so với Unyson gốc (đánh dấu `[khachhanghv]`): `framework/core/components/backend.php`
khớp tiêu đề meta box của WordPress 7.x (`<h2 class="hndle" id="...">`), nếu không `addable-box` mất tiêu đề từng dòng.

### Kiến trúc module

Mỗi chức năng nghiệp vụ là 1 thư mục trong `modules/`. Không còn shortcode Unyson hay file page template ở thư mục gốc cho chức năng:
mọi trang chức năng dùng page template ảo do Registry khai báo, nội dung trang (post_content) không được dùng.

```
inc/modules/
  class-module.php             Module (abstract) - quyền, REST helper, dựng trang                [Template Method]
  class-card-module.php        Card_Module - kiểu "lưới thẻ" viết lại hoàn toàn theo cấu hình     [kiểu module]
  class-view-module.php   View_Module - lớp cha của module vẽ bằng views/view.php:
                               vẽ view, nạp CSS/JS theo khóa 'assets', in modal, + hàm dùng chung (Pull Up Method):
                               sort, arrange_item, check_uploaded_chunks, item_data_from_data,
                               rest_toggle_post_meta, rest_toggle_term_list, modal
                               (Module có route()/arg_id()/arg_ids()/arg_direction() để khai báo REST ngắn gọn)
  class-registry.php           Registry - tự nạp modules/*/module.php, page template ảo,
                               dựng trang qua Module::render_page()                               [Registry + Front Controller]
modules/
  _card/                       View, JS, CSS dùng chung cho mọi Card_Module
  _shared/css, _shared/js      CSS/JS mẫu cho các module giống hệt nhau (chuỗi __SLUG__ được thay bằng slug,
                               __POST_TYPE__ bằng post type, in inline; family có token riêng, vd __CTXP__, khai báo ở
                               View_Module::template_tokens())
  _shared/families/<nhóm>/     Lớp + view dùng chung cho nhóm module chép y nhau (khác slug, và với family có khóa `family` thì khác
                               thêm vài chi tiết khai báo trong `module.php`, xem FAMILY_DEFAULTS của lớp family):
                               dconstruction (dconstruction, dientuong, mande, structure, transandn,
                               isoarchitecture, isointerior, hsxp, fullarchitecture),
                               mconstruction (mconstruction, media, mexterior), knowledge (knowledge, group),
                               business (business, plan), bidfurniture (bidfurniture, efurniture),
                               design (design, expert), documents (documents, collaboration),
                               cpricing (cpricing, task), architecture (architecture, interior),
                               advert (advert, event, investment, billboard, work),
                               abi (abi, branch, espec, ispec),
                               branding (branding, cservice),
                               advisory (hotel, advisory)
  cuong/ exterior/ filming/ furniture/ ngoc/ regulation/
  facebook/ google/ tiktok/ website/ zalo/ idea/ collection/ posting/ notion/ supervision/ ts24k/
                               module.php: return new Card_Module('<slug>', [...]);   (17 module kiểu thẻ)
  may/                         module.php trả về MẢNG 18 Card_Module MÁY 01..18 (may01..may18), cấu hình giống collection.
                               Danh sách máy: inc/class-machines.php (lớp con của inc/class-card-group.php)
  hangmuc/                     module.php trả về MẢNG 23 Card_Module HẠNG MỤC (sofa, tutrangtri, ketivi, ... matbang),
                               giống MÁY 01. Danh sách: inc/class-building-items.php
  <module thuộc nhóm>/         chỉ có module.php: return new HV_<Nhóm>_Family_Module('<slug>', [...]);
  <các module còn lại>/        module.php (cấu hình), class-<slug>-module.php (nghiệp vụ),
                               views/view.php, static/css, static/js (nếu không dùng mẫu chung)
  pprogress/ + xuonggo/        lớp, view, JS nằm ở pprogress/ và được tham số hóa theo slug; xuonggo/ chỉ có module.php:
                               return new HV_Pprogress_Module('xuonggo', [...]);  (dùng chung khách hàng ppcustomer)
```

**Sửa một chức năng:** mở `modules/<slug>/module.php` để biết module thuộc kiểu nào:
- `Card_Module` → sửa `inc/modules/class-card-module.php` + `modules/_card/` (ảnh hưởng cả 17 module thẻ; khác biệt riêng khai báo bằng cấu hình).
- `HV_<Nhóm>_Family_Module` → sửa `modules/_shared/families/<nhóm>/` (ảnh hưởng cả nhóm). Nếu chỉ 1 module trong nhóm cần khác,
  tách module đó ra: chép lớp + view về `modules/<slug>/` rồi sửa riêng.
- Còn lại → `class-<slug>-module.php`, `views/view.php`, `static/`.
Các thao tác chung (sắp xếp, đẩy đầu/cuối, bật/tắt, modal) sửa 1 lần ở `class-view-module.php`.

**Thêm chức năng kiểu thẻ mới** (ví dụ `abc`):
1. Đăng ký post type `abc` + taxonomy `abc_cat` (capability_type `['abc','abcs']`, `map_meta_cap => true`) trong `inc/class-custom-types.php`.
2. Tạo `framework-customizations/theme/options/posts/abc.php` (option admin, khóa `abc_*`).
3. Tạo `modules/abc/module.php`: `return new \HomeViet\Modules\Card_Module('abc', ['title' => 'Tên trang']);`
4. Tạo trang, chọn template "Tên trang". **Không cần gắn shortcode**.

**Nhóm module sinh từ danh sách** (lớp cha `Card_Group`, `inc/class-card-group.php`): mỗi phần tử là 1 module kiểu thẻ
cấu hình giống collection, không chép từng module mà sinh bằng vòng lặp từ `<Nhóm>::slugs()` (post type, taxonomy,
option Unyson qua filter `fw_post_options`, menu admin gom vào 1 menu của nhóm, màn hình admin, blacklist Duplicate Post).
Lớp con chỉ khai báo `build_slugs()` (slug => tên), `MENU_TITLE`, `MENU_ICON`, `MENU_POSITION`, `NONCE`.
Front-end: mỗi nhóm 1 dòng menu (`Header::card_group_menu()`), thứ tự theo Theme Settings > Sắp xếp menu ("Menu máy tính",
"Menu AI"; để trống = theo thứ tự danh sách), chỉ hiện module đã có trang
và người dùng có quyền. Hiện có 2 nhóm:
- **MÁY 01..18** (`may01`..`may18`, `inc/class-machines.php`, `modules/may/module.php`): menu admin "MÁY", dòng menu thứ 4
  `#main-menu-4`. Thêm máy: tăng `Machines::COUNT` (nếu đã cấu hình
  "Menu máy tính" thì vào Sắp xếp menu thêm máy mới, không thì máy mới không hiện ở header).
- **HẠNG MỤC** (`inc/class-building-items.php`, `modules/hangmuc/module.php`), theo thứ tự menu: Sofa `sofa`,
  Tủ trang trí `tutrangtri`, Kệ tivi `ketivi`, Thang bộ `thangbo`, Thang máy `thangmay`, Cửa chính `cuachinh`,
  Cửa nhôm kính `cuanhomkinh`, Cửa thông phòng `cuathongphong`, Tủ bếp `tubep`, Bàn soạn `bansoan`, Bàn ăn `banan`,
  Lavabo `lavabo`, Trần nhà `trannha`, Nền nhà `nennha`, Diện tường `dtuong` (không dùng `dientuong` vì đã là module
  "Diện tường + Đồ"), Ánh sáng `anhsang`, Camera `camera`, Giường ngủ `giuongngu`, Tủ quần áo `tuquanao`, Đảo `dao`,
  Tủ lửng `tulung`, Xông hơi `xonghoi`, Mặt bằng `matbang`. Menu admin "HẠNG MỤC", dòng menu thứ 5 `#main-menu-5`.
  Thêm hạng mục: thêm 1 dòng vào `Building_Items::build_slugs()` (nếu đã cấu hình "Menu AI" thì vào
  Sắp xếp menu thêm hạng mục mới, không thì nó không hiện ở header).

**Trang của module:** chọn page template "<Tên>" (template ảo `<slug>.php`). `Module::render_page()` in phân quyền, tiêu đề
(kèm mục con theo cấu hình `sub_term_global`, vd `current_client`) và nội dung module. Cấu hình liên quan trong `module.php`:
`sub_term_global`, `caps_read_first`, `cap_read`/`cap_edit`, `page_atts` (vd `['per' => 64]`).

### Migration dữ liệu
`inc/class-migrations.php` chạy các bước chuyển đổi dữ liệu **một lần** (hook `init`), đánh dấu bằng option `hv_db_version`.
Thêm bước mới: viết `migration_N()` và tăng `DB_VERSION`. Mỗi bước phải chạy lặp lại vẫn an toàn.

- v1: sửa tiền tố khóa option admin chép nhầm — Cường, Ngọc (`regulation_*` → `cuong_*`, `ngoc_*`), TS24K (`notion_*` → `ts24k_*`).
  Giá trị cũ được chép sang khóa mới (không đè nếu khóa mới đã có), khóa cũ giữ lại để khôi phục khi cần.

### Phân quyền
- Role `manager` (Thành viên quản lý) chỉ có quyền cơ bản; quyền từng mảng được cấp theo **capability** `read_<type>s` / `edit_<type>s`
  qua giao diện phân quyền (chỉ người có `edit_users` thấy và gọi được API `users_can/*`).
- REST của module kiểm tra `manage_options` hoặc `edit_<type>s` trong `Module::check_permission()` (cấu hình `cap_edit` nếu khác).

### Upload file lớn
Upload chia nhỏ (chunk) → `uploads/chunk_temp/` → ghép ở `uploads/combine/` → đưa vào Media Library.
Hai thư mục này được theme tự đặt `.htaccess` chặn truy cập web; Action Scheduler dọn file > 24h lúc 2h sáng.

### Link tùy ý (mọi module)
`inc/modules/class-custom-links.php` thêm mục **Link** (nhãn + url) cho phần tử của mọi module bằng hook,
module mới tự có mà không phải code thêm:
- **Admin**: filter `fw_post_options` thêm option `<post_type>_links` (Unyson `addable-popup`) vào box "Thông mặc định"
  (box có khóa = post type; không có thì thêm box "Link"). Hiện nút **xanh**.
- **Sửa nhanh**: filter `rest_request_after_callbacks` trên route sẵn có của module:
  `edit-form`/`get_edit_form` chèn mục Link trên nút Lưu; `update` lưu link (chỉ khi form có mục Link,
  `hv_links_present`); `get-info`/`info` thêm nút vào cuối `info` và trả khóa `custom_links`; `fetchmore` chèn vào HTML.
  Hiện nút **đỏ**. JS thêm/xóa dòng: `assets/js/hv-links.js`.
- **Vẽ trang**: filter `hv_module_render` (trong `Module::render_page`) chèn hàng nút vào cuối khối
  `.<post_type>-info` của phần tử (`.<post_type>-<id>`).
- **Nơi lưu link đỏ**: post meta `_hv_links`; module theo ngữ cảnh (`sub_term_global`, hoặc `links_context` khi module
  lưu dữ liệu theo ngữ cảnh mà không khai báo `sub_term_global`, vd `cprovince`) lưu theo ngữ cảnh:
  term meta `_hv_links` của term ngữ cảnh, dạng `[post_id => links]` - giống dữ liệu sửa nhanh khác của module đó.
  Tham số ngữ cảnh khi gọi REST = tên biến bỏ `current_` (vd `client`, `abi_type`).
- Module mà `get-info` không trả `info` (gzalo, nhóm mconstruction) thay khối `.<post_type>-custom-links`
  bằng `response.data.custom_links` trong JS của module.
- Làm sạch: bỏ dòng thiếu URL hoặc URL không hợp lệ (vd `javascript:`), nhãn trống hiện "Link", tối đa 30 dòng mỗi nơi.

### Nút nội dung áp dụng 1–5 (mọi module có nút "ÁP DỤNG")
Cạnh nút "ÁP DỤNG" có 5 nút **"1".."5"** hoạt động giống hệt (popover nội dung + nút Copy; nút chỉ hiện khi có nội dung),
nhập trong form sửa nhanh. Hai cơ chế, cùng giao diện:
- **Module thẻ** (`Card_Module`, gồm MÁY 01..18): cấu hình `'contents'` (mặc định 5), lưu trong `_data` khóa `content1..5`,
  form có tab "ÁP DỤNG", "1".."5". `posting` giữ 3 nút riêng Tiktok/Facebook/Youtube (`contents` = 2 + `content_labels`).
- **Module View / nhóm**: thành phần chung `inc/modules/class-applied-contents.php` gắn bằng hook (giống Link tùy ý,
  dùng chung trait `inc/modules/trait-item-decorator.php`), không sửa từng module:
  - Vẽ trang (`hv_module_render`) + `fetchmore`: chèn hàng nút vào cuối khối chứa "ÁP DỤNG":
    `.<post_type>-content` (module lưu ở khóa `content`) hoặc `.required-content` (khóa `required_content`).
  - `get-info`/`info`: thêm nút vào cuối khóa `required_content` hoặc `content` (+ khóa `applied_contents`);
    JS sẵn có của module thay khối và khởi tạo lại popover nên không phải sửa JS module.
  - `edit-form`/`get_edit_form`: đổi ô soạn thảo "ÁP DỤNG" thành bộ tab "ÁP DỤNG", "1".."5" giống module thẻ
    (tab "ÁP DỤNG" chứa nguyên ô cũ của module, module vẫn tự dựng/gỡ TinyMCE cho ô đó); tab 1..5 dùng TinyMCE
    cùng cấu hình ô "ÁP DỤNG", dựng khi mở tab, gỡ khi đóng modal: `assets/js/hv-applied.js`.
  - `update`: lưu khi form có mục này (`hv_applied_present`), cần `edit_<x>s` hoặc `manage_options`, lọc `wp_kses_post`.
  - Nơi lưu: post meta `_hv_applied` (`[1 => html, ...]`); module theo ngữ cảnh (`sub_term_global` / `links_context`)
    lưu theo ngữ cảnh như nội dung "ÁP DỤNG": term meta `_hv_applied` của term ngữ cảnh, dạng `[post_id => [...]]`.
  - Cấu hình trong `module.php`: `'applied_contents' => false` để tắt (nhóm mconstruction không có "ÁP DỤNG");
    `'applied_placement'` = hướng popover khi khối chưa có nút "ÁP DỤNG" để lấy theo (task, cpricing: `bottom`;
    bidopening, bidconstruction, nhóm bidfurniture: `top`).
- **Bố cục** (cuối `assets/css/main.css`, chung mọi module): cùng hàng "Đề bài", "ÁP DỤNG"; thiếu chỗ thì cả cụm 1..5
  xuống dòng (thẳng cột "Đề bài"); thẻ có nút Zalo góc phải thì hàng bên trái chừa ~7rem để không đè Zalo.

## Cài đặt / Deploy

`vendor/` **không nằm trong git**. Sau khi lấy code:

```bash
composer install --no-dev --optimize-autoloader
```

`composer.json` cấu hình `Google\Task\Composer::cleanup` để chỉ giữ service **Drive** (vendor ~7 MB thay vì ~185 MB).
Muốn dùng thêm Google service khác thì thêm tên vào `extra.google/apiclient-services` rồi chạy lại lệnh trên.

Khóa service account Google Drive: khuyến nghị đặt **ngoài** `public_html` và khai báo trong `wp-config.php`:

```php
define( 'HV_GOOGLE_SA_KEY_FILE', '/home/<user>/private/homeviet-sa.json' );
```

Nếu không khai báo, theme dùng `private/homeviet-393309-29bc3ea4c795.json` trong thư mục theme (đã có `.htaccess` chặn; thư mục bị `.gitignore`).

## Lịch sử thay đổi

### 4.28.0 – Sửa các lỗi vụn và lỗ hổng nhỏ đã ghi nhận (Đợt 4, PR 5)
Mỗi mục là một thay đổi nhỏ riêng (một commit). Dữ liệu hợp lệ lưu/hiển thị như cũ; khác biệt chỉ ở các điểm dưới đây.
- A1: thêm `assets/js/manage-espec_cat.js`, `manage-estyle.js` (chép `manage-ispec_cat.js`, `manage-istyle.js`: chỉ đổi nhãn ô tên thành "Tên nhóm"/"Tên gọi", cùng kiểu `named` với SPEC nội thất). Trước đó 2 file này được nạp nhưng 404; màn hình nhóm SPEC ngoại thất và Phong cách ngoại thất nay có nhãn nhất quán với các taxonomy cùng kiểu.
- A3: `?duplicate=1` của 3 module Ảnh (`media`, `mexterior`, `mconstruction`) chỉ in 1 thông báo "Trùng lặp URL web hoặc URL facebook." ở màn hình của đúng post type đang mở (trước in 3 lần, kể cả ở màn hình khác như Bảng tin). Code: `Admin_Duplicate_Web_Fb::check_duplicate_notice()`.
- A4: lưu `_thumbnail_title` của `xuonggo` và Card_Group (MÁY, HẠNG MỤC) không còn mất dấu `\` (trước `wp_unslash()` 2 lần). `xuonggo` về đường chung của `Admin_Post_Types` (bỏ `LEGACY_SLUG`); Card_Group dùng `wp_slash( sanitize_textarea_field( wp_unslash( ... ) ) )`. Bài đã lưu thiếu `\` từ trước không tự phục hồi.
- A5: ô "Tiêu đề ảnh thumbnail" của mọi post type (`Admin_Post_Types::thumbnail_title_field()`) in bằng `esc_textarea` thay `esc_attr`: chữ `&amp;` gõ vào giữ nguyên khi mở lại và lưu tiếp (trước hiện `&` và lưu lần sau thành `&`).
- A6: không còn mã chết gọi hàm không tồn tại (`post_content_editor()` / `self::unescape()` đã bỏ ở 4.26.0; kiểm bằng grep).
- H1: menu DANH BẠ (`contact`) kiểm quyền của chính nó `read_contacts`/`edit_contacts` (trước kiểm `read_concepts`/`edit_concepts`). Bỏ khóa `cap_base` của `Type_Catalog::MENUS`. **Cần kiểm trên host trước khi deploy**: người dùng đang thấy DANH BẠ nhờ quyền Ý tưởng mà không có `read_contacts`/`edit_contacts` sẽ mất menu (trang Danh bạ vẫn mở được bằng link nếu module tự kiểm quyền riêng); người có quyền Danh bạ mà không có quyền Ý tưởng nay thấy menu.
- H2: nút mở menu con của NHÀ THẦU (`cpricing`) dùng class `align-items-center` như 20 menu `client` khác (trước `align-items-stretch`). Bỏ khóa `toggle_align` của `Type_Catalog::MENUS`. Chỉ khác chuỗi class; nút chứa mỗi ký hiệu mũi tên nên khác biệt hiển thị không đáng kể, cần nhìn thử trên host.
- B4b: 4 hàm lưu riêng (`_domain_web`/`_fb_page_url` của media/mexterior/mconstruction, `_recruitment_phone` + chuyển nháp của recruitment) kiểm nonce như ô thumbnail (`Admin_Post_Types::verify_nonce()`, nay `public`: nonce riêng đúng, hoặc không có ô nonce riêng thì nonce lõi `update-post_<ID>`; tab sửa bài mở từ trước vẫn lưu được), `current_user_can` (đã có), `wp_unslash` + làm sạch (`wp_strip_all_tags`, `sanitize_phone_number`), chỉ nhận giá trị chuỗi (mảng gửi bậy bị bỏ qua thay vì lỗi). Không hợp lệ thì không ghi meta/không chuyển nháp. Giá trị lưu cho dữ liệu hợp lệ như cũ.
- AJAX `check_recruitment_exists`: thêm `check_ajax_referer( 'check_recruitment_exists', 'nonce' )` và `current_user_can( 'edit_recruitments' )` (403 nếu thiếu); `admin-recruitment.js` gửi nonce từ `wp_localize_script` (`hvRecruitment.nonce`). JS nay nạp thêm ở `post-new.php` nên bài tuyển dụng MỚI trùng số điện thoại cũng được cảnh báo trước khi đăng. Trang mở quá ~24 giờ có nonce hết hạn: cần tải lại trang.
- Header: nhánh dự phòng `method_exists( $this, $slug.'_menu' )` loại `card_group_menu` (cần đối số, trước gây `ArgumentCountError` nếu option menu chứa slug `card_group`).
- Family View (lỗi có sẵn từ Đợt 3): `wp_get_attachment_image_src()` trả `false` (tệp ảnh mất) thì bỏ qua ảnh đó thay vì cảnh báo `Trying to access array offset on false` và thẻ `<a>` rỗng (advisory, abi, cpricing: ảnh thẻ + phản hồi REST; design, dconstruction, branding: nút ảnh đầu = ảnh hợp lệ đầu tiên); abi `<slug>_images` không phải mảng được coi như rỗng thay vì `TypeError` (HTTP 500); `get_edit_post_link()` trong view family in qua `esc_url()` (URL có `&` nay là `&#038;`).
  Chưa sửa (ngoài `_shared/families`): các view/module riêng (`bidopening`, `pprogress`, `connection`, `concept`...) có cùng kiểu lỗi ảnh mất tệp / `get_edit_post_link` không `esc_url`; advisory/cpricing lưu `<slug>_images` thô (không `absint`) vì đổi sang số nguyên làm đổi dữ liệu đã lưu.
- Comment dòng nạp `class-type-catalog.php` trong `inc/class-theme.php` cập nhật (bảng phục vụ cả post type, menu header, Sắp xếp menu).
- Cập nhật skill `quy-uoc-module-khachhanghv`, `tao-module-moi`: in `<textarea>` dùng `esc_textarea`; hàm lưu riêng của module (khóa `extra`) phải kiểm nonce bằng `Admin_Post_Types::verify_nonce()`.

### 4.27.0 – Gom 73 hàm menu header vào một bộ sinh + bảng khai báo (Đợt 4, PR 4)
- Không đổi hành vi (HTML menu header của mọi vai trò, nút đẩy term, trang Theme Settings > Sắp xếp menu, giá trị option `menu_top/middle/bottom/machines/items` đều giữ nguyên từng ký tự).
- `Type_Catalog` thêm 2 bảng, sinh bằng script từ code cũ (không gõ tay): `MENUS` (73 dòng, đúng thứ tự `$menus` cũ của `menu-settings.php`: `label`, `ctx`, `cap_base`, `toggle_align`)
  và `CONTEXTS` (17 taxonomy ngữ cảnh, đúng thứ tự `Header::init_manage_terms()` nạp: biến toàn cục `current_*`, tham số URL `?client=`/`?em=`..., `sortable` chỉ có `passwords`).
  Trong 73 hàm cũ, 35 là link đơn (`page`), 21 là menu con theo Chủ đầu tư có nút đẩy term (`client`: `ctx` = `passwords`), 17 là menu con theo ngữ cảnh khác (`context`); chúng chỉ khác nhau đúng như bảng.
- `Header::menu_html( $slug, $def )` dựng 3 kiểu trên (chuỗi HTML chép từng ký tự từ hàm cũ); `Header::page_menu_html()` dùng chung với `card_group_menu()` (dòng MÁY, HẠNG MỤC). 73 hàm `<slug>_menu()` bị xóa (`inc/class-header.php` 2.175 → 275 dòng);
  17 thuộc tính danh sách term thành 1 mảng `$terms` điền bằng vòng lặp `CONTEXTS` (vẫn 17 truy vấn `get_terms`, cùng thứ tự). `menu_items_html()` thử bảng `MENUS` trước, không có thì thử hàm `<slug>_menu()` (chỗ cắm cho menu đặc biệt về sau), rồi mới bỏ qua và ghi log khi `WP_DEBUG`.
- `menu-settings.php` lấy danh sách lựa chọn từ `wp_list_pluck( Type_Catalog::MENUS, 'label' )` (129 → 57 dòng); giá trị option đã lưu không đổi vì khóa vẫn là slug.
- Giữ nguyên 2 điểm lạ có sẵn, ghi thành cấu hình, để sửa riêng ở PR 5: menu DANH BẠ (`contact`) kiểm quyền `read_concepts`/`edit_concepts` (`'cap_base' => 'concept'`) và nút mở menu con của NHÀ THẦU (`cpricing`) có class `align-items-stretch` (`'toggle_align' => 'stretch'`).
- `Setup::wp_loaded()` chưa đổi: vẫn tự khai báo 17 biến toàn cục `current_*` (trùng với `CONTEXTS`); bộ thử có script kiểm `CONTEXTS` khớp nó.
- Cập nhật skill `tao-module-moi`, `quy-uoc-module-khachhanghv`, agent `trinh-sat`: thêm module mới chỉ cần 1 dòng trong `Type_Catalog::MENUS` (bỏ bước viết hàm `<slug>_menu()` và sửa `menu-settings.php`).
- Code: `inc/class-header.php`, `inc/class-type-catalog.php`, `framework-customizations/theme/options/menu-settings.php`.

### 4.26.0 – Gom lớp admin post type vào một lớp chung + bảng khai báo (Đợt 4, PR 3)
- Không đổi hành vi (HTML admin, meta box, cột, hàng đợi CSS, thứ tự danh sách, thông báo, post meta sau khi lưu đều giữ nguyên; xem mục "Khác biệt không quan sát được" bên dưới).
  `Type_Catalog::POST_TYPES` từ danh sách slug thành bảng `slug => cấu hình` (73 dòng, sinh bằng script từ code cũ): `css` (44 post type nạp `admin-<slug>.css`, 29 không; `css_post_new` chỉ `xuonggo`),
  `no_parent_box` (13 post type giữ box thuộc tính trang cha), `boxes` (box gỡ thêm: `passwordsdiv`, `authordiv`, box taxonomy ngữ cảnh...), `columns` (`thumbnail_title` 17, trong đó `unset_date` 15; `note` 10; `zalo` 1; `dates` 3),
  `cat_filter` (cpricing `cc`, task `tc`), `admin_order` (cpricing, task, cprovince, dprogress), `extra` (5 module có code riêng).
- `Admin_Post_Types` nay gắn 1 lần các hook chung (`admin_enqueue_scripts`, `add_meta_boxes`, `disable_months_dropdown`, `manage_<slug>_posts_columns` + `_custom_column` ưu tiên 2, `restrict_manage_posts`, `parse_query`, `pre_get_posts`)
  và rẽ nhánh theo post type hiện tại; hook lưu `_thumbnail_title` giữ như 4.25.0. Meta box chỉ còn gỡ cho post type đang mở (bản cũ gọi `remove_meta_box` cho cả 73 post type trên mọi màn hình sửa bài, tạo thêm mục rỗng vào `$wp_meta_boxes` của màn hình khác).
- Xóa 68 file `class-admin-<slug>.php` (chỉ còn lớp rỗng/chép nhau). Code riêng thật giữ ở 3 file nạp theo khóa `extra`: `class-admin-duplicate-web-fb.php` (`Admin_Duplicate_Web_Fb`, 1 lớp tham số theo slug thay cho 3 file giống nhau của `media`, `mexterior`, `mconstruction`;
  vẫn tạo 1 đối tượng mỗi module nên `?duplicate=1` vẫn in 3 thông báo giống nhau: lỗi vụn A3, sửa ở PR 5), `class-admin-recruitment.php` (chỉ còn AJAX `check_recruitment_exists`, chống trùng số điện thoại, JS), `class-admin-xuonggo.php` (chỉ còn gỡ menu con khách hàng).
  `class-admin.php` bỏ ~70 dòng `require_once`, nạp `class-admin-post-types.php` ngay sau `class-admin-taxonomies.php` (hook lưu theo đúng thứ tự bảng = thứ tự nạp cũ; riêng hook của `document` nay đăng ký sau `Admin_Taxonomies`, hai bên không có hook trùng nên không ảnh hưởng).
- Bỏ khi gom, vốn là mã chết không được hook: `post_content_editor()`, `postexcerpt2()`, các hàm cột bị chú thích hook, cột/hàm giá trị thừa trong các lớp (lỗi vụn A6). Giữ nguyên chưa sửa: lỗi vụn A1..A5, nonce của 4 hàm lưu riêng (B4b) để PR 5.
- Cập nhật skill `tao-module-moi`, `quy-uoc-module-khachhanghv`, agent `reviewer`, `trinh-sat`: thêm module mới chỉ cần 1 dòng trong `Type_Catalog::POST_TYPES` (bỏ bước tạo `class-admin-<slug>.php` và sửa `class-admin.php`).
- Khác biệt không quan sát được: thứ tự/số lần gọi callback hook admin (73 callback thành 1), 14 post type trước đây gắn hook cột nhưng không thêm cột nay không gắn hook.
- Code: `inc/class-type-catalog.php`, `inc/admin/class-admin-post-types.php`, `inc/admin/class-admin-duplicate-web-fb.php`, `inc/admin/class-admin-recruitment.php`, `inc/admin/class-admin-xuonggo.php`, `inc/admin/class-admin.php`.

### 4.25.0 – Sửa lỗi bảo mật: ô "Tiêu đề ảnh thumbnail" thêm nonce, gom về 1 chỗ (Đợt 4, PR 2, B4)
- Lỗi: 72/73 lớp admin post type lưu `_thumbnail_title` không kiểm nonce (chỉ `xuonggo` có). Nay mọi post type trong `Type_Catalog::POST_TYPES` (73 slug) dùng chung
  `inc/admin/class-admin-post-types.php` (`Admin_Post_Types`): ô in thêm trường nonce `<slug>_thumbnail_title_nonce` (action `<slug>_thumbnail_title`, `wp_nonce_field(..., false)`: không in thêm `_wp_http_referer`).
- Lưu khi đúng post type, không phải autosave/revision, `current_user_can('edit_<slug>', $post_id)`, có `thumbnail_title` trong request và nonce hợp lệ: nonce riêng đúng; hoặc request
  không có trường nonce riêng (tab sửa bài mở từ trước khi cập nhật theme) nhưng có nonce lõi `_wpnonce` = `update-post_<ID>`. Có trường nonce riêng mà sai thì không dùng nonce lõi thay thế.
  Không hợp lệ thì chỉ bỏ qua ô thumbnail, phần còn lại của bài và option Unyson vẫn lưu. Hook: `fw_save_post_options` ưu tiên 15 như cũ; khi không có Unyson dùng `save_post` chung (cũ là `save_post_<slug>`, có kiểm post type nên tương đương). Bốn lớp media/mexterior/mconstruction/recruitment còn hàm lưu riêng (`_domain_web`, `_fb_page_url`...) chưa có nonce: để sửa sau (B4b).
- Giá trị lưu: `wp_slash( sanitize_textarea_field( wp_unslash( $_POST['thumbnail_title'] ) ) )`, cho cùng kết quả như 72 lớp cũ (kể cả `\`). Ô vẫn in bằng `esc_attr`.
  Giữ nguyên lỗi vụn của `xuonggo` (in bằng `esc_textarea`, unslash 2 lần khi lưu), xử lý ở PR riêng.
- Xóa `thumbnail_title_field`, `save_<slug>_15` và 2 hook lưu khỏi 73 file `class-admin-<slug>.php` (chỉ xóa). `media`, `mexterior`, `mconstruction`, `recruitment` giữ phần lưu riêng
  (chống trùng web/Facebook, trùng số điện thoại), chỉ bỏ khối thumbnail. `class-admin.php` nạp `class-admin-post-types.php` ngay sau `class-admin-taxonomies.php`, trước các lớp post type như thứ tự cũ.
- Cập nhật skill `tao-module-moi`, `quy-uoc-module-khachhanghv`, agent `reviewer`: post type mới chỉ thêm slug vào `Type_Catalog::POST_TYPES`.
- Code: `inc/admin/class-admin-post-types.php`, `inc/class-type-catalog.php`, `inc/admin/class-admin.php`, `inc/admin/class-admin-<slug>.php`.

### 4.24.0 – Gom admin taxonomy thành 1 lớp + bảng khai báo (Đợt 4, PR 1)
- Thêm `inc/class-type-catalog.php` (`Type_Catalog::TAXONOMIES`, 88 dòng) và `inc/admin/class-admin-taxonomies.php` (`Admin_Taxonomies`):
  một lớp gắn các hook cũ cho mọi taxonomy khai báo trong bảng: `manage_edit-<tax>_columns`, `created_<tax>` (slug term = thời điểm tạo, `wp_cache_delete`), `admin_enqueue_scripts`
  (CSS `manage-<tax>.css` handle `manage-<tax>`, thêm JS `manage-<tax>.js` cho `named`/`phone`, chỉ ở `edit-tags.php`/`term.php`). Bảng sinh bằng script từ code cũ.
- 4 kiểu `kind`: `count` (58: bỏ cột mô tả, slug; cột "posts" đổi nhãn "Đếm"), `named` (25: đổi nhãn cột tên theo khóa `name`, "Tên nhóm" hoặc "Tên gọi"; bỏ mô tả, slug, posts; có JS),
  `plain` (3: customer, version, construct; bỏ slug, posts), `phone` (2: employee, investor; tên "Tên gọi", mô tả "Số điện thoại"; bỏ slug, posts; có JS).
  Khóa `css` đổi tên file CSS (`expert_cat` vẫn nạp `manage-design_cat.css` như cũ).
- Xóa 88 file `class-admin-<taxonomy>.php` và `class-admin-content_builder.php` (lớp rỗng, không được nạp ở đâu); `class-admin.php` bỏ 88 dòng `require_once`, nạp `class-admin-taxonomies.php` tại chỗ `require_once` đầu tiên của nhóm cũ.
  Giữ file riêng `class-admin-passwords.php`, `class-admin-province.php`, `class-admin-hotel_project.php`. `Theme::__construct` nạp `class-type-catalog.php` ngay trước `class-admin.php`.
- Chỉ gom, không đổi hành vi: HTML `edit-tags.php`/`term.php`, cột, thứ tự CSS/JS nạp, term meta và cách lưu term, quyền giữ nguyên (đã so cũ/mới trên WordPress thật: 528 trang của 88 taxonomy trong bảng + 3 màn hình riêng và các taxonomy khác (132 taxonomy không builtin), 5 vai trò, kèm POST thêm/sửa term, diff rỗng).
  Giữ nguyên lỗi vụn có sẵn: `manage-espec_cat.js`, `manage-estyle.js` được nạp nhưng chưa có file (404). Không còn nơi nào trong repo gọi các lớp `Admin_<...>` đã xóa.
- Cập nhật skill `tao-module-moi`, `quy-uoc-module-khachhanghv`: taxonomy của module mới khai báo 1 dòng trong `Type_Catalog::TAXONOMIES` (không tạo `class-admin-<slug>_cat.php` nữa).
- Code: `inc/class-type-catalog.php`, `inc/admin/class-admin-taxonomies.php`, `inc/admin/class-admin.php`, `inc/class-theme.php`.

### 4.23.0 – Gom Khách sạn, QLDA thành nhóm `advisory` (Đợt 3, nhóm 7)
- `hotel`, `advisory` chuyển thành nhóm `modules/_shared/families/advisory/` (lớp `HV_Advisory_Family_Module` + `view.php`),
  JS thành mẫu `modules/_shared/js/advisory-family.js` (`__SLUG__`, `__CTXP__` = tên tham số ngữ cảnh `hotel_project`/`avproject`, `__LOAD_ERROR__` = khối xử lý lỗi khi mở modal sửa nhanh).
  Mỗi module chỉ còn `module.php`; xóa `class-<slug>-module.php`, `views/`, `static/` riêng. CSS giữ nguyên (`advisory-family.css`). Lấy bản advisory (nhiều tính năng nhất) làm gốc.
- Chỉ gom, không đổi hành vi: slug/post type/taxonomy/quyền/option/template, route + method + tham số + response (kể cả thứ tự khóa JSON), term meta (`<slug>`, `<slug>_show`, `<slug>_removed` ở mục ngữ cảnh), HTML/class/id không đổi.
  Hàm `update_item`/`item_toggle`/`item_toggle_show`/`fetch_item_data` thay `update_<slug>`/`<slug>_toggle[_show]`/`fetch_<slug>_data` (chỉ dùng làm callback route).
- Khác biệt khai báo ở khóa `family` trong `module.php` (xem `HV_Advisory_Family_Module::FAMILY_DEFAULTS`): `context` (bắt buộc: `global`/`param`/`taxonomy`, hotel `hotel_project`, advisory `avproject`),
  `zalo_groups` (advisory có thêm "Link nhóm zalo 1..5" `zalo1..zalo5`: form sửa nhanh, bảng dữ liệu, khối nút "Zalo 1..5" trên thẻ và trong get-info, khóa trong term meta và route update; hotel không có và không nhận/không lưu),
  `item_class_dup` (advisory: thẻ có class `<slug>-item-<id>` lặp 2 lần, giữ nguyên HTML cũ), `load_error` (`hv` advisory: lỗi mở modal sửa nhanh qua `HV.showError`; `inline` hotel: xử lý 401/403/404/rớt mạng tại chỗ, thông báo như cũ).
  Khóa lạ bị báo `_doing_it_wrong` (`check_family_keys()`).
- Khác biệt vụn còn lại: HTML/JSON chỉ khác CRLF→LF và vài khoảng trắng thừa trong form hotel (chỗ vòng zalo rỗng); JS advisory giống từng byte, hotel chỉ khác EOL ở khối `__LOAD_ERROR__`; `assets.version` giữ `0.1`, JS in inline nên không đổi version.
- Code: `modules/_shared/families/advisory/class-advisory-family.php`, `view.php`, `modules/_shared/js/advisory-family.js`, `modules/{hotel,advisory}/module.php`.

### 4.22.0 – Gom Bộ thương hiệu, CSKH thành nhóm `branding` (Đợt 3, nhóm 6)
- `branding`, `cservice` chuyển thành nhóm `modules/_shared/families/branding/` (lớp `HV_Branding_Family_Module` + `view.php`),
  JS thành mẫu `modules/_shared/js/branding-family.js` (`__SLUG__`). Mỗi module chỉ còn `module.php`; xóa `class-<slug>-module.php`, `views/`, `static/` riêng.
  CSS giữ nguyên (`branding-family.css`). Nhóm không có ngữ cảnh: dữ liệu sửa nhanh lưu ở post meta `_data` của phần tử (khác nhóm `abi`).
- Chỉ gom, không đổi hành vi: slug/post type/taxonomy/quyền/option/template, route + tham số + response (kể cả thứ tự khóa JSON), post meta (`_data`, `_<slug>_removed`, `_<slug>_hide`), HTML/class/id không đổi.
  Hai module không có `attachment-delete`/`chunk-upload` nên không có thêm gì ở các route này.
- Khác biệt khai báo ở khóa `family` trong `module.php` (xem `HV_Branding_Family_Module::FAMILY_DEFAULTS`): `control_layout` (`inline` cservice | `rows` branding: nút Gốc/Slides/Thư mục),
  `content_formatter` (`format` branding | `the_content` cservice: popover "ÁP DỤNG"), `editor_height` (branding 560, cservice 600). Khóa lạ bị báo `_doing_it_wrong` (`check_family_keys()`).
- Hàm `update_item`/`item_toggle`/`item_toggle_hide` thay `update_<slug>`/`<slug>_toggle[_hide]` (chỉ dùng làm callback route). Lấy bản cservice làm gốc, giữ nút "File" xanh (`$default_files`) của cservice, branding vốn đã có.
- Khác biệt vụn còn lại ở JS branding: khi mở modal sửa nhanh, mẫu dùng `$body.text('Đang tải...')` thay cho `$body.html(...)` (chuỗi hằng nên DOM như nhau) và đặt lệnh này trước `$button.prop('disabled')`; không ảnh hưởng kết quả. JS nay in inline nên không cần đổi `assets.version`.
- Code: `modules/_shared/families/branding/class-branding-family.php`, `view.php`, `modules/_shared/js/branding-family.js`, `modules/{branding,cservice}/module.php`.

### 4.21.0 – Gom Quy cách, Cộng sự, SPEC Ngoại thất, SPEC Nội thất thành nhóm `abi` (Đợt 3, nhóm 5)
- `abi`, `branch`, `espec`, `ispec` chuyển thành nhóm `modules/_shared/families/abi/` (lớp `HV_Abi_Family_Module` + `view.php`),
  JS thành mẫu `modules/_shared/js/abi-family.js` (`__SLUG__`, `__CTXP__` = tên tham số ngữ cảnh `abi_type`/`company`/`estyle`/`istyle`, `__INFO_ARGS__` = đối số thêm khi gọi `get_<slug>_info` sau xóa tệp).
  Mỗi module chỉ còn `module.php`; xóa `class-<slug>-module.php`, `views/`, `static/` riêng. CSS giữ nguyên (`abi-family.css`).
- Chỉ gom, không đổi hành vi: slug/post type/taxonomy/quyền/option/template, route + tham số + response (kể cả thứ tự khóa JSON), term meta (`<slug>`, `_show`, `_removed`), HTML/class/id không đổi.
  Giữ các vá bảo mật Đợt 1 (`attachment_in_item`, `guard_item_attachments`, `maybe_delete_attachment`, `receive_chunk`) và bản sửa `chunk_upload` của abi (`$data = get_data`).
- Khác biệt giữa các module khai báo ở khóa `family` trong `module.php` (xem `HV_Abi_Family_Module::FAMILY_DEFAULTS`):
  `context` (bắt buộc), `attachment_ctx_not_found`, `extra_fields` (abi, branch: thêm `address`, `phone` vào `$default`, form, lưu, info; espec, ispec không có nên term meta không đổi hình dạng),
  `card_extra_fields`, `note_mode`, `content_formatter`, `info_media_class`, `info_media_host`, `card_media_class`, `form_right_class`, `images_skip_missing`, `chunk_args`, `delete_info_save`.
  Khóa lạ trong `family` bị báo `_doing_it_wrong` (`check_family_keys()`).
- Giữ nguyên lỗi có sẵn: L3 (abi: sau xóa tệp ở bảng dữ liệu gọi `get_abi_info` không truyền `false` nên đóng modal sửa nhanh; cấu hình `delete_info_save`), L6 (thẻ abi in class `bidopening-address`),
  espec có `images` trong danh sách tùy chọn xóa tệp (4.15.1). Để PR chuẩn hóa riêng.
- Code: `modules/_shared/families/abi/class-abi-family.php`, `view.php`, `modules/_shared/js/abi-family.js`, `modules/{abi,branch,espec,ispec}/module.php`.

### 4.20.0 – Gom Kinh doanh, Sự kiện, Đầu tư, Biển bảng, Nhân sự thành nhóm `advert` (Đợt 3, nhóm 4)
- `advert`, `event`, `investment`, `billboard`, `work` chuyển thành nhóm `modules/_shared/families/advert/` (lớp `HV_Advert_Family_Module` + `view.php`),
  JS thành mẫu `modules/_shared/js/advert-family.js` (`__SLUG__`, `__CTXP__` = tên tham số ngữ cảnh `version`/`customer`/`investor`/`construct`/`employee`, `__TOGGLE__` = tên route ẩn/hiện).
  Mỗi module chỉ còn `module.php`; xóa `class-<slug>-module.php`, `views/`, `static/` riêng. CSS giữ nguyên (`advert-family.css` / `billboard-family.css` theo từng module).
- Chỉ gom, không đổi hành vi: slug/post type/taxonomy/quyền/option (kể cả `phone_number_label`, `phone_number` không tiền tố của billboard)/template, route + tham số + response (kể cả thứ tự khóa JSON),
  term meta (`<slug>`, `_show`, `_removed`), HTML/class/id không đổi (chỉ khác khoảng trắng/xuống dòng). Giữ các vá bảo mật Đợt 1 (`attachment_in_item`, `guard_item_attachments`, `maybe_delete_attachment`, `receive_chunk`) và bản sửa L1 của event (4.17.1).
- Khác biệt giữa các module khai báo ở khóa `family` trong `module.php` (xem `HV_Advert_Family_Module::FAMILY_DEFAULTS`):
  `context` (global/param/taxonomy của mục ngữ cảnh, bắt buộc khai báo, thiếu thì `_doing_it_wrong`), `toggle_route` (work: `toggle-hide`), `modal_dialog`, `editor_height`, `note_label`, `note_mode` (billboard: nút số điện thoại + Zalo),
  `info_note_both` (investment: khối info trả về của `get_info` hiện ghi chú hai dòng), `extra_urls` (work: thêm url0 "Hợp đồng" và url6..url9; `$default` chỉ có các khóa này ở work nên term meta của module khác không đổi hình dạng),
  `file_state`, `edit_link_guard`, `form_nested`, `file_in_row`, `proc2_dup_class`, `raw_params`.
- Giữ nguyên lỗi có sẵn L5: `work` đọc tham số ở `update`/`get_info` bằng `get_param()` không `absint` (cấu hình `raw_params`); `chunk_upload` của advert, billboard, work cũng đọc nguyên giá trị, event và investment ép `absint`. Để PR chuẩn hóa riêng.
- Code: `modules/_shared/families/advert/class-advert-family.php`, `view.php`, `modules/_shared/js/advert-family.js`, `modules/{advert,event,investment,billboard,work}/module.php`.

### 4.19.0 – Gom HSKT và HSNT thành nhóm `architecture` (Đợt 3, nhóm 2)
- `architecture` (HSKT) và `interior` (HSNT) chuyển thành nhóm `modules/_shared/families/architecture/` (lớp `HV_Architecture_Family_Module` + `view.php`),
  JS thành mẫu `modules/_shared/js/architecture-family.js` (`__SLUG__`, `__CTXP__` = tên tham số ngữ cảnh `aproject`/`iproject`). Mỗi module chỉ còn `module.php`; xóa `class-<slug>-module.php`, `views/`, `static/` riêng.
- `View_Module::shared_template()` nhận thêm token riêng của nhóm qua hook `template_tokens()` (mặc định `[]`, các nhóm cũ không đổi).
- Chỉ gom, không đổi hành vi: slug/post type/taxonomy (`<slug>_cat`, `architecture_project`/`interior_project`)/quyền/option/template, route + tham số + response, term meta (`<slug>`, `_show`, `_removed`), HTML/class/id không đổi (chỉ khác khoảng trắng/xuống dòng).
- Khác biệt giữa hai module khai báo ở khóa `family` trong `module.php` (mặc định = architecture, xem `HV_Architecture_Family_Module::FAMILY_DEFAULTS`):
  `context` (global/param/taxonomy của dự án), `route_args_strict`, `url_sanitizer`, `content_formatter`, `editor_height`, `button_gap`, `urls_margin`, `phone_class`.
- Giữ nguyên lỗi có sẵn L4 (interior: route `update` không khai báo args, link `url0..url10` lọc bằng `sanitize_text_field`) và L6 (interior in class `architecture-phone`), để PR chuẩn hóa riêng.
- Code: `modules/_shared/families/architecture/class-architecture-family.php`, `view.php`, `inc/modules/class-view-module.php`, `modules/architecture/module.php`, `modules/interior/module.php`.

### 4.18.0 – Gom Nhà thầu và Công việc thành nhóm `cpricing` (thí điểm Đợt 3)
- `cpricing` (Nhà thầu) và `task` (Công việc) chuyển thành nhóm `modules/_shared/families/cpricing/` (lớp `HV_Cpricing_Family_Module` + `view.php`),
  JS thành mẫu `modules/_shared/js/cpricing-family.js` (`__SLUG__`, in inline như 7 nhóm trước). Mỗi module chỉ còn `module.php`; xóa `class-<slug>-module.php`, `views/`, `static/` riêng.
- Chỉ gom, không đổi hành vi: slug/post type/taxonomy/quyền/option/template, route + tham số + response, term meta (`<slug>`, `_hide`, `_removed`), HTML/class/id không đổi.
- Khác biệt giữa hai module khai báo ở khóa `family` trong `module.php`: `item_pcpath` (task: trường "Thư mục" riêng của phần tử + khối `.pcpath` + khóa `pcpath` trong response `info`; cpricing không có),
  `default_docs` (cpricing: nút HSNL/Nhà mẫu/Hợp đồng/Tư vấn và đọc option `profile/sample/contract/zalo1`; task không), `note_label` ("Người giới thiệu" / "Ghi chú").
  `$default` tính theo cấu hình nên term meta của cpricing không có thêm khóa `pcpath`.
- Code: `modules/_shared/families/cpricing/class-cpricing-family.php`, `view.php`, `modules/cpricing/module.php`, `modules/task/module.php`.

### 4.17.1 – Sửa lỗi upload Sự kiện và nút Thư mục Chào thầu tỉnh
- Sự kiện (`event`): `chunk_upload` không đọc `customer`/`event` từ request nên tệp vào Media Library nhưng không gắn được vào phần tử (kèm cảnh báo PHP). Nay đọc và kiểm tra hai tham số như route update.
- `cprovince`: nút "Thư mục" dùng `esc_url()` với đường dẫn thư mục trên máy nên link rỗng; nay dùng `openfolder://open?path=` + `esc_attr()` như các module khác.

### 4.17.0 – Module Xưởng gỗ (dùng chung khách hàng với Thi công đồ gỗ)
- Thêm module **Xưởng gỗ** (`xuonggo`), giống Thi công đồ gỗ: post type `xuonggo`, taxonomy nhóm `xuonggo_cat` (phân cấp), quyền `read_xuonggos`/`edit_xuonggos`, option admin `posts/xuonggo.php` (box `xuonggo`, các khóa con giữ nguyên không tiền tố như pprogress vì lớp dùng chung đọc đúng các khóa này), menu header "XƯỞNG GỖ" (menu con là danh sách khách hàng, bật trong "Sắp xếp menu"), template trang "Xưởng gỗ" (`xuonggo.php`).
- **Dùng chung danh sách khách hàng với Thi công đồ gỗ**: taxonomy `ppcustomer` gắn thêm post type `xuonggo`, tham số trang `?ppc=<term_id>`, biến `current_ppcustomer`, menu con liệt kê các term `ppcustomer`. Không có `xgcustomer`/`?xgc=`. Hệ quả: xóa một khách ở Khách hàng đồ gỗ thì mất luôn dữ liệu Xưởng gỗ của khách đó.
- **Term meta tách theo module** (lấy khóa theo slug): pprogress giữ nguyên `pprogress`, `pprogress_show`, `pprogress_removed`; xuonggo ghi `xuonggo`, `xuonggo_show`, `xuonggo_removed` trên cùng term khách nên không đọc/ghi đè dữ liệu của nhau. Link tùy ý và nút 1..5 (`_hv_links`, `_hv_applied`) vốn theo `[post_id => ...]`, ID bài khác nhau nên không đè nhau.
- **Quyền khách hàng**: WordPress chỉ cho 1 quyền cho mỗi thao tác taxonomy nên `ppcustomer` giữ `manage/edit/delete/assign_terms` = `edit_pprogresss` (thêm/sửa/xóa khách chỉ người có quyền Thi công đồ gỗ hoặc quản trị). Người chỉ có quyền Xưởng gỗ vẫn xem được danh sách khách ở menu và trang (không cần quyền taxonomy: danh sách đọc thẳng, bài `xuonggo` không gắn term vào khách mà lưu theo term meta), bật/tắt, sửa nhanh... theo `edit_xuonggos`; box chọn khách ở màn hình sửa bài bị ẩn. Trang Xưởng gỗ chỉ hiện bài `xuonggo`, không lẫn bài `pprogress`.
- `HV_Pprogress_Module` tham số hóa theo slug (khóa term meta, tên tham số REST phần tử, tên trường form, id/class HTML, modal); view đọc `slug()`, `post_type()`, `taxonomy()`, `can_edit()` của module; JS dùng chung file `modules/pprogress/static/js/scripts.js` (pprogress nạp file như cũ, xuonggo thay "pprogress" bằng slug rồi in inline). Giao diện, REST, tên trường và dữ liệu của Thi công đồ gỗ giữ nguyên (chỉ khác: link "Sửa chi tiết" qua `esc_url`; route `update`, `chunk-upload`, `attachment-delete` thêm kiểm tra `arg_id()` cho `ppcustomer` và ID phần tử; ID in ra form qua `absint`).
- Bảo mật: mọi route Xưởng gỗ qua `$this->route()` (cần đăng nhập + `manage_options` hoặc `edit_xuonggos`, kèm nonce `wp_rest`); xóa tệp theo cơ chế PR #8 (`attachment_in_item`, `maybe_delete_attachment`/`can_delete_attachment`, `guard_item_attachments`); ô "Tiêu đề ảnh thumbnail" ở admin Xưởng gỗ có nonce.
- Code: `modules/pprogress/class-pprogress-module.php`, `modules/pprogress/views/view.php`, `modules/xuonggo/module.php`, `inc/class-custom-types.php`, `inc/class-header.php` (`xuonggo_menu`), `inc/admin/class-admin-xuonggo.php`, `inc/admin/class-admin-xuonggo_cat.php`, `framework-customizations/theme/options/posts/xuonggo.php`.

### 4.16.0 – Tăng tốc: nạp media/editor có điều kiện, cache, sắp xếp nhẹ, siết loopback
- `wp_enqueue_media()` + `wp_enqueue_editor()` chỉ chạy ở trang module mà người dùng được sửa (cap_edit hoặc `manage_options`); front-page, single, trang thường và người chỉ xem không còn nạp TinyMCE/media. Modal "Ghi chú quyền" (có `wp_editor`) chỉ in cho quản trị ở trang module.
- `theme.users` (danh sách thành viên cho giao diện phân quyền) chỉ truy vấn và in khi `current_user_can('edit_users')`; người khác nhận mảng rỗng, không còn lộ tên/ID thành viên cho mọi người.
- Drive: cache kết quả kiểm tra thư mục: không rỗng 10 phút, rỗng 2 phút (trước 10 giây, chú thích sai là 1 phút; lưu 1/0 để cache cả kết quả "không rỗng"); lỗi chặn gọi lại 30 giây. Nút Drive có thể hiện "rỗng" thêm tối đa 2 phút sau khi thêm file, nút media trễ tối đa 5 phút sau khi upload lên site album.
- CSS `wp-mediaelement` luôn nạp (audio trả về qua REST ở trang không phải single vẫn có giao diện player). `arrange-item` không còn xóa nhầm phần tử đầu khi ID không có trong danh sách.
- `media_count`: bỏ qua host không có trong cấu hình site album, timeout 8 giây (trước 30), cache transient 5 phút theo host + danh sách slug, lỗi không cache.
- Sắp xếp kéo-thả/đẩy lên đầu/xuống cuối (`sort`, `arrange-item` của View_Module và Card_Module) ghi thẳng cột `menu_order` (chỉ khi đổi), không chạy `wp_update_post` và hook `save_post` cho từng phần tử; View_Module nay cũng kiểm tra đúng post type.
- Bắt buộc đăng nhập: ngoại lệ loopback (REMOTE_ADDR = SERVER_ADDR) chỉ còn cho `wp-cron.php` và loopback scrape của WP (`wp_scrape_key`); trước đây mở mọi request trùng IP. Dev local giờ cũng phải đăng nhập.
- Code: `inc/class-assets.php` (`Assets::needs_editor_media`), `inc/class-footer.php`, `inc/class-api.php`, `inc/modules/class-module.php` (`save_order`), `inc/class-authentication.php`.

### 4.15.1 – Vá bảo mật: xóa tệp đính kèm và upload chia nhỏ
- `attachment-delete` (26 module) chỉ xóa tệp đang thuộc đúng phần tử (khớp giá trị lưu ở khóa `file_id`/`fileN`/`images`...); không khớp trả 404, không xóa. Trước đây ai có quyền sửa 1 module có thể xóa vĩnh viễn tệp bất kỳ trong Media.
- Route update (27 module/family có xóa tệp) không còn nhận ID tệp tùy ý để vòng qua điều trên: `file_id`/`attachment_id` (chỉ vào qua `chunk_upload`) chỉ nhận khi bằng giá trị đang lưu hoặc rỗng; `images`/`fileN`/`contract` (chọn từ wp.media) giữ ID đang lưu, ID mới nhận khi là attachment hợp lệ (cho gắn cả tệp của người khác như trước). Nhánh xóa tệp khi bỏ chọn chỉ xóa ID đã lưu trong dữ liệu.
- Chính sách xóa: mọi chỗ xóa tệp (`attachment-delete`, thay/bỏ tệp ở route update, upload đè ở `chunk_upload`) đi qua `maybe_delete_attachment()`: chỉ xóa hẳn khỏi Media khi người dùng có `manage_options` hoặc chính là người tải tệp lên; tệp của người khác chỉ bị gỡ khỏi phần tử (ID bị bỏ khỏi dữ liệu, tệp còn trong Media) và route vẫn trả thành công như đã xóa. Module kiểu thẻ (`Card_Module`) không có thao tác xóa tệp nên không đổi.
- `chunk_upload` (24 module) gom về một hàm dùng chung: giới hạn `totalChunks` 1..2000 (mảnh 2MB), kiểm tra `chunkIndex`/`uploadId`, kiểm tra lưu mảnh, chỉ ghép khi đủ mọi mảnh, file ghép dùng tên tạm duy nhất (hết ghi đè khi 2 người tải file trùng tên). Tên file tạm là md5 của `u{ID người dùng}_{uploadId}` (mảnh của 2 người không trộn nhau, không vượt giới hạn độ dài tên file); thiếu mảnh hoặc ghép lỗi thì xóa mọi mảnh để chọn lại tệp tải lại từ đầu. JS và định dạng response giữ nguyên.
- Dọn mảnh/tệp ghép cũ hơn 24 giờ: ngoài Action Scheduler, thêm WP-Cron hằng ngày khi site không có Action Scheduler; có Action Scheduler thì gỡ lịch WP-Cron cũ, tắt theme thì gỡ lịch WP-Cron.
- Sửa lỗi có sẵn: `abi` chunk_upload dùng `$data` chưa khai báo (làm mất dữ liệu); `espec` xóa được ảnh (`images`).
- Code: `View_Module::attachment_in_item()`, `can_delete_attachment()`, `maybe_delete_attachment()`, `guard_item_attachments()`, `receive_chunk()`, `chunk_key()` trong `inc/modules/class-view-module.php`; `inc/class-scheduler.php`, `inc/class-theme.php`.

### 4.15.0 – HẠNG MỤC thêm 6 hạng mục (23 tất cả)
- Thêm 6 module kiểu thẻ giống các hạng mục sẵn có: **Giường ngủ** (`giuongngu`), **Tủ quần áo** (`tuquanao`),
  **Đảo** (`dao`), **Tủ lửng** (`tulung`), **Xông hơi** (`xonghoi`), **Mặt bằng** (`matbang`): post type `<slug>`,
  taxonomy `<slug>_cat`, quyền `read_<slug>s`/`edit_<slug>s`, option admin `<slug>_*`, template trang theo tên hạng mục,
  menu con trong menu admin "HẠNG MỤC". Xếp sau Camera, theo thứ tự danh sách.
- Nếu "Sắp xếp menu > Menu AI" đã chọn danh sách thì phải thêm 6 hạng mục này vào đó mới hiện ở header.
- Code: `Building_Items::build_slugs()` (`inc/class-building-items.php`).

### 4.14.0 – Sắp xếp menu: thêm Menu máy tính và Menu AI
- Theme Settings > "Sắp xếp menu" thêm 2 ô chọn nhiều: **Menu máy tính** (`menu_machines`, chọn trong MÁY 01..18) và
  **Menu AI** (`menu_items`, chọn trong HẠNG MỤC). Hai dòng menu thứ 4 và thứ 5 ở header chỉ hiện các mục đã chọn,
  đúng thứ tự đã chọn (giống 3 dòng menu_top/middle/bottom); bản offcanvas trên mobile tự theo.
- Để trống (chưa cấu hình) thì giữ như cũ: hiện tất cả theo thứ tự mặc định của nhóm, nên lên bản mới không mất menu.
- Đã cấu hình thì máy/hạng mục thêm sau này phải được thêm vào ô tương ứng mới hiện ở header.
- Code: `Header::ordered_group_slugs()` (`inc/class-header.php`), `framework-customizations/theme/options/menu-settings.php`.

### 4.13.1 – Menu ngang nhớ trạng thái thu/mở
- Menu ngang (`#nav-container-2`) nhớ trạng thái thu/mở giữa các trang (localStorage `hv_hmenu_collapsed`, cùng cách với cột
  "nhảy tới mục"). Lần đầu vào site vẫn mở. Bấm mục menu để chuyển trang thì thu menu và nhớ là thu; bấm nút thu/mở để đổi.
- Class `hmenu-collapsed` gắn lên `<html>` từ `<head>` (`inc/class-head.php`) nên trang mới không bị nhấp nháy; chiều cao
  header khi menu mở vẫn được đo đúng để mở lại. Thay cho cờ `sessionStorage` của 4.10.1. Menu điện thoại (offcanvas) không đổi.

### 4.13.0 – HẠNG MỤC thêm 10 hạng mục (17 tất cả)
- Thêm 10 module kiểu thẻ giống các hạng mục sẵn có: **Tủ trang trí** (`tutrangtri`), **Kệ tivi** (`ketivi`),
  **Cửa chính** (`cuachinh`), **Cửa nhôm kính** (`cuanhomkinh`), **Cửa thông phòng** (`cuathongphong`),
  **Bàn soạn** (`bansoan`), **Bàn ăn** (`banan`), **Lavabo** (`lavabo`), **Ánh sáng** (`anhsang`), **Camera** (`camera`):
  post type `<slug>`, taxonomy `<slug>_cat`, quyền `read_<slug>s`/`edit_<slug>s`, option admin `<slug>_*`,
  template trang theo tên hạng mục, menu con trong menu admin "HẠNG MỤC".
- Sắp lại thứ tự hạng mục (menu admin và dòng menu HẠNG MỤC ở header): Sofa, Tủ trang trí, Kệ tivi, Thang bộ, Thang máy,
  Cửa chính, Cửa nhôm kính, Cửa thông phòng, Tủ bếp, Bàn soạn, Bàn ăn, Lavabo, Trần nhà, Nền nhà, Diện tường, Ánh sáng, Camera.
  Dữ liệu của 7 hạng mục cũ giữ nguyên.
- Code: `Building_Items::build_slugs()` (`inc/class-building-items.php`).

### 4.10.1 – Menu ngang tự đóng khi chuyển trang
- Khi bấm một mục trong menu ngang (`#nav-container-2`) để chuyển trang, trang mới tải xong menu ở trạng thái đóng
  (cờ `hv_close_hmenu` trong `sessionStorage`; cũng xử lý trang khôi phục từ bfcache qua `pageshow`).
  Bỏ qua nút mở sub menu, link `#`, mở tab mới / Ctrl-Shift-click. Tải lại trang bình thường vẫn mở menu như cũ.
### 4.12.0 – Nhóm module HẠNG MỤC (Tủ bếp, Thang bộ, Thang máy, Sofa, Nền nhà, Trần nhà, Diện tường)
- Thêm 7 module kiểu thẻ giống MÁY 01: **Tủ bếp** (`tubep`), **Thang bộ** (`thangbo`), **Thang máy** (`thangmay`),
  **Sofa** (`sofa`), **Nền nhà** (`nennha`), **Trần nhà** (`trannha`), **Diện tường** (`dtuong`): post type `<slug>`,
  taxonomy `<slug>_cat`, quyền `read_<slug>s`/`edit_<slug>s`, option admin `<slug>_*`, template trang theo tên module.
  Admin gom vào 1 menu "HẠNG MỤC"; header thêm dòng menu thứ 5 (`#main-menu-5`, cả menu mobile).
- Phần dùng chung của nhóm MÁY tách thành lớp cha `Card_Group` (`inc/class-card-group.php`); `Machines` và
  `Building_Items` chỉ khai báo danh sách. Hành vi, dữ liệu và quyền của MÁY 01..18 giữ nguyên.
  `Header::machines_menu()` đổi thành `Header::card_group_menu($slugs)`.
- CSS `admin-machine.css`: ẩn ô "nhóm cha" khi thêm nhanh nhóm cho mọi taxonomy của các nhóm (trước chỉ `may*`).

### 4.11.0 – Module Cộng tác
- Thêm module **Cộng tác** (`collaboration`), giống hệt Hồ sơ thiết kế (`documents`): post type `collaboration`,
  taxonomy `collaboration_cat`, quyền `read_collaborations`/`edit_collaborations`, option admin `collaboration_*`,
  menu header "CỘNG TÁC" (menu con theo chủ đầu tư như Hồ sơ thiết kế), mục "CỘNG TÁC" trong cài đặt "Sắp xếp menu",
  template trang "Cộng tác".
- `documents` chuyển thành nhóm `modules/_shared/families/documents/` dùng chung với `collaboration`; CSS/JS thành mẫu
  `modules/_shared/{css,js}/documents-family.*`. Mọi tên dữ liệu (meta, REST `/theme-api/v1/<post type>/...`, class HTML)
  lấy theo post type, nên dữ liệu, REST và giao diện của `documents` giữ nguyên.
- `View_Module::shared_template()` thay thêm chuỗi `__POST_TYPE__` bằng post type của module.

### 4.10.0 – Module Kiến trúc full
- Thêm module **Kiến trúc full** (`fullarchitecture`), cấu trúc giống Kết cấu (`structure`), thuộc nhóm `dconstruction`:
  post type `fullarchitecture`, taxonomy `fullarchitecture_cat`, quyền `read_fullarchitectures`/`edit_fullarchitectures`,
  option admin `fullarchitecture_*`, menu header theo tiêu đề trang (menu con theo chủ đầu tư như Kết cấu),
  mục "KIẾN TRÚC FULL" trong cài đặt "Sắp xếp menu", template trang "Kiến trúc full".
  Slug không dùng `architecture` vì đã là module HSKT.

### 4.9.1 – Ô lọc mục lục cột trái (desktop)
- Cột "nhảy tới mục" cố định bên trái (`#ancho-fixed`) có ô **Lọc mục...** dính ở đầu cột: lọc `li` của
  `ul#ancho-list-fixed` không dấu, không phân biệt hoa thường, nhiều từ thì mục phải chứa đủ các từ (không cần đúng thứ tự).
  Enter = nhảy tới mục đầu tiên đang hiện, Esc = xóa từ khóa; không còn mục nào thì báo "Không có mục phù hợp".
  Ô tự ẩn khi trang không có mục. Số thứ tự mục giữ nguyên như khi chưa lọc.
- Ô lọc dropdown mobile (`#ancho-search`) dùng chung hàm `filterAnchoList()` nên cũng lọc được nhiều từ như trên.
- Code: `Template_Tags::ancho_fixed()`, `assets/js/main.js`, `assets/css/main.css`.

### 4.9.0 – Module Hồ sơ xin phép (HSXP)
- Thêm module **Hồ sơ xin phép** (`hsxp`), cấu trúc giống Kết cấu (`structure`), thuộc nhóm `dconstruction`:
  post type `hsxp`, taxonomy `hsxp_cat`, quyền `read_hsxps`/`edit_hsxps`, option admin `hsxp_*`,
  menu header theo tiêu đề trang (menu con theo chủ đầu tư như Kết cấu), mục "HSXP" trong cài đặt "Sắp xếp menu",
  template trang "Hồ sơ xin phép".

### 4.8.0 – Module ISO Kiến trúc, ISO Nội thất; đổi nhãn Quay → Tài liệu, 24K → Đồ rời
- Thêm 2 module **ISO Kiến trúc** (`isoarchitecture`) và **ISO Nội thất** (`isointerior`), cấu trúc giống Kết cấu (`structure`),
  thuộc nhóm `dconstruction`: post type `<slug>`, taxonomy `<slug>_cat`, quyền `read_<slug>s`/`edit_<slug>s`,
  option admin `<slug>_*`, menu header "ISO KIẾN TRÚC"/"ISO NỘI THẤT" (menu con theo chủ đầu tư như Kết cấu),
  template trang "ISO Kiến trúc"/"ISO Nội thất".
- Đổi nhãn hiển thị (slug, post type, taxonomy, quyền, khóa option, template file giữ nguyên):
  `filming` "Quay" → **"Tài liệu"**, `ts24k` "24K" → **"Đồ rời"** (nhãn post type/taxonomy trong admin, tên page template,
  tên mục trong cài đặt "Sắp xếp menu"). Tiêu đề trang (hiện trên menu header) đổi tay trong admin.

### 4.7.2 – MÁY: cột "Phân nhóm" và tiêu đề ảnh trong danh sách admin
- Danh sách bài của MÁY 01..18 (`edit.php?post_type=mayNN`): thêm cột **"Phân nhóm"** (taxonomy `mayNN_cat`,
  `show_admin_column`, bấm tên nhóm để lọc) giữa "Tiêu đề" và "Thời gian".
- Cột **"Ảnh"**: bài không có ảnh đại diện thì hiện "Tiêu đề ảnh thumbnail" (`_thumbnail_title`) như thẻ ngoài front-end.
- Code: `Machines::post_columns()`, `Machines::post_column_value()`; CSS `assets/css/admin-machine.css`.

### 4.7.1 – Sửa quyền trang danh sách MÁY trong admin
- Tài khoản chỉ có quyền 1 máy khác Máy 01 (vd `edit_may11s`) bị báo "không có quyền" ở `edit.php?post_type=may11`
  dù sửa từng bài được: menu cha "MÁY" cố định quyền `edit_may01s`, WordPress đổi slug menu cha sang menu con của
  người dùng nhưng giữ quyền đó, rồi `user_can_access_admin_page()` kiểm tra quyền menu cha. Nay menu cha lấy theo
  máy đầu tiên người dùng có quyền (`Machines::menu_machine()`), cả slug lẫn quyền.

### 4.7.0 – Nút nội dung áp dụng 1–5 cho mọi module
- Mọi module có nút "ÁP DỤNG" có thêm 5 nút **"1".."5"** giống Tiktok (81 module: 34 module thẻ + 47 module View/nhóm,
  trừ Đăng bài giữ 3 nút riêng; nhóm ảnh mconstruction/media/mexterior không có "ÁP DỤNG" nên không gắn). Xem mục
  "Nút nội dung áp dụng 1–5" ở trên.
- Card_Module: `contents` mặc định 5 (trước 0, chỉ Tiktok bật).
- Thành phần mới `inc/modules/class-applied-contents.php` + `assets/js/hv-applied.js`; phần dùng chung với Link tùy ý
  tách thành trait `inc/modules/trait-item-decorator.php` (Custom_Links giữ nguyên hành vi).
- CSS bố cục nút 1..5 chuyển từ `card.css` sang `main.css` dùng chung, thêm chừa chỗ cho nút Zalo.
- Sửa lỗi có sẵn ở `task`, `cpricing`: `.catch()` của `get_<slug>_info()` dùng `$body` không có trong hàm (ReferenceError,
  mất thông báo). Nay báo lỗi ở vùng thông báo form sửa nhanh nếu đang mở, ngược lại ghi `console.error`.

### 4.6.0 – Link tùy ý cho phần tử của mọi module
- Mọi phần tử của mọi module (85 module) có mục **Link** tùy ý (nhãn + url), thành phần chung
  `inc/modules/class-custom-links.php` (xem mục "Link tùy ý" ở trên). Không phải sửa từng module.
- Form sửa nhanh nhóm Kiến thức nghề / Nhóm: "Link dữ liệu" dùng `pb-3` để không dính phần bên dưới khi cuộn modal.
- Sửa Unyson trong theme cho WordPress 7.x: tiêu đề meta box không chèn được `<span>` (vd `addable-box` mất tiêu đề
  từng dòng), xem mục Unyson ở trên.

### 4.5.0 – Module Đăng bài
- Thêm module **Đăng bài** (`posting`) kiểu thẻ giống Tiktok, mỗi thẻ là 1 video cần đăng: post type `posting`,
  taxonomy `posting_cat`, quyền `read_postings`/`edit_postings`, menu header "ĐĂNG BÀI", template trang "Đăng bài".
  - 3 nút nội dung áp dụng **Tiktok / Facebook / Youtube** (thay "ÁP DỤNG", "1".."5"), form sửa nhanh có 3 tab tương ứng.
  - Form sửa nhanh bỏ "Số điện thoại", "Link nhóm zalo", "Link dữ liệu"; trang sửa trong admin chỉ còn box "Đề bài".
- Card_Module thêm cấu hình (mặc định giữ hành vi cũ, các module thẻ khác không đổi):
  `content_labels` (tên nút/tab nội dung áp dụng), `form_fields` (ô chữ trong form sửa nhanh; ô bỏ ra luôn lưu rỗng
  kể cả khi request tự gửi lên). `info-brief` chỉ hiện "Link dữ liệu" khi module có ô link (`urls`).
- Header: mục trong cài đặt "Sắp xếp menu" không có hàm `<slug>_menu()` thì bỏ qua (ghi log khi `WP_DEBUG`)
  thay vì lỗi fatal cả trang (vd rollback về code chưa có module).

### 4.4.0 – Tiktok: nút nội dung áp dụng 1–5
- Module **Tiktok** thêm 5 nút **"1".."5"** cạnh nút "ÁP DỤNG", hoạt động giống hệt: mỗi nút mở popover nội dung riêng
  (`_data` khóa `content1`..`content5`) kèm nút Copy; nút chỉ hiện khi có nội dung. Nhập trong form Sửa nhanh, tab "ÁP DỤNG", "1".."5".
- Khai báo bằng cấu hình `'contents' => 5` của Card_Module (mặc định 0), module thẻ khác bật được tương tự; các module khác không đổi.

### 4.3.0 – Nhóm module MÁY 01 – MÁY 18
- Thêm 18 module **MÁY 01..MÁY 18** (`may01`..`may18`) kiểu thẻ, cấu hình giống Bộ sưu tập (`collection`): post type `mayNN`,
  taxonomy `mayNN_cat`, quyền `read_mayNNs`/`edit_mayNNs`, option admin `mayNN_*`, template trang "Máy NN".
- Toàn bộ sinh từ `inc/class-machines.php` + `modules/may/module.php`; Registry nhận module.php trả về mảng module.
- Header thêm dòng menu thứ 4 chứa link các trang MÁY (cả menu mobile).
- Admin: 1 menu "MÁY" (mỗi máy: danh sách + nhóm) thay vì 36 menu cấp 1; ô "Tiêu đề ảnh thumbnail" có nonce.

### 4.2.0 – Module Bộ sưu tập
- Thêm module **Bộ sưu tập** (`collection`) kiểu thẻ, cấu hình giống Concept (`idea`): post type `collection`,
  taxonomy `collection_cat`, quyền `read_collections`/`edit_collections`, option admin `collection_*`,
  menu header "BỘ SƯU TẬP", template trang "Bộ sưu tập".

### 4.1.0 – Module Chuyên gia
- Thêm module **Chuyên gia** (`expert`): post type `expert`, taxonomy `expert_cat`, quyền `read_experts`/`edit_experts`,
  option admin `expert_*`, menu header "CHUYÊN GIA", template trang "Chuyên gia".
- `design` (Quy cách hồ sơ) chuyển thành nhóm `modules/_shared/families/design/` dùng chung với `expert`;
  JS thành mẫu `modules/_shared/js/design-family.js`. Giao diện và REST của `design` giữ nguyên.

### 4.0.0 – Tái cấu trúc theo module
- Unyson đóng gói trong theme; mỗi chức năng là 1 module (`modules/`), trang chỉ cần chọn template.
- Bỏ 49 file page template ở thư mục gốc và 64 shortcode Unyson của chức năng; Shortcode_Module đổi tên View_Module.
- Gộp code chép lặp: 15 module kiểu thẻ dùng Card_Module, 14 module dùng 5 lớp nhóm, CSS/JS mẫu chung,
  helper REST (`route()`, `arg_id()`...), helper JS `HV.parseResponse/showError` (`assets/js/hv-api.js`).
- Sửa tiền tố option chép nhầm (migration v1), connection đọc file1..5, các lỗi biến chưa khai báo,
  nút Copy ở facebook/google/tiktok/website, lỗi JS khi đẩy đầu/cuối thất bại, CSS `.fileremove.hide`.

### 3.9.8 – Tối ưu bảo mật & hiệu năng
Xem Pull Request "Tối ưu bảo mật và hiệu năng (v3.9.8)" trên GitHub để biết chi tiết từng thay đổi.
