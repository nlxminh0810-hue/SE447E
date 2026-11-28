<?php
/**
 * Chuyển schema ENGLISHAI hiện có sang tên tiếng Việt, giữ lại dữ liệu.
 * Chạy từ terminal: C:\xampp\php\php.exe public/migrate_database_vietnamese.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Chi cho phep chay bang CLI.\n");
}

$db = new mysqli('localhost', 'root', '', 'englishai');
if ($db->connect_error) {
    fwrite(STDERR, "Khong ket noi duoc database: {$db->connect_error}\n");
    exit(1);
}
$db->set_charset('utf8mb4');

$tables = [
    'roles'=>'cac_vai_tro', 'users'=>'nguoi_dung', 'user_roles'=>'vai_tro_nguoi_dung',
    'user_profiles'=>'ho_so_nguoi_dung', 'courses'=>'khoa_hoc', 'lessons'=>'bai_hoc',
    'course_enrollments'=>'dang_ky_khoa_hoc', 'lesson_progress'=>'tien_do_bai_hoc',
    'tests'=>'bai_kiem_tra', 'questions'=>'cau_hoi', 'answers'=>'dap_an',
    'test_results'=>'ket_qua_bai_kiem_tra', 'chat_sessions'=>'phien_tro_chuyen',
    'chat_messages'=>'tin_nhan_tro_chuyen', 'teacher_support_requests'=>'yeu_cau_ho_tro_giao_vien',
    'teacher_support_messages'=>'tin_nhan_ho_tro_giao_vien', 'chatbot_configs'=>'cau_hinh_chatbot',
    'service_packages'=>'goi_dich_vu', 'transactions'=>'giao_dich', 'payments'=>'thanh_toan',
    'vocabulary'=>'tu_vung'
];
$columns = [
    'id'=>'ma', 'teacher_id'=>'ma_giao_vien', 'student_id'=>'ma_hoc_vien', 'course_id'=>'ma_khoa_hoc',
    'lesson_id'=>'ma_bai_hoc', 'user_id'=>'ma_nguoi_dung', 'role_id'=>'ma_vai_tro',
    'session_id'=>'ma_phien_tro_chuyen', 'request_id'=>'ma_yeu_cau', 'sender_id'=>'ma_nguoi_gui',
    'test_id'=>'ma_bai_kiem_tra', 'question_id'=>'ma_cau_hoi', 'package_id'=>'ma_goi_dich_vu',
    'created_at'=>'ngay_tao', 'updated_at'=>'ngay_cap_nhat', 'enrolled_at'=>'ngay_dang_ky',
    'completed_at'=>'ngay_hoan_thanh', 'order_index'=>'thu_tu', 'duration_minutes'=>'thoi_luong_phut',
    'full_name'=>'ho_ten', 'password_hash'=>'mat_khau_ma_hoa', 'thumbnail_url'=>'anh_bia_url',
    'promo_video_url'=>'video_gioi_thieu_url', 'phone_number'=>'so_dien_thoai', 'avatar_url'=>'anh_dai_dien_url',
    'is_correct'=>'la_dap_an_dung', 'is_active'=>'dang_hoat_dong', 'system_prompt'=>'huong_dan_he_thong',
    'api_key'=>'khoa_api', 'payment_method'=>'phuong_thuc_thanh_toan', 'reference_code'=>'ma_tham_chieu',
    'transaction_code'=>'ma_giao_dich', 'taken_at'=>'thoi_diem_lam_bai', 'submitted_at'=>'thoi_diem_nop_bai',
    'correct_answers'=>'so_dap_an_dung', 'total_questions'=>'tong_so_cau_hoi', 'duration_days'=>'thoi_han_ngay',
    'session_key'=>'khoa_phien', 'pronunciation'=>'phat_am', 'meaning'=>'nghia', 'example'=>'vi_du',
    'last_login'=>'lan_dang_nhap_cuoi', 'assigned_at'=>'ngay_phan_quyen', 'subject'=>'chu_de_yeu_cau',
    'video_url'=>'lien_ket_video', 'answers'=>'dap_an_json',
    'completed'=>'da_hoan_thanh', 'progress'=>'tien_do', 'description'=>'mo_ta', 'content'=>'noi_dung',
    'status'=>'trang_thai', 'topics'=>'chu_de', 'notes'=>'ghi_chu', 'username'=>'ten_dang_nhap',
    'title'=>'tieu_de', 'name'=>'ten', 'price'=>'gia', 'level'=>'trinh_do', 'duration'=>'thoi_luong',
    'type'=>'loai', 'bio'=>'gioi_thieu', 'address'=>'dia_chi', 'role'=>'vai_tro', 'message'=>'tin_nhan',
    'model'=>'mo_hinh', 'score'=>'diem', 'amount'=>'so_tien', 'paid_at'=>'ngay_thanh_toan', 'word'=>'tu'
];
$q = static function ($identifier) use ($db) { return '`' . $db->real_escape_string($identifier) . '`'; };
$existsTable = static function ($name) use ($db) {
    $value = $db->real_escape_string($name);
    $result = $db->query("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='{$value}' LIMIT 1");
    return $result && $result->num_rows > 0;
};

try {
    foreach ($tables as $old => $new) {
        if ($existsTable($old) && !$existsTable($new)) {
            if (!$db->query('RENAME TABLE ' . $q($old) . ' TO ' . $q($new))) {
                throw new RuntimeException($db->error);
            }
            echo "Da doi bang {$old} -> {$new}\n";
        }
    }

    foreach ($tables as $oldTable => $table) {
        if (!$existsTable($table)) continue;
        foreach ($columns as $old => $new) {
            $oldEsc = $db->real_escape_string($old);
            $newEsc = $db->real_escape_string($new);
            $result = $db->query("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='" . $db->real_escape_string($table) . "' AND column_name='{$oldEsc}' LIMIT 1");
            $target = $db->query("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='" . $db->real_escape_string($table) . "' AND column_name='{$newEsc}' LIMIT 1");
            if ($result && $result->num_rows && (!$target || !$target->num_rows)) {
                if (!$db->query('ALTER TABLE ' . $q($table) . ' RENAME COLUMN ' . $q($old) . ' TO ' . $q($new))) {
                    throw new RuntimeException("{$table}.{$old}: {$db->error}");
                }
                echo "Da doi cot {$table}.{$old} -> {$new}\n";
            }
        }
    }

    // Tên ảnh bìa khóa học cần tách khỏi URL ảnh đại diện hồ sơ người dùng.
    if ($existsTable('khoa_hoc')) {
        $legacy = $db->query("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='khoa_hoc' AND column_name='anh_dai_dien_url' LIMIT 1");
        $target = $db->query("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='khoa_hoc' AND column_name='anh_bia_url' LIMIT 1");
        if ($legacy && $legacy->num_rows && (!$target || !$target->num_rows)) {
            if (!$db->query('ALTER TABLE khoa_hoc RENAME COLUMN anh_dai_dien_url TO anh_bia_url')) {
                throw new RuntimeException('khoa_hoc.anh_dai_dien_url: ' . $db->error);
            }
        }
    }

    // Giá trị enum trạng thái hoàn thành cũng được Việt hóa tương ứng.
    if ($existsTable('dang_ky_khoa_hoc')) {
        $db->query("UPDATE dang_ky_khoa_hoc SET trang_thai='da_hoan_thanh' WHERE trang_thai='completed'");
        if (!$db->query("ALTER TABLE dang_ky_khoa_hoc MODIFY trang_thai ENUM('active','da_hoan_thanh','cancelled','pending') NOT NULL DEFAULT 'active'")) {
            throw new RuntimeException($db->error);
        }
    }
    echo "Hoan tat chuyen schema. Du lieu trong cac bang duoc giu nguyen.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Migration dung lai: {$error->getMessage()}\n");
    exit(1);
}
