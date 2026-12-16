-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 04, 2026 at 04:51 AM
-- Server version: 10.4.32-MariaDB-log
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_sinarmart`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_simpan_transaksi` (IN `p_kunci` VARCHAR(100), IN `p_shift_id` INT, IN `p_kode_barang` VARCHAR(20), IN `p_jumlah` INT, IN `p_nominal_bayar` DECIMAL(12,2), IN `p_waktu` DATETIME)   proc_p1: BEGIN
    DECLARE v_existing_id INT;
    DECLARE v_shift_tutup DATETIME;
    DECLARE v_harga_jual DECIMAL(12,2);
    DECLARE v_harga_beli DECIMAL(12,2);
    DECLARE v_subtotal DECIMAL(12,2);
    DECLARE v_diskon DECIMAL(12,2);
    DECLARE v_total DECIMAL(12,2);
    DECLARE v_kembalian DECIMAL(12,2);
    DECLARE v_urutan INT;
    DECLARE v_no_transaksi VARCHAR(50);
    DECLARE v_transaksi_id INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    
    SELECT id INTO v_existing_id FROM transaksi WHERE kunci_idempoten = p_kunci LIMIT 1;
    IF v_existing_id IS NOT NULL THEN
        SELECT * FROM transaksi WHERE id = v_existing_id;
        LEAVE proc_p1;
    END IF;

    START TRANSACTION;

    
    IF NOT EXISTS (SELECT 1 FROM shift WHERE id = p_shift_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Galat: ID Shift tidak ditemukan';
    END IF;
    
    SELECT waktu_tutup INTO v_shift_tutup FROM shift WHERE id = p_shift_id;
    IF v_shift_tutup IS NOT NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Galat: Shift kasir sudah ditutup';
    END IF;

    
    SELECT harga_jual, harga_beli INTO v_harga_jual, v_harga_beli
    FROM barang WHERE kode = p_kode_barang;
    
    IF v_harga_jual IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Galat: Kode barang tidak ditemukan';
    END IF;

    
    SET v_subtotal = v_harga_jual * p_jumlah;
    SET v_diskon = fn_hitung_diskon(v_subtotal);
    SET v_total = v_subtotal - v_diskon;

    IF p_nominal_bayar < v_total THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Galat: Nominal bayar tunai kurang dari total belanja';
    END IF;

    SET v_kembalian = p_nominal_bayar - v_total;

    
    SELECT COUNT(*) + 1 INTO v_urutan FROM transaksi WHERE DATE(waktu) = DATE(p_waktu);
    SET v_no_transaksi = CONCAT('TRX-', DATE_FORMAT(p_waktu, '%Y%m%d'), '-', LPAD(v_urutan, 4, '0'));

    
    INSERT INTO transaksi (
        no_transaksi, kunci_idempoten, shift_id, waktu, 
        subtotal, diskon, total, metode_bayar, nominal_bayar, kembalian, status
    ) VALUES (
        v_no_transaksi, p_kunci, p_shift_id, p_waktu,
        v_subtotal, v_diskon, v_total, 'tunai', p_nominal_bayar, v_kembalian, 'lunas'
    );

    SET v_transaksi_id = LAST_INSERT_ID();

    
    INSERT INTO detail_transaksi (
        transaksi_id, kode_barang, jumlah, harga_satuan, harga_beli
    ) VALUES (
        v_transaksi_id, p_kode_barang, p_jumlah, v_harga_jual, v_harga_beli
    );

    COMMIT;

    SELECT * FROM transaksi WHERE id = v_transaksi_id;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_tutup_shift` (IN `p_shift_id` INT, IN `p_uang_fisik` DECIMAL(12,2), IN `p_waktu_tutup` DATETIME)   BEGIN
    DECLARE v_modal_awal DECIMAL(12,2);
    DECLARE v_total_tunai DECIMAL(12,2);
    DECLARE v_seharusnya DECIMAL(12,2);
    DECLARE v_selisih DECIMAL(12,2);

    SELECT modal_awal INTO v_modal_awal FROM shift WHERE id = p_shift_id;
    
    SELECT COALESCE(SUM(total), 0) INTO v_total_tunai
    FROM transaksi
    WHERE shift_id = p_shift_id AND status = 'lunas' AND metode_bayar = 'tunai';

    SET v_seharusnya = v_modal_awal + v_total_tunai;
    SET v_selisih = p_uang_fisik - v_seharusnya;

    UPDATE shift
    SET waktu_tutup = p_waktu_tutup,
        uang_fisik = p_uang_fisik,
        selisih = v_selisih,
        terkunci = 1
    WHERE id = p_shift_id;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_verifikasi_penerimaan` (IN `p_penerimaan_id` INT, IN `p_pengguna_id` INT, IN `p_setuju` TINYINT(1))   BEGIN
    DECLARE v_peran VARCHAR(30);
    DECLARE v_status_verif VARCHAR(30);
    DECLARE v_no_faktur VARCHAR(50);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    
    SELECT peran INTO v_peran FROM pengguna WHERE id = p_pengguna_id;
    IF v_peran IS NULL OR v_peran <> 'pemilik' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Galat: Hanya pengguna berperan pemilik yang boleh memverifikasi penerimaan';
    END IF;

    
    SELECT status_verifikasi, no_faktur INTO v_status_verif, v_no_faktur
    FROM penerimaan WHERE id = p_penerimaan_id;
    
    IF v_status_verif IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Galat: Data penerimaan tidak ditemukan';
    END IF;
    
    IF v_status_verif <> 'menunggu' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Galat: Penerimaan ini sudah diverifikasi sebelumnya';
    END IF;

    IF p_setuju = 1 THEN
        
        UPDATE penerimaan
        SET status_verifikasi = 'disetujui',
            diverifikasi_oleh = p_pengguna_id
        WHERE id = p_penerimaan_id;

        
        INSERT INTO jejak_perubahan (waktu, pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
        SELECT 
            NOW(),
            p_pengguna_id,
            'barang',
            'UPDATE_STOK',
            CONCAT('kode=', b.kode, ', stok=', b.stok),
            CONCAT('kode=', b.kode, ', stok=', b.stok + dp.jumlah_baik),
            CONCAT('Verifikasi penerimaan disetujui (Faktur: ', v_no_faktur, ')')
        FROM detail_penerimaan dp
        JOIN barang b ON dp.kode_barang = b.kode
        WHERE dp.penerimaan_id = p_penerimaan_id AND dp.jumlah_baik > 0;

        
        UPDATE barang b
        JOIN detail_penerimaan dp ON b.kode = dp.kode_barang
        SET b.stok = b.stok + dp.jumlah_baik
        WHERE dp.penerimaan_id = p_penerimaan_id;
    ELSE
        
        UPDATE penerimaan
        SET status_verifikasi = 'ditolak',
            diverifikasi_oleh = p_pengguna_id
        WHERE id = p_penerimaan_id;
    END IF;

    COMMIT;
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_hitung_diskon` (`p_subtotal` DECIMAL(12,2)) RETURNS DECIMAL(12,2) DETERMINISTIC BEGIN
    IF p_subtotal > 100000 THEN
        RETURN p_subtotal * 0.05;
    ELSE
        RETURN 0;
    END IF;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kategori` varchar(50) NOT NULL,
  `satuan` varchar(30) NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL,
  `harga_jual` decimal(12,2) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `stok_minimum` int(11) NOT NULL DEFAULT 0,
  `aktif` tinyint(1) NOT NULL DEFAULT 1
) ;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`kode`, `nama`, `kategori`, `satuan`, `harga_beli`, `harga_jual`, `stok`, `stok_minimum`, `aktif`) VALUES
('B001', 'Beras Premium 5kg', 'Sembako', 'Karung', 55000.00, 65000.00, 20, 5, 1),
('B002', 'Minyak Goreng 2L', 'Sembako', 'Pouch', 28000.00, 34000.00, 15, 5, 1),
('B003', 'Gula Pasir 1kg', 'Sembako', 'Bungkus', 13000.00, 16000.00, 25, 10, 1),
('B004', 'Kopi Bubuk 200g', 'Minuman', 'Bungkus', 18000.00, 22000.00, 15, 10, 1),
('B005', 'Susu Kental Manis', 'Minuman', 'Kaleng', 10000.00, 13000.00, 14, 8, 1);

