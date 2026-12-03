-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 01, 2026 at 09:39 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `he_thong_luu_tru`
--

-- --------------------------------------------------------

--
-- Table structure for table `co_so_luu_tru`
--

CREATE TABLE `co_so_luu_tru` (
  `ma_co_so` int(10) UNSIGNED NOT NULL,
  `ten_co_so` varchar(180) NOT NULL,
  `khu_vuc` varchar(100) NOT NULL,
  `dia_chi` varchar(255) NOT NULL DEFAULT '',
  `hang_sao` tinyint(3) UNSIGNED NOT NULL DEFAULT 3,
  `mo_ta` text DEFAULT NULL,
  `tien_ich` text DEFAULT NULL,
  `mau_dai_dien` char(7) NOT NULL DEFAULT '#3d6b4f',
  `so_dien_thoai` varchar(30) NOT NULL DEFAULT '',
  `gio_nhan_phong` varchar(20) NOT NULL DEFAULT '14:00',
  `gio_tra_phong` varchar(20) NOT NULL DEFAULT '12:00',
  `dia_diem_lan_can` text DEFAULT NULL,
  `chinh_sach` text DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `co_so_luu_tru`
--

INSERT INTO `co_so_luu_tru` (`ma_co_so`, `ten_co_so`, `khu_vuc`, `dia_chi`, `hang_sao`, `mo_ta`, `tien_ich`, `mau_dai_dien`, `so_dien_thoai`, `gio_nhan_phong`, `gio_tra_phong`, `dia_diem_lan_can`, `chinh_sach`, `ngay_tao`) VALUES
(1, 'Homestay Na Hang Xanh', 'Na Hang', 'Thị trấn Na Hang', 3, '', 'Wifi miễn phí,Bữa sáng,Phòng gia đình', '#3d6b4f', '0928573656', '14:00', '12:00', '', '', '2026-12-01 07:30:40'),
(2, 'Khách sạn Mường Thanh Tuyên Quang', 'TP. Tuyên Quang', '207 Đường Bình Thuận, Phường Tân Quang, TP. Tuyên Quang', 4, 'Khách sạn trung tâm thành phố với phòng nghỉ tiện nghi, phù hợp công tác và du lịch gia đình.', 'WiFi miễn phí|Internet tốc độ cao, Đỗ xe miễn phí|Bãi đỗ rộng rãi, Điều hòa|Làm mát cả ngày, Nhà hàng|Phục vụ tại chỗ', '#2d5a7b', '02073899999', '14:00', '12:00', 'Gần trung tâm TP. Tuyên Quang, thuận tiện ăn uống và mua sắm.', 'Xuất trình giấy tờ tùy thân khi nhận phòng, hủy phòng miễn phí trước 24 giờ.', '2026-12-01 07:42:29'),
(3, 'Nhà nghỉ Suối Khoáng Mỹ Lâm', 'Yên Sơn', 'Xã Mỹ Lâm, Huyện Yên Sơn, Tuyên Quang', 3, 'Không gian nghỉ ngơi nhẹ nhàng gần khu suối khoáng, phù hợp thư giãn cuối tuần.', 'WiFi miễn phí, Đỗ xe miễn phí, Điều hòa|Phòng mát mẻ', '#4f6d52', '02073855666', '13:30', '11:30', 'Gần khu suối khoáng Mỹ Lâm và các tuyến đường liên huyện.', 'Giữ yên tĩnh chung, không nấu ăn trong phòng.', '2026-12-01 07:42:29'),
(4, 'Nhà khách Tân Trào Heritage', 'Sơn Dương', 'Xã Tân Trào, Huyện Sơn Dương, Tuyên Quang', 3, 'Không gian nghỉ dưỡng thanh bình gần khu di tích lịch sử Tân Trào, phù hợp tham quan và nghỉ ngơi.', 'WiFi miễn phí|Internet ổn định, Đỗ xe miễn phí|Sân đỗ cho ô tô, Điều hòa|Phòng mát mẻ', '#3e6b5c', '02073861122', '14:00', '12:00', 'Gần đình Tân Trào, cây đa Tân Trào và các điểm tham quan văn hóa.', 'Nhận phòng sau 14:00, giữ gìn vệ sinh chung và không gây ồn sau 22:00.', '2026-12-01 07:45:52'),
(5, 'Chiêm Hóa Eco Lodge', 'Chiêm Hóa', 'Thị trấn Vĩnh Lộc, Huyện Chiêm Hóa, Tuyên Quang', 4, 'Chỗ nghỉ sinh thái hài hòa với thiên nhiên, không gian thoáng đãng cho gia đình và nhóm bạn khám phá.', 'WiFi miễn phí, Bữa sáng|Phục vụ tại chỗ, Đỗ xe miễn phí, Nhà hàng|Món ăn địa phương', '#496b88', '02073872233', '14:00', '12:00', 'Thuận tiện di chuyển tới trung tâm Chiêm Hóa và các điểm cảnh đẹp lân cận.', 'Hủy phòng miễn phí trước 24 giờ, không hút thuốc trong phòng kín.', '2026-12-01 07:45:52'),
(6, 'Hàm Yên Riverside Hotel', 'Hàm Yên', 'Thị trấn Tân Yên, Huyện Hàm Yên, Tuyên Quang', 3, 'Khách sạn nằm gần tuyến đường thuận tiện đi vùng cam Hàm Yên, phòng ốc gọn gàng và dễ di chuyển.', 'WiFi miễn phí, Đỗ xe miễn phí, Điều hòa|Làm mát nhanh', '#6b5b3e', '02073883344', '13:30', '11:30', 'Gần trung tâm thị trấn Tân Yên và các vườn cây ăn trái đặc trưng Hàm Yên.', 'Xuất trình giấy tờ tùy thân khi nhận phòng, thông báo sớm nếu trả phòng muộn.', '2026-12-01 07:45:52');

-- --------------------------------------------------------

--
-- Table structure for table `hang_phong`
--

CREATE TABLE `hang_phong` (
  `ma_hang_phong` int(10) UNSIGNED NOT NULL,
  `ma_co_so` int(10) UNSIGNED NOT NULL,
  `ten_hang_phong` varchar(160) NOT NULL,
  `suc_chua` tinyint(3) UNSIGNED NOT NULL DEFAULT 2,
  `gia_moi_dem` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `tong_so_phong` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `dien_tich` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `loai_giuong` varchar(120) NOT NULL DEFAULT '',
  `tien_nghi_phong` text DEFAULT NULL,
  `mo_ta` text DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hang_phong`
--

INSERT INTO `hang_phong` (`ma_hang_phong`, `ma_co_so`, `ten_hang_phong`, `suc_chua`, `gia_moi_dem`, `tong_so_phong`, `dien_tich`, `loai_giuong`, `tien_nghi_phong`, `mo_ta`, `ngay_tao`) VALUES
(1, 1, 'phòng đôi', 2, 300000, 6, 20, 'giường đôi', '', '', '2026-12-01 07:32:21'),
(2, 1, 'phòng đơn', 1, 200000, 6, 20, 'giường đơn', '', '', '2026-12-01 07:34:02'),
(3, 2, 'Phòng Superior Đôi', 2, 890000, 5, 28, '1 giường đôi lớn', 'WiFi, Điều hòa, TV, Bàn làm việc', 'Phòng sạch sẽ, đầy đủ tiện nghi.', '2026-12-01 07:42:29'),
(4, 2, 'Phòng Gia Đình 4 Khách', 4, 1450000, 3, 40, '2 giường đôi', 'WiFi, Điều hòa, TV, Ấm đun nước', 'Rộng rãi cho gia đình 4 người.', '2026-12-01 07:42:29'),
(5, 3, 'Phòng Tiêu Chuẩn 2 Khách', 2, 380000, 4, 22, '1 giường đôi', 'WiFi, Điều hòa, Quạt', 'Giá tiết kiệm, gọn gàng.', '2026-12-01 07:42:29'),
(6, 4, 'Phòng Tiêu Chuẩn 2 Khách', 2, 450000, 5, 24, '1 giường đôi', 'WiFi, Điều hòa, TV, Bình nóng lạnh', 'Phòng gọn gàng cho cặp đôi hoặc khách đi công tác.', '2026-12-01 07:45:52'),
(7, 4, 'Phòng Gia Đình 4 Khách', 4, 780000, 3, 36, '2 giường đôi', 'WiFi, Điều hòa, TV, Ấm siêu tốc', 'Không gian thoải mái cho gia đình 3–4 người.', '2026-12-01 07:45:52'),
(8, 5, 'Bungalow Sinh Thái 2 Khách', 2, 920000, 4, 30, '1 giường đôi lớn', 'WiFi, Điều hòa, Ban công, Máy sấy tóc', 'Phòng riêng biệt hướng vườn xanh mát.', '2026-12-01 07:45:52'),
(9, 5, 'Phòng Nhóm 6 Khách', 6, 1750000, 2, 54, '3 giường đôi', 'WiFi, Điều hòa, Khu ghế nghỉ', 'Phù hợp gia đình lớn hoặc nhóm bạn.', '2026-12-01 07:45:52'),
(10, 6, 'Phòng Đôi Tiêu Chuẩn', 2, 410000, 6, 23, '1 giường đôi', 'WiFi, Điều hòa, TV', 'Phòng sạch sẽ, giá hợp lý.', '2026-12-01 07:45:52');

-- --------------------------------------------------------

--
-- Table structure for table `nguoi_dung`
--

CREATE TABLE `nguoi_dung` (
  `ma_nguoi_dung` int(10) UNSIGNED NOT NULL,
  `ho_ten` varchar(120) NOT NULL,
  `email` varchar(180) NOT NULL,
  `so_dien_thoai` varchar(25) NOT NULL,
  `mat_khau` varchar(255) NOT NULL,
  `vai_tro` enum('khach_hang','quan_ly_co_so','quan_tri_vien') NOT NULL DEFAULT 'khach_hang',
  `ma_co_so` int(10) UNSIGNED DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nguoi_dung`
--

INSERT INTO `nguoi_dung` (`ma_nguoi_dung`, `ho_ten`, `email`, `so_dien_thoai`, `mat_khau`, `vai_tro`, `ma_co_so`, `ngay_tao`) VALUES
(1, 'Quản trị viên', 'admin@gmail.com', '0900000000', 'admin123', 'quan_tri_vien', NULL, '2026-12-01 07:28:22'),
(2, 'min', 'min@gmail.com', '0969058891', '$2y$10$o49iPp83RoWkpimeUMC9NO4xqckc2sckhMbcDWlraXFxT4sQ/dRFC', 'khach_hang', NULL, '2026-12-01 07:35:28');

-- --------------------------------------------------------

--
-- Table structure for table `phieu_dat_phong`
--

CREATE TABLE `phieu_dat_phong` (
  `ma_phieu` int(10) UNSIGNED NOT NULL,
  `ma_nguoi_dung` int(10) UNSIGNED NOT NULL,
  `ma_hang_phong` int(10) UNSIGNED NOT NULL,
  `ngay_nhan_phong` date NOT NULL,
  `ngay_tra_phong` date NOT NULL,
  `so_khach` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `so_luong_phong` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `tong_tien` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `trang_thai` enum('cho_xac_nhan','da_xac_nhan','da_huy') NOT NULL DEFAULT 'cho_xac_nhan',
  `ngay_dat` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `phieu_dat_phong`
--

INSERT INTO `phieu_dat_phong` (`ma_phieu`, `ma_nguoi_dung`, `ma_hang_phong`, `ngay_nhan_phong`, `ngay_tra_phong`, `so_khach`, `so_luong_phong`, `tong_tien`, `trang_thai`, `ngay_dat`) VALUES
(1, 2, 2, '2026-12-02', '2026-12-03', 2, 2, 400000, 'cho_xac_nhan', '2026-12-01 08:08:02');

-- --------------------------------------------------------

--
-- Table structure for table `thu_vien_anh`
--

CREATE TABLE `thu_vien_anh` (
  `ma_anh` int(10) UNSIGNED NOT NULL,
  `loai_doi_tuong` enum('anh_bia','co_so_luu_tru','hang_phong') NOT NULL,
  `ma_doi_tuong` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `duong_dan` varchar(500) NOT NULL,
  `thu_tu` int(11) NOT NULL DEFAULT 0,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `thu_vien_anh`
--

INSERT INTO `thu_vien_anh` (`ma_anh`, `loai_doi_tuong`, `ma_doi_tuong`, `duong_dan`, `thu_tu`, `ngay_tao`) VALUES
(2, 'co_so_luu_tru', 3, 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?auto=format&fit=crop&w=1200&q=80', 1, '2026-12-01 07:42:29'),
(3, 'co_so_luu_tru', 4, 'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?auto=format&fit=crop&w=1200&q=80', 1, '2026-12-01 07:45:52'),
(4, 'co_so_luu_tru', 5, 'https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1200&q=80', 1, '2026-12-01 07:45:52'),
(5, 'co_so_luu_tru', 6, 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?auto=format&fit=crop&w=1200&q=80', 1, '2026-12-01 07:45:52'),
(8, 'co_so_luu_tru', 2, 'images/378c03180f8a8b64.webp', 0, '2026-12-01 08:02:49'),
(9, 'co_so_luu_tru', 4, 'images/3eb7a4f18caf2ce7.webp', 0, '2026-12-01 08:03:15'),
(12, 'co_so_luu_tru', 1, 'images/331d8ccd92310eae.webp', 2, '2026-12-01 08:07:03'),
(13, 'anh_bia', 0, 'images/2f93d1f13e846cfb.webp', 1, '2026-12-01 08:15:59');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `co_so_luu_tru`
--
ALTER TABLE `co_so_luu_tru`
  ADD PRIMARY KEY (`ma_co_so`),
  ADD KEY `idx_cslt_khu_vuc` (`khu_vuc`),
  ADD KEY `idx_cslt_hang_sao` (`hang_sao`);

--
-- Indexes for table `hang_phong`
--
ALTER TABLE `hang_phong`
  ADD PRIMARY KEY (`ma_hang_phong`),
  ADD KEY `idx_hp_co_so` (`ma_co_so`),
  ADD KEY `idx_hp_gia` (`gia_moi_dem`);

--
-- Indexes for table `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  ADD PRIMARY KEY (`ma_nguoi_dung`),
  ADD UNIQUE KEY `uq_nd_email` (`email`),
  ADD KEY `idx_nd_vai_tro` (`vai_tro`),
  ADD KEY `idx_nd_co_so` (`ma_co_so`);

--
-- Indexes for table `phieu_dat_phong`
--
ALTER TABLE `phieu_dat_phong`
  ADD PRIMARY KEY (`ma_phieu`),
  ADD KEY `idx_pdp_nguoi_dung` (`ma_nguoi_dung`),
  ADD KEY `idx_pdp_phong_ngay` (`ma_hang_phong`,`trang_thai`,`ngay_nhan_phong`,`ngay_tra_phong`);

--
-- Indexes for table `thu_vien_anh`
--
ALTER TABLE `thu_vien_anh`
  ADD PRIMARY KEY (`ma_anh`),
  ADD KEY `idx_tva_doi_tuong` (`loai_doi_tuong`,`ma_doi_tuong`,`thu_tu`,`ma_anh`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `co_so_luu_tru`
--
ALTER TABLE `co_so_luu_tru`
  MODIFY `ma_co_so` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `hang_phong`
--
ALTER TABLE `hang_phong`
  MODIFY `ma_hang_phong` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  MODIFY `ma_nguoi_dung` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `phieu_dat_phong`
--
ALTER TABLE `phieu_dat_phong`
  MODIFY `ma_phieu` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `thu_vien_anh`
--
ALTER TABLE `thu_vien_anh`
  MODIFY `ma_anh` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `hang_phong`
--
ALTER TABLE `hang_phong`
  ADD CONSTRAINT `fk_hp_co_so` FOREIGN KEY (`ma_co_so`) REFERENCES `co_so_luu_tru` (`ma_co_so`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  ADD CONSTRAINT `fk_nd_co_so` FOREIGN KEY (`ma_co_so`) REFERENCES `co_so_luu_tru` (`ma_co_so`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `phieu_dat_phong`
--
ALTER TABLE `phieu_dat_phong`
  ADD CONSTRAINT `fk_pdp_hang_phong` FOREIGN KEY (`ma_hang_phong`) REFERENCES `hang_phong` (`ma_hang_phong`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pdp_nguoi_dung` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
