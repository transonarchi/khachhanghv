---
name: quy-uoc-module-khachhanghv
description: Quy ước module của theme WordPress khachhanghv (cấu trúc, kiểu module, đặt tên slug/post type/quyền/option, bảo mật, tăng version style.css và changelog README). Đọc trước khi thiết kế, sửa hoặc review bất kỳ module nào.
---

# Quy ước module khachhanghv

`README.md` ở gốc repo là nguồn chuẩn. Skill này tóm tắt các quy ước phải theo; khi hai chỗ khác nhau, tin README và code.

## 1. Cấu trúc

| Đường dẫn | Vai trò |
|---|---|
| `inc/modules/class-module.php` | `Module` (abstract): quyền, helper REST `route()`/`arg_id()`/`arg_ids()`/`arg_direction()`, `render_page()` |
| `inc/modules/class-card-module.php` + `modules/_card/` | `Card_Module`: lưới thẻ, khác nhau chỉ bằng cấu hình |
| `inc/modules/class-view-module.php` | `View_Module`: lớp cha module vẽ bằng `views/view.php`, nạp CSS/JS theo khóa `assets`, hàm dùng chung (sort, toggle, modal...) |
| `inc/modules/class-registry.php` | Tự nạp `modules/*/module.php`, khai báo page template ảo `<slug>.php` |
| `modules/_shared/families/<nhóm>/` | Lớp + view dùng chung cho nhóm module chép y nhau (dconstruction, mconstruction, knowledge, business, bidfurniture, design) |
| `modules/_shared/css`, `modules/_shared/js` | CSS/JS mẫu, chuỗi `__SLUG__` được thay bằng slug |
| `inc/modules/class-custom-links.php`, `class-applied-contents.php` | Link tùy ý và nút "1".."5" gắn bằng hook cho mọi module, module mới tự có |
| `inc/class-custom-types.php` | Đăng ký mọi post type + taxonomy |
| `inc/class-header.php` | Menu header: `Header::menu_html()` dựng mọi mục từ bảng `Type_Catalog::MENUS` + `CONTEXTS` (không còn hàm `<slug>_menu()`) |
| `inc/admin/` | Post type dùng lớp chung `Admin_Post_Types` (bảng `Type_Catalog::POST_TYPES`), taxonomy dùng `Admin_Taxonomies`; file riêng chỉ cho code riêng (khóa `extra`) |
| `inc/class-type-catalog.php` | Bảng khai báo `Type_Catalog::TAXONOMIES` (mỗi taxonomy 1 dòng: kind, nhãn cột, CSS) cho admin taxonomy; `POST_TYPES` (mỗi post type 1 dòng: CSS, meta box gỡ, cột, lọc nhóm, sắp xếp, code riêng `extra`; do `Admin_Post_Types` lo, kể cả ô "Tiêu đề ảnh thumbnail"); `MENUS` (mỗi mục menu header 1 dòng: nhãn, ngữ cảnh `ctx`; quyền xem luôn là `read_<slug>s`/`edit_<slug>s`; thứ tự = thứ tự Sắp xếp menu) và `CONTEXTS` (17 taxonomy ngữ cảnh: biến toàn cục, tham số URL) |
| `framework-customizations/theme/options/` | Option Unyson: `posts/<slug>.php`, `menu-settings.php` |
| `inc/class-machines.php` + `modules/may/` | MÁY 01..18 sinh bằng vòng lặp, thêm máy = tăng `Machines::COUNT` |
| `inc/class-migrations.php` | Migration một lần, option `hv_db_version` |

## 2. Ba kiểu module
Mở `modules/<slug>/module.php`:
- `return new \HomeViet\Modules\Card_Module('<slug>', [...])` → **kiểu thẻ**. Sửa chung ở `class-card-module.php` + `modules/_card/`
  (ảnh hưởng mọi module thẻ và MÁY 01..18). Khác biệt riêng khai báo bằng cấu hình: `urls`, `url_labels`, `files`, `procs`,
  `contents`, `content_labels`, `form_fields`, `info_view`, `modal_dialog`, `editor_height`...
- `return new HV_<Nhóm>_Family_Module('<slug>', [...])` → **thuộc nhóm**. Sửa ở `modules/_shared/families/<nhóm>/` (ảnh hưởng cả nhóm).
  Chỉ một module cần khác thì tách: chép lớp + view về `modules/<slug>/` rồi sửa riêng.
- Còn lại → **View module riêng**: `module.php`, `class-<slug>-module.php` (lớp `HV_<Slug>_Module`), `views/view.php`, `static/`.

Ưu tiên tái dùng: module mới giống module cũ thì dùng Card_Module hoặc family, **không chép** thêm một bản ~2.000 dòng.
Có từ 2 module chép y nhau thì đề xuất gom thành family.

## 3. Đặt tên
Với slug `abc` (chữ thường, không dấu, không gạch; kiểm tra chưa bị dùng, vd `architecture` đã là HSKT):

