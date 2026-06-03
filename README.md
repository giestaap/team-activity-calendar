# 📅 Team Activity Calendar

A web-based team activity calendar for scheduling and tracking team events, featuring color-coded teams, multi-view calendar, and role-based access control.

![PHP](https://img.shields.io/badge/PHP-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-7952B3?style=flat&logo=bootstrap&logoColor=white)
![FullCalendar](https://img.shields.io/badge/FullCalendar-4285F4?style=flat&logo=google-calendar&logoColor=white)

---

## ✨ Fitur

- **Multi-view Calendar** — Tampilan Bulan, Minggu, Hari, dan Agenda menggunakan FullCalendar
- **Color-coded Teams** — Setiap tim memiliki warna unik untuk membedakan event
- **Agenda Hari Ini** — Sidebar menampilkan event yang jadwal hari ini secara real-time
- **Manajemen Event** — Tambah, edit, dan hapus event langsung dari kalender
- **Manajemen Tim** — Tambah tim baru beserta warna kustomnya
- **Role-based Access** — Role `superadmin` bisa kelola event & tim; role `admin` hanya bisa melihat
- **Manajemen User** — Superadmin bisa menambah user baru dari dalam aplikasi
- **Login System** — Autentikasi dengan username & password (password di-hash)

---

## 🛠️ Tech Stack

- **Backend:** PHP (Native)
- **Database:** MySQL
- **Frontend:** Bootstrap 5, FullCalendar 6, Font Awesome
- **Server:** Apache (via XAMPP)

---

## ⚙️ Requirements

- [XAMPP](https://www.apachefriends.org/) (PHP 8.x + Apache + MySQL)
- Browser modern (Chrome, Firefox, Edge)

---

## 🚀 Cara Menjalankan

### 1. Clone / Download Project

```bash
git clone https://github.com/username/team-activity-calendar.git
```

Atau download ZIP lalu extract.

### 2. Pindahkan ke Folder XAMPP

Salin folder `calendar` ke:

```
C:\xampp\htdocs\calendar
```

### 3. Import Database

1. Buka **phpMyAdmin** → `http://localhost/phpmyadmin`
2. Buat database baru bernama `calendar`
3. Buat tabel secara manual:

```sql
-- Tabel users
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('superadmin', 'admin') DEFAULT 'admin'
);

-- Tabel teams
CREATE TABLE teams (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  color VARCHAR(7) NOT NULL
);

-- Tabel events
CREATE TABLE events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  description TEXT,
  start DATETIME NOT NULL,
  end DATETIME NOT NULL,
  team_id INT,
  FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE SET NULL
);
```

### 4. Buat User Superadmin Pertama

Jalankan query ini di phpMyAdmin untuk membuat akun awal:

```sql
INSERT INTO users (username, password, role)
VALUES ('admin', '$2y$10$yourhashedpassword', 'superadmin');
```

> **Catatan:** Generate hash password PHP dengan `password_hash('passwordmu', PASSWORD_DEFAULT)` atau gunakan tool online.

### 5. Konfigurasi Koneksi Database

Pastikan di setiap file PHP yang menggunakan database, koneksi sudah sesuai:

```php
$conn = new mysqli('localhost', 'root', '', 'calendar');
```

### 6. Jalankan XAMPP

- Buka **XAMPP Control Panel**
- Start **Apache** dan **MySQL**

### 7. Akses di Browser

| Halaman | URL |
|---|---|
| Login | `http://localhost/calendar/login.php` |
| Kalender Utama | `http://localhost/calendar/index.php` |

---

## 📁 Struktur Folder

```
calendar/
├── events/
│   ├── add_event.php       # API tambah event
│   ├── edit_event.php      # API edit event
│   ├── delete_event.php    # API hapus event
│   ├── get_events.php      # API ambil semua event
│   └── get_event_by_id.php # API ambil event by ID
├── teams/
│   ├── add_team.php        # API tambah tim
│   ├── edit_team.php       # API edit tim
│   ├── delete_team.php     # API hapus tim
│   └── get_teams.php       # API ambil semua tim
├── users/
│   └── add_user.php        # API tambah user
├── index.php               # Halaman kalender utama
├── login.php               # Halaman login
├── logout.php              # Proses logout
├── app.js                  # Logic kalender (FullCalendar)
└── style.css               # Custom styling
```

---

## 🔐 Role & Akses

| Fitur | Superadmin | Admin |
|---|---|---|
| Lihat kalender | ✅ | ✅ |
| Tambah / Edit / Hapus Event | ✅ | ❌ |
| Tambah / Edit / Hapus Tim | ✅ | ❌ |
| Tambah User Baru | ✅ | ❌ |

---

## 📝 Catatan

- Project ini dibuat untuk keperluan pencatatan dan penjadwalan aktivitas tim
- Semua operasi event & tim hanya bisa dilakukan oleh superadmin
- Warna tim menggunakan format hex (contoh: `#ff0000`)
