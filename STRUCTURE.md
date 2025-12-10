# 📐 Cấu Trúc Dự Án PowerGym

## Tổng Quan Cấu Trúc

```
quanlyphonggym/
├── app/                              # Thư mục chứa logic ứng dụng
│   ├── controllers/                  # Xử lý logic business (chưa tạo)
│   ├── models/                       # Các Model (BaseModel, Member, Equipment, Trainer)
│   │   ├── BaseModel.php            # Base class cho tất cả models
│   │   ├── Member.php               # Model quản lý hội viên
│   │   ├── Equipment.php            # Model quản lý thiết bị
│   │   └── Trainer.php              # Model quản lý PT
│   └── views/
│       └── layouts/                  # Layout tái sử dụng
│           ├── header.php            # Header chung (Navigation)
│           └── footer.php            # Footer chung
├── config/                          # Cấu hình chung
│   ├── database.php                 # Kết nối MySQL
│   └── helpers.php                  # Hàm trợ giúp toàn cục
├── public/                          # Tài nguyên tĩnh
│   ├── css/
│   │   └── style.css                # CSS tùy chỉnh toàn cục
│   └── js/
│       └── main.js                  # JavaScript toàn cục
├── index.php                        # Trang Dashboard (Tổng quan)
├── members.php                      # Quản lý Hội viên
├── trainers.php                     # Quản lý PT
├── equipment.php                    # Quản lý Thiết bị
├── services.php                     # Quản lý Dịch vụ (placeholder)
├── schedules.php                    # Quản lý Lịch tập (placeholder)
├── reports.php                      # Báo cáo Doanh thu (placeholder)
├── README.md                        # Hướng dẫn chính
├── STRUCTURE.md                     # File này
└── db.php                           # File cũ (có thể xóa)
```

## Chi Tiết Cấu Trúc

### 1️⃣ app/models/

**Mục đích**: Chứa các class Model để tương tác với database

#### BaseModel.php
```php
class BaseModel {
    // Methods: getAll(), getById(), create(), update(), delete(), count()
}
```
- Cung cấp các method CRUD cơ bản
- Các model khác extends từ class này

#### Member.php
```php
class Member extends BaseModel {
    // Thêm methods: getActiveMembers(), getExpiredMembers(), searchByName()
}
```

#### Equipment.php
```php
class Equipment extends BaseModel {
    // Thêm methods: getByStatus(), getMaintenanceNeeded()
}
```

#### Trainer.php
```php
class Trainer extends BaseModel {
    // Thêm methods: getAvailableTrainers(), getTrainerSchedule()
}
```

### 2️⃣ app/views/layouts/

**Mục đích**: Layout tái sử dụng cho toàn bộ trang

#### header.php
- Navigation bar với logo
- Menu chính
- Flash messages
- Open `<main>` tag

**Sử dụng**:
```php
$pageTitle = 'Tên Trang';
include 'app/views/layouts/header.php';
// Nội dung trang...
```

#### footer.php
- Footer chung
- Close `</main>` tag
- Script imports
- Close HTML

### 3️⃣ config/

#### database.php
- Hằng số cơ sở dữ liệu
- Tạo $pdo object
- Xử lý lỗi kết nối

#### helpers.php
- formatCurrency() - Format tiền VNĐ
- formatDate() - Format ngày dd/mm/yyyy
- getAll(), getById(), getCount() - Query helper
- setFlash(), getFlash() - Flash messages
- redirect() - Chuyển hướng

### 4️⃣ public/

#### css/style.css
Các class CSS reusable:
- `.card` - Card box
- `.btn`, `.btn-primary`, `.btn-danger` - Buttons
- `.table` - Bảng
- `.badge`, `.badge-success`, `.badge-danger` - Badges
- `.stat-card` - Card thống kê
- `.form-control`, `.form-label` - Form

#### js/main.js
- Chức năng chung
- confirmDelete() - Xác nhận xóa
- formatCurrency() - Format tiền

### 5️⃣ Trang Chính

#### index.php (Dashboard)
- Tổng quan hệ thống
- Thống kê 3 cột (Hội viên, PT, Thiết bị)
- Hành động nhanh (4 nút)
- 2 bảng: Gói tập sắp hết hạn, Thiết bị cần bảo trì

```
Luồng:
1. Require config & models
2. Khởi tạo model objects
3. Lấy dữ liệu
4. Include header
5. Hiển thị content
6. Include footer
```

