<?php 

// Tạo class kết nối database
class Database {

    // Ánh xạ tương thích cho các truy vấn cũ sang tên bảng/cột tiếng Việt.
    private static $dbNames = [
        'id'=>'ma',
        'teacher_support_messages'=>'tin_nhan_ho_tro_giao_vien','teacher_support_requests'=>'yeu_cau_ho_tro_giao_vien',
        'course_enrollments'=>'dang_ky_khoa_hoc','chatbot_configs'=>'cau_hinh_chatbot','service_packages'=>'goi_dich_vu',
        'lesson_progress'=>'tien_do_bai_hoc','test_results'=>'ket_qua_bai_kiem_tra','chat_sessions'=>'phien_tro_chuyen',
        'chat_messages'=>'tin_nhan_tro_chuyen','user_profiles'=>'ho_so_nguoi_dung','user_roles'=>'vai_tro_nguoi_dung',
        'transactions'=>'giao_dich','vocabulary'=>'tu_vung','payments'=>'thanh_toan',
        'questions'=>'cau_hoi','lessons'=>'bai_hoc','courses'=>'khoa_hoc','tests'=>'bai_kiem_tra',
        'roles'=>'cac_vai_tro','users'=>'nguoi_dung','teacher_id'=>'ma_giao_vien','student_id'=>'ma_hoc_vien',
        'course_id'=>'ma_khoa_hoc','lesson_id'=>'ma_bai_hoc','user_id'=>'ma_nguoi_dung','role_id'=>'ma_vai_tro',
        'session_id'=>'ma_phien_tro_chuyen','request_id'=>'ma_yeu_cau','sender_id'=>'ma_nguoi_gui','test_id'=>'ma_bai_kiem_tra',
        'question_id'=>'ma_cau_hoi','package_id'=>'ma_goi_dich_vu','created_at'=>'ngay_tao','updated_at'=>'ngay_cap_nhat',
        'enrolled_at'=>'ngay_dang_ky','completed_at'=>'ngay_hoan_thanh','order_index'=>'thu_tu','duration_minutes'=>'thoi_luong_phut',
        'full_name'=>'ho_ten','password_hash'=>'mat_khau_ma_hoa','thumbnail_url'=>'anh_bia_url','promo_video_url'=>'video_gioi_thieu_url',
        'phone_number'=>'so_dien_thoai','avatar_url'=>'anh_dai_dien_url','is_correct'=>'la_dap_an_dung','is_active'=>'dang_hoat_dong',
        'system_prompt'=>'huong_dan_he_thong','api_key'=>'khoa_api','payment_method'=>'phuong_thuc_thanh_toan','reference_code'=>'ma_tham_chieu',
        'transaction_code'=>'ma_giao_dich','taken_at'=>'thoi_diem_lam_bai','submitted_at'=>'thoi_diem_nop_bai','correct_answers'=>'so_dap_an_dung',
        'total_questions'=>'tong_so_cau_hoi','duration_days'=>'thoi_han_ngay','session_key'=>'khoa_phien','pronunciation'=>'phat_am',
        'last_login'=>'lan_dang_nhap_cuoi','assigned_at'=>'ngay_phan_quyen','subject'=>'chu_de_yeu_cau','video_url'=>'lien_ket_video',
        'meaning'=>'nghia','example'=>'vi_du','completed'=>'da_hoan_thanh','progress'=>'tien_do','description'=>'mo_ta',
        'content'=>'noi_dung','status'=>'trang_thai','topics'=>'chu_de','notes'=>'ghi_chu','username'=>'ten_dang_nhap',
        'title'=>'tieu_de','name'=>'ten','price'=>'gia','level'=>'trinh_do','duration'=>'thoi_luong','type'=>'loai',
        'bio'=>'gioi_thieu','address'=>'dia_chi','role'=>'vai_tro','message'=>'tin_nhan','model'=>'mo_hinh','score'=>'diem',
        'amount'=>'so_tien','paid_at'=>'ngay_thanh_toan','word'=>'tu'
    ];

    public static function translateDatabaseNames($sql) {
        $parts = preg_split("/('(?:\\\\\\\\.|[^'])*'|\"(?:\\\\\\\\.|[^\"])*\")/s", $sql, -1, PREG_SPLIT_DELIM_CAPTURE);
        $translated = '';
        foreach ($parts as $index => $part) {
            if ($index % 2 === 1) {
                $context = substr($translated, -80);
                $value = substr($part, 1, -1);
                if (preg_match('/(?:table_name|TABLE_NAME)\\s*=\\s*$/i', $context)) {
                    $value = self::$dbNames[$value] ?? $value;
                    if ($value === 'answers') $value = 'dap_an';
                } elseif (preg_match('/(?:column_name|COLUMN_NAME)\\s*=\\s*$/i', $context) || preg_match('/\\bLIKE\\s*$/i', $context)) {
                    $value = self::$dbNames[$value] ?? $value;
                    if ($value === 'answers') $value = 'dap_an_json';
                } elseif ($value === 'completed') {
                    $value = 'da_hoan_thanh';
                }
                $translated .= $part[0] . $value . $part[strlen($part) - 1];
                continue;
            }
            $part = preg_replace('/\\b(FROM|JOIN|INTO|UPDATE|TABLE)\\s+answers\\b/i', '$1 dap_an', $part);
            $part = preg_replace('/\\banswers(?=\\s*(?:,|\\)|=|FROM\\b))/i', 'dap_an_json', $part);
            foreach (self::$dbNames as $english => $vietnamese) {
                $part = preg_replace('/\\b' . preg_quote($english, '/') . '\\b/i', $vietnamese, $part);
            }
            $translated .= $part;
        }
        return $translated;
    }

