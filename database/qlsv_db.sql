-- =====================================================================
-- Website Quản lý Sinh viên - Cấu trúc CSDL & dữ liệu mẫu
-- Database: qlsv_db
-- =====================================================================

CREATE DATABASE IF NOT EXISTS qlsv_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE qlsv_db;

-- ---------------------------------------------------------------------
-- Bảng tbl_admin: tài khoản quản trị viên
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tbl_admin;
CREATE TABLE tbl_admin (
  id INT(11) NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  password VARCHAR(255) NOT NULL,
  fullname VARCHAR(100) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Bảng tbl_sinhvien: hồ sơ sinh viên, đồng thời là tài khoản đăng nhập
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tbl_sinhvien;
CREATE TABLE tbl_sinhvien (
  masv VARCHAR(20) NOT NULL,
  hoten VARCHAR(100) NOT NULL,
  ngaysinh DATE DEFAULT NULL,
  malop VARCHAR(50) NOT NULL,
  matkhau VARCHAR(255) NOT NULL,
  PRIMARY KEY (masv)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Bảng tbl_monhoc: danh mục môn học
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tbl_monhoc;
CREATE TABLE tbl_monhoc (
  mamh VARCHAR(20) NOT NULL,
  tenmh VARCHAR(150) NOT NULL,
  sotinchi INT(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (mamh)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Bảng tbl_diem: điểm thành phần của sinh viên theo từng môn học
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS tbl_diem;
CREATE TABLE tbl_diem (
  id INT(11) NOT NULL AUTO_INCREMENT,
  masv VARCHAR(20) NOT NULL,
  mamh VARCHAR(20) NOT NULL,
  diem_chuyencan FLOAT DEFAULT 0,
  diem_giuaky FLOAT DEFAULT 0,
  diem_cuoiky FLOAT DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_diem_sv_mh (masv, mamh),
  CONSTRAINT fk_diem_sinhvien FOREIGN KEY (masv) REFERENCES tbl_sinhvien (masv)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_diem_monhoc FOREIGN KEY (mamh) REFERENCES tbl_monhoc (mamh)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Dữ liệu mẫu
-- =====================================================================

-- Tài khoản Admin: username = admin / password = admin123
INSERT INTO tbl_admin (username, password, fullname) VALUES
('admin', '$2y$12$CMUqS8rtQNbyyTt5O49T5Ovgw7.rpfW0/IMXa5i1uCH6Sf5kvlwIC', 'Quản trị viên hệ thống');

-- Tài khoản Sinh viên mẫu: mã sinh viên = K23DTCN494 / mật khẩu = sv123456
INSERT INTO tbl_sinhvien (masv, hoten, ngaysinh, malop, matkhau) VALUES
('K23DTCN494', 'Nguyễn Thành Công', '2005-03-15', 'D23CQCN01-N', '$2y$12$TlNzOUua1qbQNHnsiu.RPek3/oX46wVc9MCuk9EOW3cx3HguCHxT.'),
('K23DTCN495', 'Trần Thị Bích', '2005-06-22', 'D23CQCN01-N', '$2y$12$TlNzOUua1qbQNHnsiu.RPek3/oX46wVc9MCuk9EOW3cx3HguCHxT.'),
('K23DTCN496', 'Lê Văn Hùng', '2005-11-02', 'D23CQCN02-N', '$2y$12$TlNzOUua1qbQNHnsiu.RPek3/oX46wVc9MCuk9EOW3cx3HguCHxT.');

-- Danh mục môn học
INSERT INTO tbl_monhoc (mamh, tenmh, sotinchi) VALUES
('INT1339', 'Lập trình Web với PHP và MySQL', 3),
('INT1417', 'Cấu trúc dữ liệu và giải thuật', 3),
('INT1341', 'Cơ sở dữ liệu', 3),
('BAS1145', 'Toán rời rạc', 2);

-- Điểm mẫu cho sinh viên K23DTCN494
INSERT INTO tbl_diem (masv, mamh, diem_chuyencan, diem_giuaky, diem_cuoiky) VALUES
('K23DTCN494', 'INT1339', 9.0, 8.5, 9.0),
('K23DTCN494', 'INT1417', 8.0, 7.5, 8.0),
('K23DTCN494', 'INT1341', 7.5, 8.0, 7.0),
('K23DTCN495', 'INT1339', 8.5, 7.0, 8.0),
('K23DTCN495', 'BAS1145', 9.0, 9.0, 8.5),
('K23DTCN496', 'INT1341', 6.5, 7.0, 7.5);
