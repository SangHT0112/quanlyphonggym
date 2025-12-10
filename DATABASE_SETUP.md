# 📚 Hướng dẫn Import Database

## ⚠️ Vấn đề Cũ
Database cũ bị lỗi cột `next_maintenance`, `type`, `quantity` không tồn tại trong bảng `equipment` và `trainers`.

## ✅ Giải pháp

Chúng ta có 2 file SQL được cập nhật:

### 1. **config.sql** (Khuyên dùng - Có dữ liệu mẫu)
- ✅ Schema đầy đủ với comments
- ✅ Index cho performance
- ✅ Dữ liệu mẫu (sample data)
- ✅ Tất cả bảng khớp với code

### 2. **quanlyphonggym_fixed.sql** (Phiên bản gọn)
- ✅ Schema cơ bản
- ✅ Có dữ liệu mẫu
- ✅ Đơn giản, dễ import

### 3. **quanlyphonggym.sql** (Cũ - Đã update)
- ✅ Phiên bản cập nhật
- ❌ Không có dữ liệu mẫu

---

## 🚀 Cách Import (Chọn 1 trong 3)

### **Cách 1: Dùng phpMyAdmin (Dễ nhất)**

1. Mở phpMyAdmin: `http://localhost/phpmyadmin`
2. Click tab **"Import"**
3. Chọn file `config.sql` hoặc `quanlyphonggym_fixed.sql`
4. Click **"Go"** để import
5. ✅ Xong! Database đã tạo xong

### **Cách 2: Dùng MySQL Command Line**

```powershell
# Mở PowerShell, chuyển tới thư mục project
cd "d:\A.Project\quanlyphonggym"

# Import database
mysql -u root -p < config.sql

# Nhập password MySQL (nếu có)
```

### **Cách 3: Dùng Workbench**

1. Mở MySQL Workbench
2. Kết nối tới Server
3. File → Open SQL Script
4. Chọn `config.sql`
5. Nhấn **"Execute"**

---

## 🔍 Xác Nhận Import Thành Công

Chạy lệnh sau trong MySQL để kiểm tra:

```sql
-- Kiểm tra database
USE quanlyphonggym;

-- Kiểm tra bảng
SHOW TABLES;

-- Kiểm tra cột equipment
DESC equipment;

-- Kiểm tra cột trainers
DESC trainers;

-- Kiểm tra dữ liệu
SELECT COUNT(*) FROM members;
SELECT COUNT(*) FROM trainers;
SELECT COUNT(*) FROM equipment;
```

## ✨ Dữ Liệu Mẫu Có Sẵn

Sau khi import, bạn sẽ có:

- **4 hội viên mẫu** (members)
- **4 PT mẫu** (trainers)
- **7 thiết bị mẫu** (equipment)
- **4 dịch vụ mẫu** (services)

## 🔧 Nếu Vẫn Lỗi

### Lỗi 1: "Database already exists"
```sql
DROP DATABASE IF EXISTS quanlyphonggym;
-- Rồi import lại
```

### Lỗi 2: "Access denied"
```powershell
# Chạy lệnh với super user
mysql -u root -p quanlyphonggym < config.sql
```

### Lỗi 3: "Unknown column"
- ✅ Xóa database cũ
- ✅ Import lại file `config.sql` mới

## 📄 Cấu trúc Bảng

```
members (Hội viên)
├── id, name, dob, gender, height, weight
├── phone, email (UNIQUE)
├── package_type, start_date, end_date
├── pt_sessions, payment_status
└── created_at

trainers (PT)
├── id, name, phone, email
├── specialization, status
└── created_at

equipment (Thiết bị)
├── id, name, type, quantity
├── status, last_maintenance, next_maintenance
└── created_at

services (Dịch vụ)
├── id, name, description, price
└── created_at

schedules (Lịch tập)
├── id, member_id, trainer_id
├── schedule_date, schedule_time, duration
├── exercises, notes, completed
├── created_at
└── Foreign Keys → members, trainers
```

## ✅ Kiểm Tra Lại Code

Sau khi import database, các lỗi trên sẽ được khắc phục:
- ✅ `Equipment.php` - sẽ tìm thấy cột `next_maintenance`
- ✅ `members.php` - sẽ hoạt động bình thường
- ✅ `trainers.php` - sẽ hoạt động bình thường
- ✅ `index.php` - Dashboard sẽ hiển thị dữ liệu đúng

---

**Hướng dẫn: December 2024**  
**Status: ✅ Ready to Use**