--
-- Triggers `barang`
--
DELIMITER $$
CREATE TRIGGER `trg_t4_log_harga_barang` AFTER UPDATE ON `barang` FOR EACH ROW BEGIN
    IF OLD.harga_beli <> NEW.harga_beli OR OLD.harga_jual <> NEW.harga_jual THEN
        INSERT INTO jejak_perubahan (waktu, pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
        VALUES (NOW(), 1, 'barang', 'UPDATE_HARGA',
            CONCAT('kode=', OLD.kode, ', beli=', OLD.harga_beli, ', jual=', OLD.harga_jual),
            CONCAT('kode=', NEW.kode, ', beli=', NEW.harga_beli, ', jual=', NEW.harga_jual),
            'Perubahan harga barang');
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `detail_penerimaan`
--

CREATE TABLE `detail_penerimaan` (
  `id` int(11) NOT NULL,
  `penerimaan_id` int(11) NOT NULL,
  `kode_barang` varchar(20) NOT NULL,
  `jumlah_faktur` int(11) NOT NULL,
  `jumlah_baik` int(11) NOT NULL,
  `jumlah_rusak` int(11) NOT NULL DEFAULT 0,
  `catatan` text DEFAULT NULL
) ;

--
-- Dumping data for table `detail_penerimaan`
--

INSERT INTO `detail_penerimaan` (`id`, `penerimaan_id`, `kode_barang`, `jumlah_faktur`, `jumlah_baik`, `jumlah_rusak`, `catatan`) VALUES
(1, 1, 'B004', 15, 12, 3, NULL),
(2, 2, 'B005', 20, 10, 10, 'baik');

-- --------------------------------------------------------

--
-- Table structure for table `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `id` int(11) NOT NULL,
  `transaksi_id` int(11) NOT NULL,
  `kode_barang` varchar(20) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_satuan` decimal(12,2) NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL
) ;

