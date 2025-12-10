# 💪 PowerGym - Phần mềm Quản lý Phòng Tập

Một hệ thống quản lý phòng tập GYM hiện đại, được xây dựng với PHP, MySQL và Tailwind CSS.

## 📁 Cấu trúc Dự án

```
quanlyphonggym/
├── app/                          # Thư mục ứng dụng
│   ├── controllers/              # Xử lý logic ứng dụng
│   ├── models/                   # Các model (BaseModel, Member, Equipment, Trainer)
│   └── views/
│       └── layouts/              # Layout chung (header, footer)
├── config/                       # Cấu hình
│   ├── database.php              # Kết nối CSDL
│   └── helpers.php               # Hàm trợ giúp
├── public/                       # Tài nguyên công cộng
│   ├── css/
│   │   └── style.css             # CSS chung
│   └── js/
│       └── main.js               # JavaScript chung
├── index.php                     # Trang chính (Dashboard)
├── members.php                   # Quản lý hội viên
├── trainers.php                  # Quản lý huấn luyện viên
├── equipment.php                 # Quản lý thiết bị
├── services.php                  # Quản lý dịch vụ
├── schedules.php                 # Quản lý lịch tập
├── reports.php                   # Báo cáo doanh thu
└── db.php                        # File cũ (có thể xóa)
```

## 🎨 Thiết kế & Tính năng

### Dashboard (Tổng quan)
- 📊 Thống kê hội viên (tổng, hoạt động, hết hạn)
- 👥 Số lượng PT
- ⚙️ Quản lý thiết bị
- 🚀 Hành động nhanh (Thêm hội viên, PT, thiết bị, dịch vụ)
- ⚠️ Cảnh báo gói tập sắp hết hạn
- 🔧 Thiết bị cần bảo trì

### Quản lý Hội viên
- ✅ Thêm/Sửa/Xóa hội viên
- 🔍 Tìm kiếm (theo tên, SĐT, email)
- 📋 Xem danh sách đầy đủ
- 💳 Quản lý gói tập (Tháng, 3 tháng, 6 tháng, 1 năm)
- 💰 Trạng thái thanh toán
- 📊 Lọc hội viên đang hoạt động / Hết hạn

### Quản lý PT (Huấn luyện viên)
- ➕ Thêm mới PT
- ✏️ Chỉnh sửa thông tin
- 🗑️ Xóa
- 📅 Lịch tập của PT

### Quản lý Thiết bị
- ⚙️ Danh sách thiết bị
- 🔧 Thông tin bảo trì
- 📊 Trạng thái hoạt động

### Quản lý Dịch vụ
- 💪 Dịch vụ bổ sung
- 💰 Giá dịch vụ

### Báo cáo
- 📈 Doanh thu theo tháng/năm
- 📊 Thống kê hội viên

## 🚀 Khởi động Nhanh

### 1. Chuẩn bị Cơ sở dữ liệu

Tạo database và các bảng cần thiết. Chạy các câu lệnh SQL trong `config.sql` hoặc sử dụng phpMyAdmin.

### 2. Cập nhật Thông tin Kết nối

Sửa file `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'quanlyphonggym');
```

### 3. Khởi chạy Ứng dụng

```bash
php -S localhost:8000
```

Mở trình duyệt: `http://localhost:8000`

## 📊 Cấu trúc Cơ sở Dữ liệu

### Bảng members
```sql
CREATE TABLE members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    dob DATE,
    gender VARCHAR(20),
    height DECIMAL(5,2),
    weight DECIMAL(5,2),
    phone VARCHAR(20),
    email VARCHAR(100),
    package_type VARCHAR(50),
    start_date DATE,
    end_date DATE,
    pt_sessions INT DEFAULT 0,
    payment_status VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Bảng trainers
```sql
CREATE TABLE trainers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    specialization VARCHAR(100),
    status VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Bảng equipment
```sql
CREATE TABLE equipment (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    type VARCHAR(50),
    quantity INT,
    status VARCHAR(20),
    last_maintenance DATE,
    next_maintenance DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Bảng services
```sql
CREATE TABLE services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Bảng schedules
```sql
CREATE TABLE schedules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    trainer_id INT,
    member_id INT,
    schedule_date DATE,
    schedule_time TIME,
    duration INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trainer_id) REFERENCES trainers(id),
    FOREIGN KEY (member_id) REFERENCES members(id)
);
```

## 🎯 Cải tiến từ Phiên bản Cũ

| Tính năng | Cũ | Mới |
|-----------|-----|-----|
| **Cấu trúc** | File dẻo lẻo | MVC (Models, Views, Controllers) |
| **Giao diện** | Cơ bản, không nhất quán | Tailwind CSS, hiện đại |
| **Tái sử dụng** | Lặp lại mã | Layout chung (header/footer) |
| **Lỗi xử lý** | Đơn sơ | Flash messages, try-catch |
| **Tìm kiếm** | Không có | Tìm kiếm nâng cao |
| **Thống kê** | Cơ bản | Dashboard đầy đủ |
| **Model** | Hàm rời rạc | Class models tổ chức |
| **Bảo trì** | Khó khăn | Dễ dàng mở rộng |

## 🔒 Bảo mật

- [ ] Thêm authentication (đăng nhập/đăng xuất)
- [ ] Mã hóa mật khẩu (bcrypt)
- [ ] Kiểm tra quyền hạn (Admin, Staff)
- [ ] Escape đầu vào (SQL Injection)
- [ ] CSRF tokens

## 📝 Tiếp theo

1. **Authentication** - Thêm hệ thống đăng nhập
2. **Reports** - Báo cáo doanh thu chi tiết
3. **API** - RESTful API cho mobile app
4. **Notifications** - Thông báo gói tập sắp hết
5. **Backup** - Sao lưu dữ liệu

## 💡 Mẹo Phát triển

### Thêm trang mới
1. Tạo model trong `app/models/`
2. Tạo controller nếu cần
3. Tạo view PHP
4. Thêm link vào navigation header

### Thêm công năng đơn giản
- Sửa file model `BaseModel.php` (nếu cần custom query)
- Tạo form trong file PHP
- Xử lý POST request

## 📞 Hỗ trợ

Nếu gặp lỗi, kiểm tra:
- Kết nối CSDL (`config/database.php`)
- Tên bảng trong model
- Quyền thư mục `public/`

---

**Phiên bản**: 2.0  
**Cập nhật**: December 2024  
**Tác giả**: PowerGym Team