    public static function queryCompatible($connection, $sql) {
        $result = $connection->query(self::translateDatabaseNames($sql));
        return $result instanceof mysqli_result ? new DatabaseQueryResult($result) : $result;
    }

    public static function normalizeDatabaseRow($data) {
        if (!is_array($data)) return $data;
        $reverse = array_flip(self::$dbNames);
        $reverse['dap_an_json'] = 'answers';
        foreach ($data as $key => $value) {
            if (isset($reverse[$key])) {
                unset($data[$key]);
                $data[$reverse[$key]] = $value;
            } elseif (($key === 'Field' || $key === 'column_name') && isset($reverse[$value])) {
                $data[$key] = $reverse[$value];
            }
        }
        return $data;
    }

    private $hostname = 'localhost';
    private $username = 'root';
    private $pass = '';
    private $dbname = 'englishai';

    protected $conn = NULL;
    private $result = NULL;

    public function connect() {
        $this->conn = new mysqli($this->hostname, $this->username, $this->pass, $this->dbname);
        if ($this->conn->connect_error) {
            echo "Lỗi kết nối: " . $this->conn->connect_error;
        } else {
            mysqli_set_charset($this->conn, 'utf8mb4');
        }
        return $this->conn;
    }

    // Hàm thực thi câu lệnh SQL
    public function execute($sql) {
        $sql = self::translateDatabaseNames($sql);
        $this->result = $this->conn->query($sql);
        if (!$this->result) {
            die("SQL ERROR: " . $this->conn->error . "<br>QUERY: " . $sql);
        }
        return $this->result;
    }

    // Lấy 1 dòng dữ liệu
    public function getData() {
        if ($this->result) {
            $data = mysqli_fetch_assoc($this->result);
            if ($data === null) {
                $data = [];
            } else {
                $data = self::normalizeDatabaseRow($data);
            }
        } else {
            $data = [];
        }
        return $data;
    }

    // Lấy tất cả dữ liệu từ bảng
    public function getAllData($table) {
        $sql = "SELECT * FROM $table";
        $this->execute($sql);
        $data = [];
        while ($row = $this->getData()) {
            $data[] = $row;
        }
        return $data;
    }

    // Lấy dữ liệu với điều kiện WHERE
    public function getDataWhere($table, $where) {
        $sql = "SELECT * FROM $table WHERE $where";
        $this->execute($sql);
        return $this->getData();
    }

    // Insert dữ liệu
    public function insert($table, $data) {
        $columns = implode(", ", array_keys($data));
        $values = "'" . implode("', '", array_values($data)) . "'";
        $sql = "INSERT INTO $table ($columns) VALUES ($values)";
        return $this->execute($sql);
    }

    // Update dữ liệu
    public function update($table, $data, $where) {
        $set = [];
        foreach ($data as $key => $value) {
            $set[] = "$key = '$value'";
        }
        $setClause = implode(", ", $set);
        $sql = "UPDATE $table SET $setClause WHERE $where";
        return $this->execute($sql);
    }

    // Delete dữ liệu
    public function delete($table, $where) {
        $sql = "DELETE FROM $table WHERE $where";
        return $this->execute($sql);
    }

    // Lấy số lượng bản ghi
    public function countData($table, $where = "") {
        $sql = "SELECT COUNT(*) as count FROM $table";
        if ($where) {
            $sql .= " WHERE $where";
        }
        $this->execute($sql);
        $result = $this->getData();
        return $result['count'];
    }

    // Escape string for safe use in queries
    public function escapeString($str) {
        if ($this->conn === NULL) $this->connect();
        return $this->conn->real_escape_string($str);
    }

    public function getInsertId() {
        if ($this->conn === NULL) $this->connect();
        return (int)$this->conn->insert_id;
    }
}

class DatabaseQueryResult {
    private $result;
    public $num_rows;
    public function __construct($result) { $this->result = $result; $this->num_rows = $result->num_rows; }
    public function fetch_assoc() { return Database::normalizeDatabaseRow($this->result->fetch_assoc()); }
    public function fetch_row() { return $this->result->fetch_row(); }
    public function fetch_all($mode = MYSQLI_ASSOC) {
        $rows = $this->result->fetch_all($mode);
        return $mode === MYSQLI_ASSOC ? array_map([Database::class, 'normalizeDatabaseRow'], $rows) : $rows;
    }
}

?>