--
-- Dumping data for table `detail_transaksi`
--

INSERT INTO `detail_transaksi` (`id`, `transaksi_id`, `kode_barang`, `jumlah`, `harga_satuan`, `harga_beli`) VALUES
(1, 1, 'B001', 1, 65000.00, 55000.00),
(2, 2, 'B002', 1, 34000.00, 28000.00),
(3, 3, 'B003', 2, 16000.00, 13000.00),
(4, 4, 'B004', 1, 22000.00, 18000.00),
(5, 5, 'B005', 1, 13000.00, 10000.00),
(6, 6, 'B003', 1, 22050.00, 13000.00),
(7, 7, 'B005', 1, 20000.00, 10000.00),
(8, 8, 'B005', 1, 20000.00, 10000.00);

--
-- Triggers `detail_transaksi`
--
DELIMITER $$
CREATE TRIGGER `trg_t1_cek_stok` BEFORE INSERT ON `detail_transaksi` FOR EACH ROW BEGIN
    DECLARE v_stok INT;
    SELECT stok INTO v_stok FROM barang WHERE kode = NEW.kode_barang;
    IF v_stok < NEW.jumlah THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Galat: Stok barang tidak mencukupi untuk transaksi ini';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_t2_kurangi_stok` AFTER INSERT ON `detail_transaksi` FOR EACH ROW BEGIN
    UPDATE barang SET stok = stok - NEW.jumlah WHERE kode = NEW.kode_barang;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `jejak_perubahan`
--