#### members.php (Quản lý Hội viên)
**Actions**:
- `action=list` (mặc định) - Hiển thị danh sách
- `action=add` - Form thêm hội viên
- `action=edit` - Form chỉnh sửa
- `action=view` - Xem chi tiết (mở rộng)

**Features**:
- Tìm kiếm (name, phone, email)
- Add/Edit/Delete
- Status badges (Hoạt động/Hết hạn, Thanh toán)

#### trainers.php (Quản lý PT)
**Tương tự members.php**
- Danh sách PT hoạt động
- Thêm/Sửa/Xóa PT
- Hiển thị chuyên môn
- Stats cards

#### equipment.php (Quản lý Thiết bị)
**Features**:
- Filter tabs (Tất cả, Hoạt động, Sửa chữa)
- Cảnh báo bảo trì (màu đỏ nếu quá hạn)
- Add/Edit/Delete
- Quản lý ngày bảo trì

#### services.php, schedules.php, reports.php
- Placeholder cho phát triển sau

## 🔄 Luồng Xử Lý Típ Nhất

### Thêm Hành Động

```
POST /members.php
  ↓
Check $_POST['action'] = 'add'
  ↓
Validate & chuẩn bị $data
  ↓
$memberModel->create($data)
  ↓
Success → setFlash() → redirect('/members.php')
Fail → setFlash('error')
```

### Hiển Thị Danh Sách

```
GET /members.php
  ↓
$action = $_GET['action'] ?? 'list'
  ↓
if ($action === 'list'):
  Lấy $members = $memberModel->getAll()
  Include header
  Show table
  Include footer
endif;
```

### Edit Record

```
GET /members.php?action=edit&id=1
  ↓
Check isset($_GET['id'])
  ↓
$member = $memberModel->getById($_GET['id'])
  ↓
Include header
  ↓
Show form với existing data
```

## 📦 Cách Thêm Tính Năng Mới

### 1. Tạo Model (nếu cần)
```php
// app/models/NewModel.php
class NewModel extends BaseModel {
    protected $table = 'table_name';
    
    public function customMethod() {
        // Custom query
    }
}
```

### 2. Tạo View
```php
// newfeature.php
<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/app/models/NewModel.php';

$model = new NewModel($pdo);

// Xử lý POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ...
}

$pageTitle = 'Tên Tính Năng';
include __DIR__ . '/app/views/layouts/header.php';
?>
<!-- Nội dung -->
<?php include __DIR__ . '/app/views/layouts/footer.php'; ?>
```

### 3. Thêm Navigation Link
Sửa `app/views/layouts/header.php`:
```php
<a href="/newfeature.php" class="px-3 py-2 rounded hover:bg-blue-700">Tính năng</a>
```

## 🎨 CSS Classes

### Buttons
```html
<button class="btn btn-primary">Primary</button>
<button class="btn btn-secondary">Secondary</button>
<button class="btn btn-danger">Danger</button>
<button class="btn btn-sm">Small</button>
```

### Badges
```html
<span class="badge badge-success">Thành công</span>
<span class="badge badge-danger">Lỗi</span>
<span class="badge badge-warning">Cảnh báo</span>
<span class="badge badge-info">Thông tin</span>
```

### Forms
```html
<div class="form-group">
    <label class="form-label">Label</label>
    <input type="text" class="form-control">
</div>
```

### Cards
```html
<div class="card">
    <h2 class="text-lg font-bold">Title</h2>
    <!-- Content -->
</div>
```

## 🚀 Tiếp Theo

### Phase 2 - Tăng Cường
- [ ] Authentication (Login/Logout)
- [ ] User roles (Admin, Staff)
- [ ] Permissions

### Phase 3 - Báo Cáo
- [ ] Báo cáo doanh thu chi tiết
- [ ] Export PDF/Excel
- [ ] Charts & Graphs

### Phase 4 - Tối Ưu
- [ ] API RESTful
- [ ] Cache (Redis)
- [ ] Pagination
- [ ] Advanced Search

## 📝 Cách Tối Ưu Khi Phát Triển

1. **Tạo Model trước** - Thiết kế CSDL
2. **Tạo Layout** - Tái sử dụng header/footer
3. **Implement CRUD** - Add, Edit, Delete
4. **Add Search/Filter** - Nâng cao UX
5. **Styling** - CSS & UX polish
6. **Testing** - Kiểm tra toàn bộ

---

**Cập nhật**: December 2024  
**Version**: 2.0
