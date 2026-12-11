# ENGLISHAI

Nền tảng học tiếng Anh trực tuyến với khóa học, bài học, bài kiểm tra và trợ lý Chat AI.

## Mục lục

- [Công nghệ sử dụng](#công-nghệ-sử-dụng)
- [1. Cài đặt công cụ](#1-cài-đặt-công-cụ)
- [2. Đưa mã nguồn vào thư mục chạy web](#2-đưa-mã-nguồn-vào-thư-mục-chạy-web)
- [3. Tạo database và nhập dữ liệu](#3-tạo-database-và-nhập-dữ-liệu)
- [4. Cấu hình kết nối database](#4-cấu-hình-kết-nối-database)
- [5. Khởi động ứng dụng trên web](#5-khởi-động-ứng-dụng-trên-web)
- [6. Tài khoản và các trang chính](#6-tài-khoản-và-các-trang-chính)
- [7. Bật Chat AI (tùy chọn)](#7-bật-chat-ai-tùy-chọn)
- [Khắc phục lỗi thường gặp](#khắc-phục-lỗi-thường-gặp)
- [Dừng ứng dụng](#dừng-ứng-dụng)

## Công nghệ sử dụng

- PHP và MySQL/MariaDB
- XAMPP (Apache, PHP, MySQL và phpMyAdmin) trên Windows
- PHP extension `mysqli`; extension `curl` chỉ cần nếu sử dụng Chat AI
- Không cần Composer để chạy ứng dụng

## 1. Cài đặt công cụ

1. Tải và cài [XAMPP](https://www.apachefriends.org/) dành cho Windows.
2. Mở **XAMPP Control Panel**. Ở các bước tiếp theo, bật **Apache** và **MySQL** bằng nút **Start**.
3. Mở `http://localhost/phpmyadmin/` để kiểm tra phpMyAdmin đã hoạt động.

> Nếu Apache không chạy vì cổng 80 đang được chương trình khác sử dụng, đóng chương trình đó hoặc cấu hình Apache dùng cổng khác. Nếu đổi cổng, URL cũng cần có cổng, ví dụ `http://localhost:8080/`.

## 2. Đưa mã nguồn vào thư mục chạy web

Giải nén hoặc sao chép toàn bộ dự án vào thư mục `htdocs` của XAMPP. Với XAMPP cài ở vị trí mặc định, cấu trúc cần có dạng:

```text
C:\xampp\htdocs\ENGLISHAI\
├── index.php
├── englishai.sql
├── Controller\
├── Core\
├── Model\
├── View\
├── bootstrap\
└── public\
```

Nếu dự án hiện nằm ở `E:\ENGLISHAI`, hãy sao chép cả thư mục `ENGLISHAI` vào `C:\xampp\htdocs\`. Không chỉ sao chép riêng `index.php`. Nếu bạn đổi tên thư mục dự án, hãy dùng tên mới trong URL ở các bước sau.

## 3. Tạo database và nhập dữ liệu

1. Trong XAMPP Control Panel, nhấn **Start** ở dòng **MySQL**.
2. Mở `http://localhost/phpmyadmin/`.
3. Chọn **New / Mới**, tạo database tên chính xác là `englishai`. Có thể chọn collation `utf8mb4_unicode_ci`.
4. Chọn database `englishai` ở thanh bên, mở tab **Import / Nhập**.
5. Chọn file `englishai.sql` trong thư mục dự án, giữ định dạng **SQL**, rồi nhấn **Import / Nhập** hoặc **Go / Thực hiện** ở cuối trang.
6. Khi nhập thành công, chọn database `englishai` và kiểm tra có các bảng như `nguoi_dung`, `khoa_hoc`, `bai_hoc`, `bai_kiem_tra` và `cau_hoi`.

Nên nhập file vào database mới. Nếu database đã có dữ liệu, hãy sao lưu trước khi nhập hoặc thay đổi schema.

## 4. Cấu hình kết nối database

Ứng dụng lấy thông tin kết nối từ `Model/DBConfig.php`. Giá trị mặc định phù hợp với cài đặt XAMPP mới:

| Thiết lập | Giá trị mặc định |
|---|---|
| Máy chủ | `localhost` |
| Tài khoản | `root` |
| Mật khẩu | để trống |
| Database | `englishai` |

Nếu MySQL của bạn dùng mật khẩu, cổng hoặc tài khoản khác, sửa các giá trị kết nối trong `Model/DBConfig.php` cho khớp. Không cần tạo file `.env` để cấu hình database.

## 5. Khởi động ứng dụng trên web

### Cách khuyến nghị: chạy bằng Apache của XAMPP

1. Xác nhận dự án đã nằm tại `C:\xampp\htdocs\ENGLISHAI`.
2. Trong XAMPP Control Panel, nhấn **Start** cho cả **Apache** và **MySQL**.
3. Mở trình duyệt và truy cập:

   **http://localhost/ENGLISHAI/**

Trang mặc định sẽ chuyển đến khu vực khóa học. Có thể mở trực tiếp:

**http://localhost/ENGLISHAI/?controller=course**

Nếu tên thư mục dự án hoặc cổng Apache khác, thay phần tương ứng trong URL.

### Cách khác: dùng PHP Development Server

Cách này hữu ích khi muốn chạy mã nguồn ở một thư mục khác mà không sao chép vào `htdocs`. MySQL vẫn phải đang chạy. Mở PowerShell tại thư mục dự án và chạy:

powershell
& "C:\xampp\php\php.exe" -S 127.0.0.1:8080 -t "E:\ENGLISHAI"

Admin: admin@englishai.com / admin123
Giáo viên: teacher@englishai.com / teacher123
Học viên: đăng ký trước một tài khoản mới để demo luồng học.

Nếu XAMPP hoặc dự án nằm ở đường dẫn khác, sửa đường dẫn `php.exe` và thư mục dự án trong lệnh. Giữ cửa sổ PowerShell mở trong khi chạy ứng dụng, sau đó truy cập:

**http://127.0.0.1:8080/**

Nhấn **Ctrl+C** trong PowerShell để dừng PHP Development Server. Nếu cổng `8080` đang được sử dụng, đổi `8080` trong lệnh và URL sang một cổng khác, chẳng hạn `8081`.

## 6. Tài khoản và các trang chính

File SQL có sẵn các tài khoản mẫu:

| Vai trò | Email / tên đăng nhập | Mật khẩu |
|---|---|---|
| Quản trị viên | `admin@englishai.com` | `admin123` |
| Giáo viên | `teacher@englishai.com` hoặc `teacher` | `teacher123` |

Hãy đổi mật khẩu mẫu trước khi đưa ứng dụng lên mạng hoặc dùng với dữ liệu thật. Người học có thể tạo tài khoản mới tại trang đăng ký.

Các trang chính (dùng tiền tố `http://localhost/ENGLISHAI/` khi chạy bằng Apache):

- Khóa học: `?controller=course`
- Danh sách khóa học: `?controller=course&action=list`
- Đăng ký: `?controller=auth&action=register`
- Đăng nhập: `?controller=auth&action=login`
- Chat AI: `?controller=chat`
- Khu vực quản trị: `?controller=admin`
- Khu vực giáo viên: `?controller=teacher`

Ví dụ, trang đăng nhập là `http://localhost/ENGLISHAI/?controller=auth&action=login`.

## 7. Bật Chat AI (tùy chọn)

Các chức năng học tập cơ bản không cần API key. Để sử dụng Chat AI:

1. Sao chép `.env.example` thành `.env` ngay trong thư mục gốc dự án.
2. Mở `.env`, chọn nhà cung cấp ở `AI_PROVIDER` (`gemini` hoặc `openai`) và điền API key tương ứng vào `GEMINI_API_KEY` hoặc `OPENAI_API_KEY`. Có thể cập nhật tên model ở `GEMINI_MODEL` hoặc `OPENAI_MODEL` nếu cần.
3. Bật extension `curl` trong `C:\xampp\php\php.ini` nếu chưa được bật: tìm `;extension=curl`, bỏ dấu `;` ở đầu dòng rồi lưu file.
4. Khởi động lại Apache trong XAMPP Control Panel.

Không chia sẻ hoặc đưa file `.env` chứa API key lên GitHub. Nếu không cấu hình API, các trang khác vẫn có thể sử dụng bình thường, nhưng tính năng Chat AI sẽ không hoạt động.

## Khắc phục lỗi thường gặp

| Lỗi / triệu chứng | Cách kiểm tra |
|---|---|
| Không mở được `localhost` | Đảm bảo Apache đang chạy; nếu Apache dùng cổng khác, thêm `:<cổng>` vào URL. |
| `Not Found` khi mở ứng dụng | Kiểm tra thư mục dự án nằm trong `htdocs` và URL dùng đúng tên thư mục, ví dụ `htdocs\ENGLISHAI` tương ứng với `/ENGLISHAI/`. |
| Không kết nối được database | Đảm bảo MySQL đang chạy và thông tin trong `Model/DBConfig.php` khớp với MySQL. |
| `Unknown database 'englishai'` | Tạo database `englishai`, sau đó nhập `englishai.sql` theo bước 3. |
| `Access denied for user 'root'` | Kiểm tra tài khoản và mật khẩu MySQL trong `Model/DBConfig.php`. |
| Báo thiếu bảng hoặc dữ liệu | Kiểm tra đã chọn đúng database `englishai` khi nhập file SQL. |
| Chat AI báo thiếu cURL | Bật `extension=curl` trong `php.ini`, sau đó khởi động lại Apache. |
| Trang trắng hoặc lỗi PHP | Kiểm tra URL và xem log tại `C:\xampp\apache\logs\error.log`. |

## Dừng ứng dụng

Khi dùng Apache, nhấn **Stop** ở các dòng **Apache** và **MySQL** trong XAMPP Control Panel khi không còn sử dụng ứng dụng. Khi dùng PHP Development Server, dừng server bằng **Ctrl+C** trong cửa sổ PowerShell; có thể dừng MySQL trong XAMPP nếu cũng không còn cần database.