CREATE TABLE `jejak_perubahan` (
  `id` int(11) NOT NULL,
  `waktu` datetime NOT NULL DEFAULT current_timestamp(),
  `pengguna_id` int(11) NOT NULL,
  `tabel` varchar(50) NOT NULL,
  `aksi` varchar(20) NOT NULL,
  `nilai_lama` text DEFAULT NULL,
  `nilai_baru` text DEFAULT NULL,
  `alasan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jejak_perubahan`
--

INSERT INTO `jejak_perubahan` (`id`, `waktu`, `pengguna_id`, `tabel`, `aksi`, `nilai_lama`, `nilai_baru`, `alasan`) VALUES
(1, '2026-12-02 22:39:08', 1, 'transaksi', 'TANDAI_DUPLIKAT', 'status=lunas', 'status=diduga_duplikat', 'Transaksi duplikat tanpa kunci idempoten'),
(2, '2026-12-04 10:37:03', 1, 'penerimaan', 'VERIFIKASI', 'Faktur NomorFaktur: menunggu (Stok B005: 4)', 'disetujui | Baik: +10 (Stok baru: 14) | Rusak: 10 (Kerugian: Rp 100.000)', 'Verifikasi penerimaan barang oleh Pemilik'),
(3, '2026-12-04 10:37:06', 1, 'penerimaan', 'VERIFIKASI', 'Faktur FKT-20261205-001: menunggu (Stok B004: 3)', 'disetujui | Baik: +12 (Stok baru: 15) | Rusak: 3 (Kerugian: Rp 54.000)', 'Verifikasi penerimaan barang oleh Pemilik');

-- --------------------------------------------------------

--
-- Table structure for table `pemasok`
--

CREATE TABLE `pemasok` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kontak` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pemasok`
--

INSERT INTO `pemasok` (`id`, `nama`, `kontak`) VALUES
(1, 'PT Sumber Makmur', '021-5551234');

-- --------------------------------------------------------

--
-- Table structure for table `penerimaan`
--

CREATE TABLE `penerimaan` (
  `id` int(11) NOT NULL,
  `no_faktur` varchar(50) NOT NULL,
  `pemasok_id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `status_verifikasi` enum('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `status_bayar` enum('tunai','utang') NOT NULL,
  `jatuh_tempo` date DEFAULT NULL,
  `dibuat_oleh` int(11) NOT NULL,
  `diverifikasi_oleh` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `penerimaan`
--

INSERT INTO `penerimaan` (`id`, `no_faktur`, `pemasok_id`, `tanggal`, `status_verifikasi`, `status_bayar`, `jatuh_tempo`, `dibuat_oleh`, `diverifikasi_oleh`) VALUES
(1, 'FKT-20261205-001', 1, '2026-12-05', 'disetujui', 'tunai', NULL, 3, 1),
(2, 'NomorFaktur', 1, '2026-12-04', 'disetujui', 'tunai', NULL, 4, 1);

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `peran` enum('pemilik','kasir','admin_gudang') NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id`, `nama`, `username`, `password_hash`, `peran`, `aktif`) VALUES
(1, 'Budi Pemilik', 'pemilik', '$2y$12$f8Yc/RgN1etv5.h/wnLzA.hf5bmcb9bvxoyBvyv3WTs2SIgYkV0.C', 'pemilik', 1),
(2, 'Siti (Kasir)', 'kasir1', '$2y$12$P7wtB/ZK6i/SQ7eW2xGbaelqcB45yvWzLVhPQeC02UBLRXryZoXma', 'kasir', 1),
(3, 'Andi (Gudang)', 'gudang1', '$2y$12$P7wtB/ZK6i/SQ7eW2xGbaelqcB45yvWzLVhPQeC02UBLRXryZoXma', 'admin_gudang', 1),
(4, 'Siti Admin Gudang', 'gudang', '$2y$12$FwkYMXXG4cUuLuc6wbhpB.Ni9ov3ifzbdY8gWIDNxv2IufoeIxqqm', 'admin_gudang', 1),
(5, 'Rina Admin Gudang', 'gudang2', '$2y$12$YI7RiJJ4z64C8y/5S/OnBeiOcXT2oA/gTQbeR8ggfTpncSDfz2TH6', 'admin_gudang', 1);

-- --------------------------------------------------------

--
-- Table structure for table `retur`
--

CREATE TABLE `retur` (
  `id` int(11) NOT NULL,
  `no_retur` varchar(50) NOT NULL,
  `transaksi_id` int(11) NOT NULL,
  `kode_barang` varchar(20) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `alasan` text NOT NULL,
  `tindakan` enum('uang_kembali','tukar_barang') NOT NULL,
  `layak_jual` tinyint(1) NOT NULL,
  `status` enum('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `disetujui_oleh` int(11) DEFAULT NULL
) ;

--
-- Dumping data for table `retur`
--

INSERT INTO `retur` (`id`, `no_retur`, `transaksi_id`, `kode_barang`, `jumlah`, `alasan`, `tindakan`, `layak_jual`, `status`, `disetujui_oleh`) VALUES
(1, 'RTR-001', 1, 'B001', 1, 'Salah beli ukuran', 'tukar_barang', 1, 'menunggu', NULL),
(2, 'RTR-002', 1, 'B001', 1, 'Kemasan penyok saat diterima pembeli', '', 0, 'menunggu', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `shift`
--

CREATE TABLE `shift` (
  `id` int(11) NOT NULL,
  `kasir_id` int(11) NOT NULL,
  `waktu_buka` datetime NOT NULL,
  `waktu_tutup` datetime DEFAULT NULL,
  `modal_awal` decimal(12,2) NOT NULL,
  `uang_fisik` decimal(12,2) DEFAULT NULL,
  `selisih` decimal(12,2) DEFAULT NULL,
  `terkunci` tinyint(1) NOT NULL DEFAULT 0,
  `catatan_klarifikasi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `shift`
--

INSERT INTO `shift` (`id`, `kasir_id`, `waktu_buka`, `waktu_tutup`, `modal_awal`, `uang_fisik`, `selisih`, `terkunci`, `catatan_klarifikasi`) VALUES
(1, 2, '2026-12-05 07:00:00', NULL, 100000.00, NULL, NULL, 0, NULL),
(2, 2, '2026-12-03 07:00:00', '2026-12-03 15:00:00', 100000.00, 95000.00, -5000.00, 1, 'Ambil Rp5.000 untuk beli plastik kresek');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id` int(11) NOT NULL,
  `no_transaksi` varchar(50) NOT NULL,
  `kunci_idempoten` varchar(100) DEFAULT NULL,
  `shift_id` int(11) NOT NULL,
  `waktu` datetime NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `diskon` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL,
  `metode_bayar` enum('tunai','qris','transfer') NOT NULL,
  `nominal_bayar` decimal(12,2) NOT NULL,
  `kembalian` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('lunas','diduga_duplikat') NOT NULL DEFAULT 'lunas'
) ;

--
-- Dumping data for table `transaksi`
--

INSERT INTO `transaksi` (`id`, `no_transaksi`, `kunci_idempoten`, `shift_id`, `waktu`, `subtotal`, `diskon`, `total`, `metode_bayar`, `nominal_bayar`, `kembalian`, `status`) VALUES
(1, 'TRX-20261205-0001', 'KNC-001', 1, '2026-12-05 08:10:00', 65000.00, 0.00, 65000.00, 'tunai', 100000.00, 35000.00, 'lunas'),
(2, 'TRX-20261205-0002', 'KNC-002', 1, '2026-12-05 08:30:00', 34000.00, 0.00, 34000.00, 'tunai', 50000.00, 16000.00, 'lunas'),
(3, 'TRX-20261205-0003', 'KNC-003', 1, '2026-12-05 09:00:00', 32000.00, 0.00, 32000.00, 'tunai', 50000.00, 18000.00, 'lunas'),
(4, 'TRX-20261205-0004', 'KNC-004', 1, '2026-12-05 09:45:00', 22000.00, 0.00, 22000.00, 'tunai', 25000.00, 3000.00, 'lunas'),
(5, 'TRX-20261205-0005', 'KNC-005', 1, '2026-12-05 10:15:00', 13000.00, 0.00, 13000.00, 'tunai', 20000.00, 7000.00, 'lunas'),
(6, 'TRX-20261205-0006', 'KNC-006', 1, '2026-12-05 11:00:00', 22050.00, 0.00, 22050.00, 'tunai', 25000.00, 2950.00, 'lunas'),
(7, 'TRX-20261205-0007', 'KNC-007', 1, '2026-12-05 12:00:00', 20000.00, 0.00, 20000.00, 'tunai', 20000.00, 0.00, 'lunas'),
(8, 'TRX-20261205-0008', NULL, 1, '2026-12-05 12:01:00', 20000.00, 0.00, 20000.00, 'tunai', 20000.00, 0.00, 'diduga_duplikat');

--
-- Triggers `transaksi`
--
DELIMITER $$
CREATE TRIGGER `trg_t3_proteksi_transaksi_lunas_del` BEFORE DELETE ON `transaksi` FOR EACH ROW BEGIN
    IF OLD.status = 'lunas' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Galat: Transaksi lunas tidak boleh dihapus';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_t3_proteksi_transaksi_lunas_upd` BEFORE UPDATE ON `transaksi` FOR EACH ROW BEGIN
    IF OLD.status = 'lunas' AND NEW.status <> 'diduga_duplikat' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Galat: Transaksi lunas tidak boleh diubah kecuali ditandai diduga_duplikat';
    END IF;
END
$$
DELIMITER ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`kode`);

--
-- Indexes for table `detail_penerimaan`
--
ALTER TABLE `detail_penerimaan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `penerimaan_id` (`penerimaan_id`),
  ADD KEY `kode_barang` (`kode_barang`);

--
-- Indexes for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `transaksi_id` (`transaksi_id`),
  ADD KEY `kode_barang` (`kode_barang`);

--
-- Indexes for table `jejak_perubahan`
--
ALTER TABLE `jejak_perubahan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pengguna_id` (`pengguna_id`);

--
-- Indexes for table `pemasok`
--
ALTER TABLE `pemasok`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `penerimaan`
--
ALTER TABLE `penerimaan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_faktur` (`no_faktur`),
  ADD KEY `pemasok_id` (`pemasok_id`),
  ADD KEY `dibuat_oleh` (`dibuat_oleh`),
  ADD KEY `diverifikasi_oleh` (`diverifikasi_oleh`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `retur`
--
ALTER TABLE `retur`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_retur` (`no_retur`),
  ADD KEY `transaksi_id` (`transaksi_id`),
  ADD KEY `kode_barang` (`kode_barang`),
  ADD KEY `disetujui_oleh` (`disetujui_oleh`);

--
-- Indexes for table `shift`
--
ALTER TABLE `shift`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kasir_id` (`kasir_id`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_transaksi` (`no_transaksi`),
  ADD UNIQUE KEY `kunci_idempoten` (`kunci_idempoten`),
  ADD UNIQUE KEY `kunci_idempoten_2` (`kunci_idempoten`),
  ADD KEY `shift_id` (`shift_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_penerimaan`
--
ALTER TABLE `detail_penerimaan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jejak_perubahan`
--
ALTER TABLE `jejak_perubahan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pemasok`
--
ALTER TABLE `pemasok`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `penerimaan`
--
ALTER TABLE `penerimaan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `retur`
--
ALTER TABLE `retur`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shift`
--
ALTER TABLE `shift`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_penerimaan`
--
ALTER TABLE `detail_penerimaan`
  ADD CONSTRAINT `detail_penerimaan_ibfk_1` FOREIGN KEY (`penerimaan_id`) REFERENCES `penerimaan` (`id`),
  ADD CONSTRAINT `detail_penerimaan_ibfk_2` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode`);

--
-- Constraints for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `detail_transaksi_ibfk_1` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`),
  ADD CONSTRAINT `detail_transaksi_ibfk_2` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode`);

--
-- Constraints for table `jejak_perubahan`
--
ALTER TABLE `jejak_perubahan`
  ADD CONSTRAINT `jejak_perubahan_ibfk_1` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`);

--
-- Constraints for table `penerimaan`
--
ALTER TABLE `penerimaan`
  ADD CONSTRAINT `penerimaan_ibfk_1` FOREIGN KEY (`pemasok_id`) REFERENCES `pemasok` (`id`),
  ADD CONSTRAINT `penerimaan_ibfk_2` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`),
  ADD CONSTRAINT `penerimaan_ibfk_3` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `pengguna` (`id`);

--
-- Constraints for table `retur`
--
ALTER TABLE `retur`
  ADD CONSTRAINT `retur_ibfk_1` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`),
  ADD CONSTRAINT `retur_ibfk_2` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode`),
  ADD CONSTRAINT `retur_ibfk_3` FOREIGN KEY (`disetujui_oleh`) REFERENCES `pengguna` (`id`);

--
-- Constraints for table `shift`
--
ALTER TABLE `shift`
  ADD CONSTRAINT `shift_ibfk_1` FOREIGN KEY (`kasir_id`) REFERENCES `pengguna` (`id`);

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`shift_id`) REFERENCES `shift` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
