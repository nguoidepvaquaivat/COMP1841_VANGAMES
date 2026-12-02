# VANGAMES

<p align="center">
  <img src="images/vangames-hero.png" alt="VANGAMES — Game discovery platform" width="100%" />
</p>

<p align="center">
  <strong>Khám phá game hay. Viết review thật. Kết nối cộng đồng.</strong>
</p>

<p align="center">
  <a href="#tính-năng">Tính năng</a> ·
  <a href="#cài-đặt">Cài đặt</a> ·
  <a href="#cơ-sở-dữ-liệu">Cơ sở dữ liệu</a> ·
  <a href="#cấu-trúc-dự-án">Cấu trúc</a>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8+" />
  <img src="https://img.shields.io/badge/MySQL-8%2B-4479A1?style=flat-square&logo=mysql&logoColor=white" alt="MySQL 8+" />
  <img src="https://img.shields.io/badge/XAMPP-ready-FB7A24?style=flat-square&logo=xampp&logoColor=white" alt="XAMPP ready" />
  <img src="https://img.shields.io/badge/license-MIT-34A853?style=flat-square" alt="MIT License" />
</p>

---

## Về dự án

**VANGAMES** là nền tảng catalogue game và cộng đồng review được xây dựng cho học phần **COMP1841**. Người chơi có thể khám phá game, tìm kiếm theo thể loại, lưu game yêu thích, đánh giá trải nghiệm và theo dõi hoạt động của cộng đồng. Khu vực quản trị tập trung giúp vận hành catalogue, review và yêu cầu hỗ trợ.

> Giao diện được tối ưu cho trải nghiệm gaming hiện đại: nội dung trực quan, điều hướng rõ ràng và thao tác nhanh trên cả desktop lẫn mobile.

## Tính năng

| Khu vực | Khả năng |
| --- | --- |
| 🎮 **Khám phá game** | Catalogue, trang chi tiết, ảnh bìa, nội dung nổi bật và bộ lọc theo danh mục. |
| 🔎 **Tìm kiếm & lọc** | Duyệt game theo từ khóa, thể loại và các tiêu chí khám phá. |
| ⭐ **Review cộng đồng** | Viết, chỉnh sửa, xóa review; hiển thị đánh giá và tương tác với bài viết. |
| ❤️ **Thư viện cá nhân** | Lưu game yêu thích và quản lý danh sách muốn theo dõi. |
| 👤 **Tài khoản** | Đăng ký, đăng nhập, đặt lại mật khẩu và phân quyền người dùng. |
| 🔔 **Thông báo** | Cập nhật trạng thái yêu cầu hỗ trợ ngay trong tài khoản. |
| 🛡️ **Quản trị** | Quản lý game, review, người dùng, yêu cầu liên hệ và kiểm duyệt nội dung. |
| ✉️ **Hỗ trợ qua email** | Form liên hệ gửi email SMTP bằng PHPMailer đến quản trị viên. |

## Công nghệ

- **Backend:** PHP 8+ với PDO và prepared statements
- **Database:** MySQL / MariaDB, mã hóa `utf8mb4`
- **Frontend:** HTML5, CSS3, JavaScript thuần
- **Email:** PHPMailer qua SMTP
- **Môi trường phát triển:** XAMPP (Apache + MySQL)

## Cài đặt

### 1. Yêu cầu

- XAMPP có Apache và MySQL/MariaDB
- PHP 8.0 trở lên
- [Composer](https://getcomposer.org/) để cài PHPMailer

### 2. Đặt dự án vào XAMPP

Clone repository hoặc sao chép source vào thư mục `htdocs`:

```bash
cd /Applications/XAMPP/xamppfiles/htdocs
git clone https://github.com/nguoidepvaquaivat/COMP1841_VANGAMES.git cw
```

Khởi động **Apache** và **MySQL** trong XAMPP, sau đó mở:

```text
http://localhost/cw/
```

### 3. Cài dependencies

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/cw
composer install
```

### 4. Cấu hình database

Kết nối MySQL hiện được thiết lập trong [`includes/DatabaseConnection.php`](includes/DatabaseConnection.php). Mặc định ứng dụng sử dụng:

```text
Host:     127.0.0.1
Port:     3306
Database: vangames
User:     root
Password: (trống)
```

Nếu cấu hình XAMPP của bạn khác, hãy cập nhật các giá trị này trước khi chạy ứng dụng.

## Cơ sở dữ liệu

Tạo database mới:

```sql
CREATE DATABASE vangames CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Sau đó import các file trong thư mục [`data/`](data/) bằng phpMyAdmin hoặc MySQL CLI. Thứ tự khuyến nghị:

1. `vangames_schema.sql`
2. `vangames_auth.sql`
3. `vangames_rbac_migration.sql`
4. `vangames_features.sql`
5. Các migration `vangames_*_migration.sql` còn lại
6. `vangames_catalogue_expansion.sql`
7. Các file seed `vangames_*_seed.sql` để có dữ liệu demo

Ví dụ với MySQL CLI:

```bash
mysql -u root -p vangames < data/vangames_schema.sql
mysql -u root -p vangames < data/vangames_auth.sql
mysql -u root -p vangames < data/vangames_rbac_migration.sql
```

## Cấu hình email

Chức năng liên hệ sử dụng SMTP. Tạo file `.env` từ mẫu:

```bash
cp .env.example .env
```

Điền thông tin SMTP trong `.env`:

```dotenv
MAIL_DRIVER=smtp
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_ENCRYPTION=tls
SMTP_USERNAME=your-email@example.com
SMTP_PASSWORD=your-app-password
MAIL_FROM_ADDRESS=your-email@example.com
MAIL_FROM_NAME=VANGAMES
MAIL_ADMIN_ADDRESS=admin@example.com
```

> Không commit file `.env`. File này đã được thêm vào `.gitignore` để bảo vệ thông tin đăng nhập.

## Cấu trúc dự án

```text
.
├── assets/             # CSS và tài nguyên giao diện
├── data/               # Schema, migration và dữ liệu mẫu MySQL
├── images/             # Hero image, cover game và hình minh họa
├── includes/           # Kết nối DB, xác thực, mail và thông báo
├── templates/          # Giao diện PHP tái sử dụng
├── tests/              # Test và kết quả kiểm thử
├── videos/             # Media cho khu vực hero
├── index.php           # Trang chủ
├── games.php           # Catalogue game
├── game.php            # Chi tiết game
├── reviews.php         # Cộng đồng review
├── library.php         # Thư viện cá nhân
└── admin.php           # Dashboard quản trị
```

## Kiểm thử

Chạy bộ kiểm thử PHP từ thư mục dự án:

```bash
php tests/run.php
```

Kết quả kiểm thử gần nhất được lưu tại [`tests/latest-test-results.json`](tests/latest-test-results.json).

## Bảo mật & lưu ý triển khai

- Không đưa `.env`, mật khẩu SMTP hoặc thông tin production lên GitHub.
- Dùng mật khẩu ứng dụng (App Password) nếu cấu hình Gmail SMTP.
- Phân quyền admin chỉ nên cấp cho tài khoản tin cậy.
- Sao lưu database trước khi chạy migration trên môi trường đang sử dụng.

## License

Dự án được phát hành theo [MIT License](LICENSE).

<p align="center">Made for COMP1841 · <strong>VANGAMES</strong></p>
