# Sporty Kit

Ứng dụng đặt may áo đồng phục thể thao theo đội: khách chọn mẫu, đặt hàng, nhập danh sách thành viên (tên, số áo, size) và theo dõi đơn qua link riêng. Nhân viên quản lý đơn hàng, thanh toán, mẫu, chất liệu và bảng giá trong trang quản trị.

## Công nghệ

- **Backend:** Laravel 13, PHP 8.4+
- **Frontend:** Inertia v3 + Vue 3, Tailwind CSS 4, Vite+, Wayfinder
- **Trang quản trị:** Filament 5 (đường dẫn `/admin`)
- **Phân quyền:** spatie/laravel-permission (`super_admin`, `manager`, `staff`)
- **Cơ sở dữ liệu:** SQLite (mặc định)
- **Kiểm thử:** Pest, PHPStan (Larastan), Pint

## Yêu cầu

- PHP **>= 8.4** (bản lock hiện tại không cài được trên PHP 8.3), kèm extension `pdo_sqlite`, `sqlite3`, `mbstring`, `intl`
- Composer 2
- Node.js (bản LTS mới) và npm

Kiểm tra nhanh:

```bash
php -v
php -m | grep -i sqlite
```

## Cài đặt

```bash
git clone <repo-url> sporty-kit
cd sporty-kit

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate --seed

npm install
npm run build
```

> **Lưu ý:** File `database/database.sqlite` và `.env` không được commit, nên máy mới **bắt buộc** phải tạo lại như trên. Session, cache và queue đều lưu trong database, nên thiếu file DB hoặc chưa migrate là ứng dụng sẽ lỗi ngay.
>
> `composer setup` cũng làm được phần lớn các bước trên, nhưng **không** tạo file SQLite và **không** seed dữ liệu.

### Dữ liệu mẫu

`php artisan migrate --seed` sẽ tạo:

- Các vai trò và quyền
- Tài khoản quản trị: `test@example.com` / `password` (vai trò `super_admin`)
- Môn thể thao, mẫu áo, chất liệu và bảng giá

Muốn làm lại dữ liệu từ đầu:

```bash
php artisan migrate:fresh --seed
```

### Tạo tài khoản quản trị

```bash
php artisan app:make-admin admin@example.com --name="Quản trị"
```

Lệnh này tạo tài khoản (nếu chưa có, sẽ hỏi mật khẩu) và gán vai trò `super_admin`.

## Chạy ứng dụng

```bash
composer run dev
```

Lệnh này chạy cùng lúc các tiến trình cần cho môi trường dev (server PHP, Vite, ...). Sau đó mở:

- Trang khách hàng: http://localhost:8000
- Trang quản trị: http://localhost:8000/admin

## Kiểm tra mã nguồn

| Lệnh | Mô tả |
| --- | --- |
| `php artisan test` | Chạy test (Pest) |
| `composer test` | Pint (check) + PHPStan + test |
| `composer lint` | Tự format code PHP bằng Pint |
| `npm run check` | Lint/format frontend |
| `npm run types:check` | Kiểm tra kiểu TypeScript cho Vue |
| `composer ci:check` | Chạy toàn bộ kiểm tra như CI |

## Xử lý lỗi thường gặp

| Lỗi | Cách xử lý |
| --- | --- |
| `composer install` báo không khớp phiên bản PHP | Nâng PHP lên 8.4 trở lên |
| `could not find driver` | Cài extension SQLite cho PHP (vd. `sudo apt install php8.4-sqlite3`) |
| `Database file at path ... does not exist` | `touch database/database.sqlite` rồi `php artisan migrate --seed` |
| `no such table: sessions` / `cache` | Chưa migrate: `php artisan migrate` |
| `No application encryption key has been specified` | `php artisan key:generate` |
| `Unable to locate file in Vite manifest` | `npm run build` hoặc chạy `composer run dev` |
| Không import được `@/routes` / `@/actions` | Các file Wayfinder được sinh khi build, chạy `npm run build` (PHP phải chạy được) |
| Đăng nhập `/admin` bị từ chối | Tài khoản chưa có vai trò, dùng `php artisan app:make-admin <email>` |
