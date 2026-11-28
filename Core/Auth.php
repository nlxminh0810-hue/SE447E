<?php

class Auth {

    // Kiểm tra người dùng đã đăng nhập chưa
    public static function requireLogin() {
        if (!isset($_SESSION['user'])) {
            $query = trim((string)($_SERVER['QUERY_STRING'] ?? ''));
            $requestedUrl = $query !== '' ? '?' . $query : '?controller=course';
            header('Location: ?controller=auth&action=login&next=' . urlencode($requestedUrl));
            exit;
        }
    }

    // Kiểm tra quyền Admin
    public static function requireAdmin() {
        self::requireLogin();
        if (!self::isAdmin()) {
            die("Bạn không có quyền truy cập trang này!");
        }
    }

    // Kiểm tra quyền Học Viên
    public static function requireStudent() {
        self::requireLogin();
        if (!self::isStudent()) {
            die("Chỉ học viên mới có thể truy cập!");
        }
    }

    public static function requireTeacher() {
        self::requireLogin();
        if (!self::isTeacher()) {
            http_response_code(403);
            die("Bạn không có quyền truy cập khu vực giáo viên.");
        }
    }

    // Kiểm tra đã đăng nhập hay chưa
    public static function isLoggedIn() {
        return isset($_SESSION['user']);
    }

    // Lấy thông tin user
    public static function getUser() {
        return $_SESSION['user'] ?? null;
    }

    // Lấy roles của user
    public static function getRole() {
        return $_SESSION['user']['roles'] ?? ($_SESSION['user']['role_id'] ?? null);
    }

    // Kiểm tra là Admin
    public static function isAdmin() {
        return isset($_SESSION['user']) && (($_SESSION['user']['roles'] ?? null) == 1 || ($_SESSION['user']['role_id'] ?? null) == 1);
    }

    // Kiểm tra là Học Viên
    public static function isStudent() {
        return isset($_SESSION['user']) && (($_SESSION['user']['roles'] ?? null) == 2 || ($_SESSION['user']['role_id'] ?? null) == 2);
    }

    public static function isTeacher() {
        return isset($_SESSION['user']) && (($_SESSION['user']['roles'] ?? null) == 3 || ($_SESSION['user']['role_id'] ?? null) == 3 || ($_SESSION['user']['role_name'] ?? null) === 'teacher');
    }

    // Đăng xuất
    public static function logout() {
        session_destroy();
        header("location:?controller=auth&action=login");
        exit;
    }
}

?>
