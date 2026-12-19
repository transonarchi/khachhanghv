---
name: tao-module-moi
description: Checklist thêm một module mới vào theme khachhanghv (post type, taxonomy, admin, option, menu header, sắp xếp menu, module.php, version, README), lấy từ các commit thêm module thật. Dùng khi tạo module mới hoặc review PR thêm module.
---

# Tạo module mới cho khachhanghv

Đọc skill `quy-uoc-module-khachhanghv` trước. Ví dụ dưới dùng slug `abc`, tên hiển thị "Abc", tên menu "ABC".

## Bước 0. Chọn module mẫu
Tìm module có sẵn giống nhất và xem commit thêm nó để chép đúng phong cách:
(Các commit mẫu có file `inc/admin/class-admin-<slug>.php` và `class-admin-<slug>_cat.php`: từ 4.26.0 bỏ qua hai file đó, chỉ thêm dòng vào `Type_Catalog::POST_TYPES` / `TAXONOMIES`.)

| Kiểu | Module mẫu | Commit tham khảo |
|---|---|---|
| Nhóm `dconstruction` (giống Kết cấu, menu con theo chủ đầu tư) | `fullarchitecture`, `hsxp` | `git show b278af1`, `git show 80cfe41` |
| Card_Module dạng brief (giống Concept) | `collection` | `git show 641a1af` |
| Card_Module có cấu hình riêng | `posting` | `git show 09a69b7` |

Kiểm tra slug chưa dùng: `grep -rn "'abc'" inc modules framework-customizations`.
Module giống hệt một module cũ mà chưa có family thì báo Kiến trúc sư trước (nên gom thành family thay vì chép).

## Checklist file (theo các commit thật, 12–14 file)

- [ ] **1. `inc/class-custom-types.php`**: `register_post_type('abc', ...)` (đủ `labels` tiếng Việt, `publicly_queryable => false`,
      `exclude_from_search => true`, `rewrite => false`, `capability_type => ['abc','abcs']`, `map_meta_cap => true`,
      `supports => ['title','thumbnail']`), đặt ngay sau post type của module mẫu.
      Và `register_taxonomy('abc_cat', 'abc', ...)` với `capabilities` `manage_terms/edit_terms/delete_terms/assign_terms` = `edit_abcs`,
      `public => false`, `show_admin_column => true`, `rewrite => false`.
- [ ] **2. `inc/class-type-catalog.php`**: thêm 1 dòng vào `POST_TYPES` cho `abc` (cạnh module mẫu): `'abc' => [ 'css' => true ],`. Không còn file
      `class-admin-abc.php`: meta box `slugdiv`/`pageparentdiv`, tắt lọc tháng, ô "Tiêu đề ảnh thumbnail" (nonce `<slug>_thumbnail_title_nonce`) do `Admin_Post_Types` lo.
      Điểm khác khai báo bằng khóa (xem chú thích bảng): `css` (nạp `admin-abc.css`), `no_parent_box`, `boxes` (gỡ thêm box taxonomy ngữ cảnh,
      vd `[ 'tagsdiv-version' => 'side' ]`), `columns` (`thumbnail_title`/`note`/`zalo`/`dates`), `unset_date`, `cat_filter`, `admin_order`, `extra`.
      Chọn theo module mẫu giống nhất: xem dòng của module mẫu trong bảng. Code riêng thật (chống trùng...) thì thêm file `inc/admin/class-admin-<tên>.php` + khóa `extra`.
- [ ] **3. `inc/class-type-catalog.php`**: thêm 1 dòng vào `TAXONOMIES` cho `abc_cat` (cạnh module mẫu), cùng `kind` với nhóm của module mẫu
      (`count` cho Card_Module/family dconstruction; `named` + `name` cho module View có nhóm). Không còn file `class-admin-abc_cat.php`;
      cột, slug tự động và CSS `manage-abc_cat.css` do `Admin_Taxonomies` lo.
- [ ] **4.** (đã bỏ) `inc/admin/class-admin.php` không còn phải sửa: không có lớp admin riêng cho post type để nạp.
- [ ] **5. `assets/css/admin-abc.css`** (mới, chỉ khi dòng bảng có `'css' => true`): `#newabc_cat_parent { display: none; }`.
- [ ] **6. `assets/css/manage-abc_cat.css`** (mới): ẩn ô mô tả/slug/parent của màn hình nhóm, chép từ mẫu.
      Nếu `kind` là `named` hoặc `phone`: tạo thêm `assets/js/manage-abc_cat.js` (chép từ mẫu), vì `Admin_Taxonomies` tự nạp file này (thiếu là 404 như lỗi A1).
