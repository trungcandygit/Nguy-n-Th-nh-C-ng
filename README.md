# 🎓 Website Quản lý Sinh viên (PHP + MySQL)

Website quản lý sinh viên với 2 phân hệ chính:

- **Sinh viên**: đăng nhập bằng Mã sinh viên, xem hồ sơ cá nhân và tra cứu bảng điểm — có thống kê điểm trung bình tích lũy (GPA hệ 10 tính theo tín chỉ), tổng số tín chỉ, số môn đạt/chưa đạt, và bộ lọc tìm theo tên môn học. Chỉ có quyền xem (read-only), không thể can thiệp dữ liệu.
- **Quản trị viên (Admin)**: đăng nhập riêng, quản lý hồ sơ sinh viên (Thêm/Sửa/Xóa, lọc theo lớp, phân trang) và cập nhật điểm theo từng môn học (chọn môn + lọc theo lớp, xem điểm tổng kết dự kiến ngay khi nhập nhờ tính toán trực tiếp trên trình duyệt, kiểm tra hợp lệ 0–10 ở cả giao diện lẫn máy chủ).

Toàn bộ mã nguồn dùng PHP thuần (PDO, prepared statements) và MySQL/MariaDB, không phụ thuộc framework hay XAMPP — chỉ cần PHP và MySQL cài trực tiếp trên máy, chạy hoàn toàn bằng terminal.

Hướng dẫn bên dưới áp dụng cho cả **Windows** và **macOS**, thực hiện từ đầu đến cuối bằng terminal (PowerShell trên Windows, Terminal trên macOS).

## Yêu cầu

- [Git](https://git-scm.com/)
- PHP >= 8.0 (có extension `pdo_mysql`)
- MySQL hoặc MariaDB Server >= 8.0 / 10.4

## Bước 1 — Tải mã nguồn về máy (git clone)

Mở terminal, di chuyển tới thư mục bạn muốn chứa dự án, rồi chạy:

```bash
git clone -b claude/refactor-project-4if5rx https://github.com/trungcandygit/Nguy-n-Th-nh-C-ng.git
cd Nguy-n-Th-nh-C-ng
```

Lệnh trên tải toàn bộ mã nguồn về thư mục `Nguy-n-Th-nh-C-ng` và mở đúng nhánh chứa dự án.

## Bước 2 — Cài đặt PHP và MySQL bằng terminal (không cần XAMPP)

### macOS — dùng Homebrew

Nếu máy chưa có [Homebrew](https://brew.sh), cài đặt trước (chạy trong Terminal):

```bash
/bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"
```

Sau đó cài PHP và MySQL:

```bash
brew install php mysql
brew services start mysql
```

Kiểm tra đã cài thành công:

```bash
php -v
mysql --version
```

### Windows — dùng Chocolatey (PowerShell)

Mở **PowerShell với quyền Administrator**. Nếu máy chưa có [Chocolatey](https://chocolatey.org), cài đặt trước:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force
[System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072
iex ((New-Object System.Net.WebClient).DownloadString('https://community.chocolatey.org/install.ps1'))
```

Đóng và mở lại PowerShell (để nạp lại PATH), sau đó cài PHP và MySQL:

```powershell
choco install php mysql -y
```

Khởi động dịch vụ MySQL (tên dịch vụ có thể khác nhau tùy phiên bản, kiểm tra bằng lệnh đầu tiên):

```powershell
Get-Service *mysql*
Start-Service MySQL          # thay MySQL bằng tên dịch vụ thực tế nếu khác
```

Kiểm tra đã cài thành công (mở terminal mới nếu lệnh chưa được nhận diện):

```powershell
php -v
mysql --version
```

> 💡 Nếu bạn dùng [winget](https://learn.microsoft.com/windows/package-manager/) thay vì Chocolatey, có thể tìm gói tương ứng bằng `winget search php` và `winget search mysql` rồi cài bằng `winget install <tên-gói>`.

## Bước 3 — Nạp cơ sở dữ liệu

Tại thư mục gốc dự án (đã `cd Nguy-n-Th-nh-C-ng` ở Bước 1), file `database/qlsv_db.sql` sẽ tự tạo database `qlsv_db`, các bảng và dữ liệu mẫu — **không cần tạo database mới thủ công**:

```bash
mysql -u root -p < database/qlsv_db.sql
```

Nếu MySQL root chưa đặt mật khẩu, bỏ `-p`:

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

## Bước 4 — Cấu hình kết nối CSDL (chỉ khi cần)

Mặc định ứng dụng kết nối `localhost`, user `root`, mật khẩu rỗng, database `qlsv_db`. Nếu môi trường của bạn khác (ví dụ root có mật khẩu), sửa file `config/database.php` hoặc đặt biến môi trường trước khi chạy server:

```bash
# macOS/Linux
export QLSV_DB_HOST=localhost
export QLSV_DB_NAME=qlsv_db
export QLSV_DB_USER=root
export QLSV_DB_PASS="mat_khau_cua_ban"
```

```powershell
# Windows PowerShell
$env:QLSV_DB_HOST = "localhost"
$env:QLSV_DB_NAME = "qlsv_db"
$env:QLSV_DB_USER = "root"
$env:QLSV_DB_PASS = "mat_khau_cua_ban"
```

## Bước 5 — Chạy website bằng terminal

Vẫn tại thư mục gốc dự án, chạy PHP built-in server (không cần cài thêm Apache/Nginx):

```bash
php -S localhost:8000
```

Mở trình duyệt và truy cập: **http://localhost:8000**

Để dừng server, quay lại terminal và nhấn `Ctrl + C`.

Những lần chạy sau, chỉ cần mở terminal, `cd` vào thư mục dự án và chạy lại `php -S localhost:8000` (đảm bảo MySQL/MariaDB đang chạy nền).

## Bước 6 — Đăng nhập và sử dụng

- Trang chủ (`http://localhost:8000`): chọn khu vực **Sinh viên** hoặc **Quản trị viên**
- Sinh viên đăng nhập bằng Mã sinh viên (vd: `K23DTCN494`) / mật khẩu `sv123456` → xem hồ sơ, tra cứu bảng điểm, xem thống kê GPA
- Admin đăng nhập bằng `admin` / `admin123` → quản lý danh sách sinh viên (thêm/sửa/xóa, lọc theo lớp) và cập nhật điểm theo môn học (lọc theo lớp, xem điểm tổng kết dự kiến khi nhập)

## Cấu trúc dự án

```
├── index.php                 Trang chủ, chọn vai trò đăng nhập
├── config/database.php       Cấu hình kết nối PDO tới MySQL
├── includes/                 Session, xác thực, hàm dùng chung (tính điểm, CSRF...)
├── assets/css/style.css      Giao diện dùng chung (sidebar, card, bảng, form...)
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
- Điểm số được kiểm tra hợp lệ ở backend (0–10) trước khi lưu, không tin dữ liệu từ client dù giao diện đã kiểm tra trước
