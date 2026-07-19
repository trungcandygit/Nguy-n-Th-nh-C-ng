# Website Quản lý Sinh viên (PHP + MySQL)

Website quản lý sinh viên với 2 phân hệ:

- **Sinh viên**: đăng nhập bằng Mã sinh viên, tra cứu bảng điểm (chỉ xem — read only), có bộ lọc tìm theo tên môn học, tự động tính điểm tổng kết (chuyên cần 10% + giữa kỳ 20% + cuối kỳ 70%).
- **Quản trị viên (Admin)**: đăng nhập riêng, quản lý hồ sơ sinh viên (Thêm/Sửa/Xóa) và cập nhật điểm theo từng môn học.

Toàn bộ mã nguồn dùng PHP thuần (PDO + MySQLi driver) và MySQL/MariaDB, không phụ thuộc framework, đúng theo đề tài báo cáo thực tập gốc — không cần tạo CSDL mới, chỉ cần import file `database/qlsv_db.sql` có sẵn.

## Yêu cầu hệ thống

- PHP >= 8.0 (đã bật extension `pdo_mysql`)
- MySQL hoặc MariaDB >= 10.4
- Terminal / Command line (Windows: PowerShell hoặc CMD; macOS/Linux: Terminal)

Có thể dùng PHP built-in server (không cần cài Apache/XAMPP) hoặc dùng XAMPP như trong báo cáo gốc — cả hai cách đều được hướng dẫn bên dưới.

## 1. Cài đặt cơ sở dữ liệu (bằng terminal)

Mở terminal, đăng nhập MySQL và nạp file `database/qlsv_db.sql` (file này tự tạo database `qlsv_db`, các bảng và dữ liệu mẫu — không cần tạo database thủ công trước):

```bash
mysql -u root -p < database/qlsv_db.sql
```

Nếu MySQL root không có mật khẩu (mặc định của XAMPP), bỏ `-p`:

```bash
mysql -u root < database/qlsv_db.sql
```

Kiểm tra đã import thành công:

```bash
mysql -u root -p -e "USE qlsv_db; SHOW TABLES;"
```

### Tài khoản có sẵn sau khi import

| Vai trò | Tài khoản đăng nhập | Mật khẩu |
|---|---|---|
| Quản trị viên (Admin) | `admin` | `admin123` |
| Sinh viên | `K23DTCN494` | `sv123456` |
| Sinh viên (mẫu thêm) | `K23DTCN495`, `K23DTCN496` | `sv123456` |

## 2. Cấu hình kết nối CSDL

Mặc định ứng dụng kết nối tới `localhost`, user `root`, mật khẩu rỗng, database `qlsv_db` (giống cấu hình mặc định của XAMPP). Nếu môi trường của bạn khác, có 2 cách:

**Cách A — sửa trực tiếp file** `config/database.php`:

```php
define('DB_HOST', getenv('QLSV_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('QLSV_DB_NAME') ?: 'qlsv_db');
define('DB_USER', getenv('QLSV_DB_USER') ?: 'root');
define('DB_PASS', getenv('QLSV_DB_PASS') ?: '');
```

**Cách B — dùng biến môi trường** (không cần sửa code), ví dụ trên Linux/macOS:

```bash
export QLSV_DB_HOST=localhost
export QLSV_DB_NAME=qlsv_db
export QLSV_DB_USER=root
export QLSV_DB_PASS=""
```

## 3. Chạy website bằng terminal

### Cách nhanh nhất: dùng PHP built-in server (không cần cài Apache)

Tại thư mục gốc dự án, chạy:

```bash
php -S localhost:8000
```

Sau đó mở trình duyệt truy cập: **http://localhost:8000**

### Cách theo báo cáo gốc: dùng XAMPP

1. Cài XAMPP từ https://www.apachefriends.org
2. Sao chép toàn bộ thư mục dự án vào `htdocs` (Windows: `C:\xampp\htdocs\quanlysinhvien`)
3. Mở XAMPP Control Panel (hoặc chạy bằng terminal, xem bên dưới), khởi động **Apache** và **MySQL**
4. Import CSDL như Bước 1 ở trên (dùng phpMyAdmin tại http://localhost/phpmyadmin hoặc lệnh `mysql` trong terminal đều được)
5. Truy cập: **http://localhost/quanlysinhvien**

Khởi động XAMPP bằng terminal (Linux):

```bash
sudo /opt/lampp/lampp start
```

## 4. Đăng nhập và sử dụng

- Trang chủ: chọn khu vực **Sinh viên** hoặc **Quản trị viên**
- Sinh viên đăng nhập bằng Mã sinh viên (vd: `K23DTCN494`) / mật khẩu `sv123456` → xem hồ sơ, tra cứu bảng điểm
- Admin đăng nhập bằng `admin` / `admin123` → quản lý danh sách sinh viên (thêm/sửa/xóa) và cập nhật điểm theo môn học

## Cấu trúc dự án

```
├── index.php                 Trang chủ, chọn vai trò đăng nhập
├── config/database.php       Cấu hình kết nối PDO tới MySQL
├── includes/                 Session, xác thực, hàm dùng chung (tính điểm, CSRF...)
├── assets/css/style.css      Giao diện dùng chung
├── student/                  Phân hệ Sinh viên (login, dashboard, xem điểm)
├── admin/                    Phân hệ Quản trị (login, quản lý SV, cập nhật điểm)
└── database/qlsv_db.sql      Cấu trúc bảng + dữ liệu mẫu (import 1 lần)
```

## Bảo mật đã áp dụng

- Mật khẩu lưu trữ bằng `password_hash()` (bcrypt), không lưu plaintext
- Toàn bộ truy vấn dùng Prepared Statements (PDO) → chống SQL Injection
- Dữ liệu hiển thị ra HTML đều được `htmlspecialchars()` → chống XSS
- Mọi trang trong `admin/` và `student/` đều kiểm tra session, truy cập trực tiếp URL khi chưa đăng nhập sẽ tự động chuyển về trang Login
- Các form thay đổi dữ liệu (thêm/sửa/xóa sinh viên, cập nhật điểm) đều có CSRF token
- Điểm số được kiểm tra hợp lệ ở backend (0–10), không tin dữ liệu từ client