| Thứ | Tên |
|---|---|
| Post type | `abc` |
| Taxonomy | `abc_cat` (`hierarchical`, quyền term đều là `edit_abcs`) |
| capability_type | `['abc','abcs']`, `map_meta_cap => true` |
| Quyền | `read_abcs`, `edit_abcs` (cấp qua giao diện phân quyền, role `manager`) |
| Option admin | khóa `abc_*` trong `framework-customizations/theme/options/posts/abc.php` (box khóa `abc`, tiêu đề "Thông mặc định") |
| Page template | `abc.php` (ảo, tên hiển thị = `title` trong `module.php`) |
| Menu header | 1 dòng `'abc' => [ 'label' => 'TÊN IN HOA' ]` trong `Type_Catalog::MENUS` (menu-settings.php tự lấy nhãn từ đó; không còn hàm `abc_menu()`) |
| Admin | post type `abc` khai báo 1 dòng trong `Type_Catalog::POST_TYPES`, taxonomy `abc_cat` 1 dòng trong `Type_Catalog::TAXONOMIES` (không còn `class-admin-abc.php`); chỉ code riêng thật mới có file `inc/admin/class-admin-<tên>.php` |
| CSS admin | `assets/css/admin-abc.css` (khi dòng bảng có `'css' => true`), `assets/css/manage-abc_cat.css` |
| REST | `theme-api/v1/abc/*`, khai báo bằng `$this->route()` |
| Meta trạng thái | `_abc_removed`, `_abc_hide` |

**Không đổi** slug, post type, taxonomy, quyền, khóa option, tên template đang dùng: dữ liệu thật phụ thuộc vào chúng.
Muốn đổi tên hiển thị thì chỉ đổi nhãn (xem changelog 4.8.0: Quay → Tài liệu).

## 4. Bảo mật WordPress (bắt buộc với code mới)
- REST: luôn qua `$this->route()` (mặc định `permission_callback` = `Module::check_permission()`: `manage_options` hoặc `cap_edit`).
  Tham số dùng `arg_id()`/`arg_ids()` hoặc có `validate_callback` + `sanitize_callback`.
- Lưu từ form admin: nonce + `current_user_can('edit_<slug>', $post_id)`. Ô `thumbnail_title` do `Admin_Post_Types` lo
  (nonce `<slug>_thumbnail_title_nonce`, action `<slug>_thumbnail_title`, hoặc nonce lõi `update-post_<ID>` cho tab cũ); post type mới chỉ cần thêm 1 dòng vào `Type_Catalog::POST_TYPES`.
- Hàm lưu riêng của module (khóa `extra`, đọc `$_POST['fw_options'][...]`): kiểm nonce bằng `Admin_Post_Types::verify_nonce( $slug, $post_id )` + `current_user_can`, rồi `wp_unslash` + `sanitize_*`; lưu bằng `update_post_meta( ..., wp_slash( $giá_trị ) )` (hàm này tự unslash, đừng unslash 2 lần). AJAX admin: `check_ajax_referer` + `current_user_can`, nonce đưa vào JS bằng `wp_localize_script`.
- Xuất: `esc_html`, `esc_attr`, `esc_url`, `absint`; nội dung trong `<textarea>` dùng `esc_textarea` (không dùng `esc_attr`); HTML soạn thảo lọc `wp_kses_post`. SQL: `$wpdb->prepare`.
- File PHP mới bắt đầu bằng `if ( ! defined( 'ABSPATH' ) ) { exit; }` (option Unyson: `if ( ! defined( 'FW' ) ) { die( 'Forbidden' ); }`).
- Không commit `vendor/`, `private/`, khóa service account.

## 5. Dữ liệu
- Module theo ngữ cảnh (`sub_term_global`, vd `current_client`) lưu dữ liệu sửa nhanh ở **term meta** của term ngữ cảnh,
  dạng `[post_id => ...]`; module khác lưu post meta.
- Đổi cấu trúc dữ liệu đã có: viết `migration_N()` trong `inc/class-migrations.php`, tăng `DB_VERSION`, chạy lặp lại vẫn an toàn,
  giữ khóa cũ để khôi phục.

## 6. Phiên bản và changelog (mọi PR sửa theme)
1. Tăng `Version:` trong `style.css` (dòng 6): module/tính năng mới tăng MINOR (`4.10.0` → `4.11.0`), sửa lỗi/chỉnh nhỏ tăng PATCH.
2. Thêm mục mới **trên cùng** mục "## Lịch sử thay đổi" của `README.md`:
   ```
   ### 4.11.0 – <Tên thay đổi>
   - <Mô tả bằng tiếng Việt: post type, taxonomy, quyền, option, menu, template trang...>
   - Code: `<file/hàm chính>`.
   ```
3. Thay đổi làm phần kiến trúc README sai đi (danh sách nhóm family, cấu hình mới, thành phần chung mới) thì sửa luôn phần đó.
4. Commit/PR tiêu đề tiếng Việt kèm version, vd `Thêm module Kiến trúc full giống Kết cấu (v4.10.0)`.

## 7. Kiểm tra trước khi mở PR
Repo chưa có test/CI. Tối thiểu: `php -l` mọi file PHP đã sửa, `node --check` mọi file JS đã sửa, `grep -rn "<slug>"` để chắc đủ chỗ.
Ghi rõ trong PR điều gì chưa chạy thử trên WordPress thật.
