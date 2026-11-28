-- ENGLISHAI initial database schema and sample data.
-- Import this file into MySQL/MariaDB (for vi_du through phpMyAdmin).
-- The script creates the database if needed and does not drop existing data.

CREATE DATABASE IF NOT EXISTS englishai
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE englishai;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cac_vai_tro (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ten VARCHAR(50) NOT NULL,
    mo_ta VARCHAR(255) NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    UNIQUE KEY uq_roles_name (ten)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nguoi_dung (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ten_dang_nhap VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL,
    mat_khau_ma_hoa VARCHAR(255) NOT NULL,
    ho_ten VARCHAR(150) NOT NULL,
    anh_dai_dien_url VARCHAR(255) NULL,
    trang_thai TINYINT(1) NOT NULL DEFAULT 1,
    lan_dang_nhap_cuoi DATETIME NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    UNIQUE KEY uq_users_username (ten_dang_nhap),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_status_created (trang_thai, ngay_tao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vai_tro_nguoi_dung (
    ma_nguoi_dung INT UNSIGNED NOT NULL,
    ma_vai_tro INT UNSIGNED NOT NULL,
    ngay_phan_quyen TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_nguoi_dung, ma_vai_tro),
    KEY idx_user_roles_role (ma_vai_tro),
    CONSTRAINT fk_user_roles_user FOREIGN KEY (ma_nguoi_dung) REFERENCES nguoi_dung (ma) ON DELETE CASCADE,
    CONSTRAINT fk_user_roles_role FOREIGN KEY (ma_vai_tro) REFERENCES cac_vai_tro (ma) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ho_so_nguoi_dung (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_nguoi_dung INT UNSIGNED NOT NULL,
    gioi_thieu TEXT NULL,
    so_dien_thoai VARCHAR(20) NULL,
    dia_chi TEXT NULL,
    anh_dai_dien_url VARCHAR(255) NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    UNIQUE KEY uq_user_profiles_user (ma_nguoi_dung),
    CONSTRAINT fk_user_profiles_user FOREIGN KEY (ma_nguoi_dung) REFERENCES nguoi_dung (ma) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS khoa_hoc (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_giao_vien INT UNSIGNED NULL,
    tieu_de VARCHAR(200) NOT NULL,
    mo_ta TEXT NULL,
    gia DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    trinh_do VARCHAR(80) NULL,
    anh_bia_url VARCHAR(255) NULL,
    trang_thai TINYINT(1) NOT NULL DEFAULT 1,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    UNIQUE KEY uq_courses_title (tieu_de),
    KEY idx_courses_teacher (ma_giao_vien),
    KEY idx_courses_status_updated (trang_thai, ngay_cap_nhat),
    CONSTRAINT fk_courses_teacher FOREIGN KEY (ma_giao_vien) REFERENCES nguoi_dung (ma) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Existing databases can apply course-video support without recreating tables.
ALTER TABLE khoa_hoc ADD COLUMN IF NOT EXISTS video_gioi_thieu_url VARCHAR(500) NULL AFTER anh_bia_url;

CREATE TABLE IF NOT EXISTS bai_hoc (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_khoa_hoc INT UNSIGNED NOT NULL,
    tieu_de VARCHAR(200) NOT NULL,
    mo_ta TEXT NULL,
    lien_ket_video VARCHAR(500) NULL,
    noi_dung LONGTEXT NULL,
    thoi_luong VARCHAR(50) NULL,
    loai VARCHAR(50) NULL,
    tien_do TINYINT UNSIGNED NOT NULL DEFAULT 0,
    chu_de LONGTEXT NULL,
    ghi_chu TEXT NULL,
    thu_tu INT NOT NULL DEFAULT 0,
    trang_thai TINYINT(1) NOT NULL DEFAULT 1,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    KEY idx_lessons_course_order (ma_khoa_hoc, trang_thai, thu_tu),
    CONSTRAINT fk_lessons_course FOREIGN KEY (ma_khoa_hoc) REFERENCES khoa_hoc (ma) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dang_ky_khoa_hoc (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_nguoi_dung INT UNSIGNED NOT NULL,
    ma_khoa_hoc INT UNSIGNED NOT NULL,
    trang_thai ENUM('active', 'da_hoan_thanh', 'cancelled', 'pending') NOT NULL DEFAULT 'active',
    ngay_dang_ky TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_hoan_thanh DATETIME NULL,
    PRIMARY KEY (ma),
    UNIQUE KEY uq_course_enrollment_user_course (ma_nguoi_dung, ma_khoa_hoc),
    KEY idx_course_enrollments_course_status (ma_khoa_hoc, trang_thai),
    CONSTRAINT fk_course_enrollments_user FOREIGN KEY (ma_nguoi_dung) REFERENCES nguoi_dung (ma) ON DELETE CASCADE,
    CONSTRAINT fk_course_enrollments_course FOREIGN KEY (ma_khoa_hoc) REFERENCES khoa_hoc (ma) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tien_do_bai_hoc (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_nguoi_dung INT UNSIGNED NOT NULL,
    ma_bai_hoc INT UNSIGNED NOT NULL,
    da_hoan_thanh TINYINT(1) NOT NULL DEFAULT 0,
    ngay_hoan_thanh DATETIME NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    KEY idx_lesson_progress_user_lesson (ma_nguoi_dung, ma_bai_hoc),
    CONSTRAINT fk_lesson_progress_user FOREIGN KEY (ma_nguoi_dung) REFERENCES nguoi_dung (ma) ON DELETE CASCADE,
    CONSTRAINT fk_lesson_progress_lesson FOREIGN KEY (ma_bai_hoc) REFERENCES bai_hoc (ma) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bai_kiem_tra (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_khoa_hoc INT UNSIGNED NOT NULL,
    ma_bai_hoc INT UNSIGNED NULL,
    tieu_de VARCHAR(200) NOT NULL,
    thoi_luong_phut INT UNSIGNED NOT NULL DEFAULT 15,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    KEY idx_tests_course_created (ma_khoa_hoc, ngay_tao),
    KEY idx_tests_lesson (ma_bai_hoc),
    CONSTRAINT fk_tests_course FOREIGN KEY (ma_khoa_hoc) REFERENCES khoa_hoc (ma) ON DELETE CASCADE,
    CONSTRAINT fk_tests_lesson FOREIGN KEY (ma_bai_hoc) REFERENCES bai_hoc (ma) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cau_hoi (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_bai_kiem_tra INT UNSIGNED NOT NULL,
    noi_dung TEXT NOT NULL,
    loai VARCHAR(50) NOT NULL DEFAULT 'single_choice',
    thu_tu INT NOT NULL DEFAULT 0,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    KEY idx_questions_test_order (ma_bai_kiem_tra, thu_tu),
    CONSTRAINT fk_questions_test FOREIGN KEY (ma_bai_kiem_tra) REFERENCES bai_kiem_tra (ma) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dap_an (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_cau_hoi INT UNSIGNED NOT NULL,
    noi_dung TEXT NOT NULL,
    la_dap_an_dung TINYINT(1) NOT NULL DEFAULT 0,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    KEY idx_answers_question (ma_cau_hoi),
    CONSTRAINT fk_answers_question FOREIGN KEY (ma_cau_hoi) REFERENCES cau_hoi (ma) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ket_qua_bai_kiem_tra (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_nguoi_dung INT UNSIGNED NOT NULL,
    ma_bai_kiem_tra INT UNSIGNED NOT NULL,
    diem DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    tong_so_cau_hoi INT UNSIGNED NOT NULL DEFAULT 0,
    so_dap_an_dung INT UNSIGNED NOT NULL DEFAULT 0,
    dap_an LONGTEXT NULL,
    thoi_diem_lam_bai DATETIME NULL,
    thoi_diem_nop_bai DATETIME NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    KEY idx_test_results_test_created (ma_bai_kiem_tra, ngay_tao),
    KEY idx_test_results_user_created (ma_nguoi_dung, ngay_tao),
    CONSTRAINT fk_test_results_user FOREIGN KEY (ma_nguoi_dung) REFERENCES nguoi_dung (ma) ON DELETE CASCADE,
    CONSTRAINT fk_test_results_test FOREIGN KEY (ma_bai_kiem_tra) REFERENCES bai_kiem_tra (ma) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS phien_tro_chuyen (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    khoa_phien VARCHAR(100) NOT NULL,
    ma_nguoi_dung INT UNSIGNED NULL,
    tieu_de VARCHAR(255) NOT NULL DEFAULT 'Cuoc tro chuyen moi',
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    UNIQUE KEY uq_chat_sessions_key (khoa_phien),
    KEY idx_chat_sessions_user_updated (ma_nguoi_dung, ngay_cap_nhat),
    CONSTRAINT fk_chat_sessions_user FOREIGN KEY (ma_nguoi_dung) REFERENCES nguoi_dung (ma) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tin_nhan_tro_chuyen (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_phien_tro_chuyen INT UNSIGNED NOT NULL,
    cac_vai_tro VARCHAR(30) NOT NULL,
    noi_dung LONGTEXT NOT NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    KEY idx_chat_messages_session_created (ma_phien_tro_chuyen, ngay_tao),
    CONSTRAINT fk_chat_messages_session FOREIGN KEY (ma_phien_tro_chuyen) REFERENCES phien_tro_chuyen (ma) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS cau_hinh_chatbot (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ten VARCHAR(100) NOT NULL,
    huong_dan_he_thong TEXT NULL,
    mo_hinh VARCHAR(150) NULL,
    khoa_api TEXT NULL,
    dang_hoat_dong TINYINT(1) NOT NULL DEFAULT 0,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    KEY idx_chatbot_configs_active (dang_hoat_dong, ma)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS goi_dich_vu (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ten VARCHAR(150) NOT NULL,
    mo_ta TEXT NULL,
    gia DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    thoi_han_ngay INT UNSIGNED NULL,
    trang_thai TINYINT(1) NOT NULL DEFAULT 1,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    KEY idx_service_packages_status (trang_thai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS giao_dich (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_nguoi_dung INT UNSIGNED NOT NULL,
    ma_goi_dich_vu INT UNSIGNED NULL,
    so_tien DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    trang_thai VARCHAR(30) NOT NULL DEFAULT 'pending',
    phuong_thuc_thanh_toan VARCHAR(50) NULL,
    ma_tham_chieu VARCHAR(120) NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    KEY idx_transactions_status_created (trang_thai, ngay_tao),
    KEY idx_transactions_user (ma_nguoi_dung),
    KEY idx_transactions_package (ma_goi_dich_vu),
    CONSTRAINT fk_transactions_user FOREIGN KEY (ma_nguoi_dung) REFERENCES nguoi_dung (ma) ON DELETE CASCADE,
    CONSTRAINT fk_transactions_package FOREIGN KEY (ma_goi_dich_vu) REFERENCES goi_dich_vu (ma) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS thanh_toan (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_nguoi_dung INT UNSIGNED NOT NULL,
    ma_khoa_hoc INT UNSIGNED NULL,
    so_tien DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    trang_thai VARCHAR(30) NOT NULL DEFAULT 'pending',
    phuong_thuc_thanh_toan VARCHAR(50) NULL,
    ma_giao_dich VARCHAR(120) NULL,
    ngay_thanh_toan DATETIME NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    KEY idx_payments_user_created (ma_nguoi_dung, ngay_tao),
    CONSTRAINT fk_payments_user FOREIGN KEY (ma_nguoi_dung) REFERENCES nguoi_dung (ma) ON DELETE CASCADE,
    CONSTRAINT fk_payments_course FOREIGN KEY (ma_khoa_hoc) REFERENCES khoa_hoc (ma) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tu_vung (
    ma INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tu VARCHAR(150) NOT NULL,
    nghia TEXT NOT NULL,
    phat_am VARCHAR(150) NULL,
    vi_du TEXT NULL,
    trinh_do VARCHAR(80) NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma),
    KEY idx_vocabulary_word (tu),
    KEY idx_vocabulary_level (trinh_do)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO cac_vai_tro (ma, ten, mo_ta) VALUES
    (1, 'admin', 'Quản trị toàn hệ thống'),
    (2, 'student', 'Học viên'),
    (3, 'teacher', 'Giáo viên');

-- Demo account: admin@englishai.com / admin123
INSERT IGNORE INTO nguoi_dung (ten_dang_nhap, email, mat_khau_ma_hoa, ho_ten, trang_thai) VALUES
    ('admin', 'admin@englishai.com', '$2y$10$Scmd6i.OFLSZkSkAmJ03J.V3jDbO8.D.bcL1i8Fgl6ncf3Y0aAItG', 'ENGLISHAI Admin', 1);

INSERT IGNORE INTO vai_tro_nguoi_dung (ma_nguoi_dung, ma_vai_tro)
SELECT ma, 1 FROM nguoi_dung WHERE email = 'admin@englishai.com';

-- Demo teacher account: teacher@englishai.com / teacher123
INSERT IGNORE INTO nguoi_dung (ten_dang_nhap, email, mat_khau_ma_hoa, ho_ten, trang_thai) VALUES
    ('teacher', 'teacher@englishai.com', '$2y$10$sQwZLZeKQ5MeH1fqa1t44OE8v/LBfNIopDG7UDgWXsrAZuv.pDAG2', 'Giáo viên ENGLISHAI', 1);

INSERT IGNORE INTO vai_tro_nguoi_dung (ma_nguoi_dung, ma_vai_tro)
SELECT u.ma, r.ma FROM nguoi_dung u CROSS JOIN cac_vai_tro r WHERE u.email = 'teacher@englishai.com' AND r.ten = 'teacher';

INSERT IGNORE INTO khoa_hoc (ma, tieu_de, mo_ta, gia, trinh_do, anh_bia_url, trang_thai) VALUES
    (1, 'TOEIC Intensive', 'Lộ trình luyện TOEIC tập trung vào kỹ năng nghe đọc, mẹo làm bài và tăng tốc độ xử lý đề.', 499000, 'All levels', 'public/images/toeic.jfif', 1),
    (2, 'IELTS Mastery', 'Khóa học chuyên sâu IELTS với chiến lược học theo band, Speaking chu_de và Writing templates.', 899000, 'Upper-Intermediate', 'public/images/ielts.jfif', 1),
    (3, 'B1 Communicative', 'Củng cố ngữ pháp, từ vựng và giao tiếp ở trình độ B1.', 299000, 'B1', 'public/images/b1.jfif', 1),
    (4, 'B2 Fluency', 'Nâng tốc độ phản xạ và khả năng diễn đạt tiếng Anh ở trình độ B2.', 399000, 'B2', 'public/images/b2.jfif', 1),
    (5, 'Reading Skills', 'Rèn luyện kỹ năng đọc hiểu và từ vựng theo ngữ cảnh.', 199000, 'Skill Practice', 'public/images/reading.jpg', 1),
    (6, 'Listening Skills', 'Luyện nghe theo chủ đề, bắt keyword và hiểu ý chính.', 199000, 'Skill Practice', 'public/images/listening.jpg', 1),
    (7, 'Writing Skills', 'Thực hành cấu trúc câu, đoạn văn và viết học thuật.', 199000, 'Skill Practice', 'public/images/writing.jpg', 1),
    (8, 'Speaking Skills', 'Luyện phản xạ nói, phát âm và giao tiếp tự tin.', 199000, 'Skill Practice', 'public/images/speak.jpg', 1);

INSERT IGNORE INTO bai_hoc (ma, ma_khoa_hoc, tieu_de, mo_ta, lien_ket_video, noi_dung, thoi_luong, loai, thu_tu, trang_thai) VALUES
    (1, 1, 'Welcome & Course Overview', 'Làm quen với lộ trình học, nền tảng và mục tiêu khóa học.', '', 'Bắt đầu bằng việc xác định mục tiêu TOEIC và cách theo dõi tiến độ học tập.', '12 phút', 'Lesson', 1, 1),
    (2, 1, 'Vocabulary Starter Pack', 'Từ vựng nền tảng theo chủ đề và cách ghi nhớ bằng ngữ cảnh.', '', 'Học từ mới qua ví dụ thực tế và ôn tập thường xuyên.', '18 phút', 'Practice', 2, 1),
    (3, 1, 'Listening Drill: Short Talks', 'Luyện nghe đoạn hội thoại ngắn và nhận biết từ khóa.', 'Nghe nhiều lần, ghi lại từ khóa và kiểm tra ý chính.', '20 phút', 'Audio + Test', 3, 1),
    (4, 1, 'Speaking Challenge', 'Thực hành mẫu câu, phản xạ và phát âm.', 'Trả lời thành tiếng, ghi âm và tự nghe lại để cải thiện.', '15 phút', 'Speaking', 4, 1),
    (5, 2, 'IELTS Study Roadmap', 'Làm quen với lộ trình và các kỹ năng IELTS.', 'Xác định band mục tiêu và chia thời gian luyện tập cho bốn kỹ năng.', '15 phút', 'Lesson', 1, 1),
    (6, 3, 'B1 Grammar and Vocabulary', 'Ôn ngữ pháp và từ vựng cốt lõi trình độ B1.', 'Học cấu trúc câu thông dụng và áp dụng vào giao tiếp hằng ngày.', '20 phút', 'Lesson', 1, 1),
    (7, 4, 'B2 Fluency Practice', 'Mở rộng vốn từ và luyện diễn đạt lưu loát.', 'Thực hành diễn đạt ý kiến bằng câu phức và từ nối phù hợp.', '20 phút', 'Lesson', 1, 1),
    (8, 5, 'Reading for Main Ideas', 'Tìm ý chính và thông tin quan trọng trong bài đọc.', 'Luyện skimming để nắm ý chính trước khi đọc chi tiết.', '15 phút', 'Practice', 1, 1),
    (9, 6, 'Listening for Keywords', 'Nhận biết từ khóa và ý chính khi nghe.', 'Đọc câu hỏi trước, sau đó chú ý từ khóa và từ đồng nghĩa.', '15 phút', 'Practice', 1, 1),
    (10, 7, 'Build a Clear Paragraph', 'Thực hành viết đoạn văn rõ ý và mạch lạc.', 'Sắp xếp câu chủ đề, ý hỗ trợ và câu kết luận thành một đoạn văn.', '20 phút', 'Practice', 1, 1),
    (11, 8, 'Everyday Speaking Practice', 'Luyện nói về các tình huống quen thuộc.', 'Trả lời câu hỏi bằng câu hoàn chỉnh và luyện phát âm rõ ràng.', '15 phút', 'Speaking', 1, 1);

INSERT IGNORE INTO bai_kiem_tra (ma, ma_khoa_hoc, ma_bai_hoc, tieu_de, thoi_luong_phut) VALUES
    (1, 1, 1, 'TOEIC Foundation Check', 15),
    (2, 2, 5, 'IELTS Study Roadmap Quiz', 15),
    (3, 3, 6, 'B1 Grammar Check', 15),
    (4, 4, 7, 'B2 Fluency Check', 15),
    (5, 5, 8, 'Reading Skills Check', 15),
    (6, 6, 9, 'Listening Skills Check', 15),
    (7, 7, 10, 'Writing Skills Check', 15),
    (8, 8, 11, 'Speaking Skills Check', 15);

INSERT IGNORE INTO cau_hoi (ma, ma_bai_kiem_tra, noi_dung, loai, thu_tu) VALUES
    (1, 1, 'Choose the correct form: She ____ to school every day.', 'single_choice', 1),
    (2, 2, 'Which four skills are assessed in IELTS?', 'single_choice', 1),
    (3, 3, 'Choose the correct sentence.', 'single_choice', 1),
    (4, 4, 'Which phrase is useful for giving an opinion?', 'single_choice', 1),
    (5, 5, 'What is skimming mainly used for?', 'single_choice', 1),
    (6, 6, 'What should you focus on when listening for keywords?', 'single_choice', 1),
    (7, 7, 'What is usually the main purpose of a topic sentence?', 'single_choice', 1),
    (8, 8, 'What is a good way to improve speaking fluency?', 'single_choice', 1);

INSERT IGNORE INTO dap_an (ma_cau_hoi, noi_dung, la_dap_an_dung) VALUES
    (1, 'go', 0), (1, 'goes', 1), (1, 'going', 0), (1, 'gone', 0),
    (2, 'Reading, Listening, Writing and Speaking', 1), (2, 'Grammar, Math, Science and History', 0), (2, 'Reading only', 0), (2, 'Writing and translation only', 0),
    (3, 'She do not like coffee.', 0), (3, 'She does not like coffee.', 1), (3, 'She does not likes coffee.', 0), (3, 'She not like coffee.', 0),
    (4, 'In my opinion, ...', 1), (4, 'Yesterday at 5 pm ...', 0), (4, 'At the station platform ...', 0), (4, 'Under the table ...', 0),
    (5, 'To understand the general idea quickly', 1), (5, 'To translate every tu', 0), (5, 'To memorize the last sentence', 0), (5, 'To avoid reading the passage', 0),
    (6, 'Important words that signal the information requested', 1), (6, 'Every sound equally', 0), (6, 'Only the speaker’s ten', 0), (6, 'The background music', 0),
    (7, 'To introduce the main idea of the paragraph', 1), (7, 'To list unrelated facts', 0), (7, 'To repeat the tieu_de only', 0), (7, 'To end the essay', 0),
    (8, 'Practice speaking regularly and review your recordings', 1), (8, 'Avoid speaking aloud', 0), (8, 'Memorize words without using them', 0), (8, 'Only study punctuation', 0);

INSERT IGNORE INTO cau_hinh_chatbot (ten, huong_dan_he_thong, mo_hinh, khoa_api, dang_hoat_dong) VALUES
    ('Gemini', 'You are a helpful English tutor. Explain clearly and encourage the learner to practice.', 'gemini-3.6-flash', NULL, 1);

INSERT IGNORE INTO goi_dich_vu (ma, ten, mo_ta, gia, thoi_han_ngay, trang_thai) VALUES
    (1, 'ENGLISHAI Premium', 'Gói dịch vụ mẫu; thanh toán chưa được tích hợp.', 0.00, 30, 1);

INSERT IGNORE INTO tu_vung (tu, nghia, phat_am, vi_du, trinh_do) VALUES
    ('improve', 'cải thiện', '/ɪmˈpruːv/', 'I want to improve my English.', 'A2'),
    ('confident', 'tự tin', '/ˈkɒnfɪdənt/', 'She feels confident when speaking English.', 'B1'),
    ('opportunity', 'cơ hội', '/ˌɒpəˈtjuːnəti/', 'This course is a good opportunity to practice.', 'B1');

-- Keep demo catalog khoa_hoc assigned to the demo teacher, including legacy admin ownership.
UPDATE khoa_hoc SET ma_giao_vien = (SELECT ma FROM nguoi_dung WHERE email = 'teacher@englishai.com' LIMIT 1)
WHERE ma_giao_vien IS NULL
   OR ma_giao_vien = (SELECT ma FROM nguoi_dung WHERE email = 'admin@englishai.com' LIMIT 1);
