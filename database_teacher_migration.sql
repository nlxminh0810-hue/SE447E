-- Apply once to an existing ENGLISHAI database to add the demo teacher.
USE englishai;
INSERT IGNORE INTO cac_vai_tro (ma, ten, mo_ta) VALUES (3, 'teacher', 'Giáo viên');
INSERT IGNORE INTO nguoi_dung (ten_dang_nhap, email, mat_khau_ma_hoa, ho_ten, trang_thai)
VALUES ('teacher', 'teacher@englishai.com', '$2y$10$sQwZLZeKQ5MeH1fqa1t44OE8v/LBfNIopDG7UDgWXsrAZuv.pDAG2', 'Giáo viên ENGLISHAI', 1);
INSERT IGNORE INTO vai_tro_nguoi_dung (ma_nguoi_dung, ma_vai_tro)
SELECT u.ma, r.ma FROM nguoi_dung u CROSS JOIN cac_vai_tro r WHERE u.email='teacher@englishai.com' AND r.ten='teacher';
-- Create a cac_vai_tro by ten if the existing cac_vai_tro table uses different numeric IDs.
INSERT IGNORE INTO cac_vai_tro (ten, mo_ta) VALUES ('teacher', 'Giáo viên');
-- Repair the teacher cac_vai_tro assignment idempotently.
INSERT IGNORE INTO vai_tro_nguoi_dung (ma_nguoi_dung, ma_vai_tro)
SELECT u.ma, r.ma FROM nguoi_dung u CROSS JOIN cac_vai_tro r WHERE u.email='teacher@englishai.com' AND r.ten='teacher';
-- The starter catalog exists in this app's schema. Give its currently unassigned
-- khoa_hoc to the demo teacher while preserving explicitly assigned khoa_hoc.
UPDATE khoa_hoc SET ma_giao_vien=(SELECT ma FROM nguoi_dung WHERE email='teacher@englishai.com' LIMIT 1)
WHERE ma_giao_vien IS NULL
   OR ma_giao_vien=(SELECT ma FROM nguoi_dung WHERE email='admin@englishai.com' LIMIT 1);

CREATE TABLE IF NOT EXISTS yeu_cau_ho_tro_giao_vien (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_hoc_vien INT UNSIGNED NOT NULL,
    ma_giao_vien INT UNSIGNED NOT NULL,
    ma_khoa_hoc INT UNSIGNED NULL,
    ma_bai_hoc INT UNSIGNED NULL,
    chu_de_yeu_cau VARCHAR(200) NOT NULL,
    trang_thai ENUM('open','answered','closed') NOT NULL DEFAULT 'open',
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    KEY idx_support_teacher_status (ma_giao_vien,trang_thai,ngay_cap_nhat),
    KEY idx_support_student_updated (ma_hoc_vien,ngay_cap_nhat),
    CONSTRAINT fk_support_student FOREIGN KEY (ma_hoc_vien) REFERENCES nguoi_dung(ma) ON DELETE CASCADE,
    CONSTRAINT fk_support_teacher FOREIGN KEY (ma_giao_vien) REFERENCES nguoi_dung(ma) ON DELETE CASCADE,
    CONSTRAINT fk_support_course FOREIGN KEY (ma_khoa_hoc) REFERENCES khoa_hoc(ma) ON DELETE SET NULL,
    CONSTRAINT fk_support_lesson FOREIGN KEY (ma_bai_hoc) REFERENCES bai_hoc(ma) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tin_nhan_ho_tro_giao_vien (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_yeu_cau INT UNSIGNED NOT NULL,
    ma_nguoi_gui INT UNSIGNED NOT NULL,
    tin_nhan LONGTEXT NOT NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(ma),
    KEY idx_support_messages_request (ma_yeu_cau,ngay_tao),
    CONSTRAINT fk_support_message_request FOREIGN KEY (ma_yeu_cau) REFERENCES yeu_cau_ho_tro_giao_vien(ma) ON DELETE CASCADE,
    CONSTRAINT fk_support_message_sender FOREIGN KEY (ma_nguoi_gui) REFERENCES nguoi_dung(ma) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