- [ ] **7. `framework-customizations/theme/options/posts/abc.php`** (mới): option Unyson, box khóa `abc`, mọi khóa `abc_*`.
      Chú ý không chép nhầm tiền tố của module mẫu (từng phải sửa bằng migration v1).
- [ ] **8. `inc/class-type-catalog.php`**: thêm 1 dòng vào `MENUS` (cạnh module cùng nhóm; thứ tự trong bảng = thứ tự lựa chọn ở Sắp xếp menu):
      menu 1 link như `collection`: `'abc' => [ 'label' => 'ABC' ],`;
      family dconstruction (menu con theo chủ đầu tư, có nút đẩy term): `'abc' => [ 'label' => 'ABC', 'ctx' => 'passwords' ],`;
      module theo ngữ cảnh khác thì `ctx` là taxonomy ngữ cảnh có sẵn trong `CONTEXTS` (vd `'ctx' => 'version'`). Ngữ cảnh mới (hiếm) thì thêm 1 dòng `CONTEXTS`
      (`global`, `param`) và cả biến toàn cục + tham số URL trong `Setup::wp_loaded()` (chưa dùng chung bảng).
      Quyền xem menu mặc định `read_abcs || edit_abcs` (khóa `cap_base` chỉ dùng khi phải kiểm quyền module khác). Không còn viết hàm `abc_menu()` trong `Header`.
- [ ] **9.** (đã bỏ) `framework-customizations/theme/options/menu-settings.php` không còn phải sửa: danh sách lựa chọn tự lấy nhãn từ `Type_Catalog::MENUS`.
- [ ] **10. `modules/abc/module.php`** (mới):
      ```php
      <?php
      /**
       * Module "Abc" - <giống module nào>, <logic nằm ở đâu>.
       * Trang: chọn page template "Abc" (abc.php, template ảo do Registry khai báo).
       */
      if ( ! defined( 'ABSPATH' ) ) {
      	exit;
      }
      return new \HomeViet\Modules\Card_Module( 'abc', [ 'title' => 'Abc' /* , cấu hình riêng */ ] );
      ```
      Module family: `require_once THEME_DIR . '/modules/_shared/families/<nhóm>/class-<nhóm>-family.php';` rồi
      `return new HV_<Nhóm>_Family_Module( 'abc', [ 'title', 'template_file', 'assets' => [...], 'sub_term_global' ] );` chép khối `assets` từ mẫu.
- [ ] **11. `inc/unyson/class-unyson.php`** (Card_Module và module lưu trạng thái ở post meta): thêm
      `$meta_blacklist[] = "_abc_removed";` và `"_abc_hide"`. Family dconstruction lưu ở term meta nên không cần.
- [ ] **12. `style.css`**: tăng `Version:` MINOR.
- [ ] **13. `README.md`**: mục changelog mới trên cùng; nếu module vào family thì thêm slug vào danh sách nhóm trong mục "Kiến trúc module"
      (vd `dconstruction (..., hsxp, fullarchitecture)`); module thẻ thì cập nhật danh sách/số lượng module thẻ.
- [ ] **14. Chỉ khi cần**: cấu hình mới cho `Card_Module` (sửa `class-card-module.php` + `modules/_card/views/`, giữ mặc định cũ để
      module khác không đổi); module View riêng thì thêm `class-abc-module.php`, `views/view.php`, `static/css`, `static/js`.

Không cần sửa: page template ở gốc theme (Registry tự khai báo), shortcode, giao diện phân quyền (cấp `read_abcs`/`edit_abcs` qua UI sẵn có),
Link tùy ý và nút 1..5 (tự gắn bằng hook; tắt bằng `'applied_contents' => false`).

## Kiểm tra
```bash
php -l inc/class-custom-types.php inc/class-header.php inc/class-type-catalog.php \
  inc/admin/class-admin-post-types.php modules/abc/module.php framework-customizations/theme/options/posts/abc.php \
  framework-customizations/theme/options/menu-settings.php
grep -rln "abc" inc modules framework-customizations assets/css style.css README.md   # đủ các file trong checklist
grep -n "<slug_mẫu>" <các file mới>                                                     # không còn sót slug của module mẫu
```

## Sau khi merge (người dùng làm trên site)
Tạo trang, chọn template "Abc"; bật mục "ABC" trong cài đặt "Sắp xếp menu"; cấp quyền `read_abcs`/`edit_abcs` cho người cần dùng.
Ghi các bước này vào mô tả PR.
