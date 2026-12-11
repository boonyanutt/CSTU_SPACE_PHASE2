> สำหรับการติดตั้งใหม่ ให้คัดลอก `.env.docker` ไปเป็น `.env` ที่รากโปรเจกต์ กำหนด `DB_PASSWORD` และ `MYSQL_APP_PASSWORD` เป็นค่าที่สร้างสำหรับเครื่องของตนเอง โดยรันคำสั่ง Compose จากโฟลเดอร์ `docker` หลังเริ่มบริการให้สร้าง `APP_KEY` สำหรับการติดตั้งใหม่ และใช้ `php artisan migrate --seed` เพื่อสร้าง schema และข้อมูลอ้างอิง บัญชีผู้ดูแลต้องจัดเตรียมแยกจากข้อมูลอ้างอิง สำหรับระบบเดิมให้ใช้ค่าเดิมของฐานข้อมูลและ `APP_KEY` ในไฟล์ท้องถิ่นเพื่อรักษาการใช้งานเดิม
>
> การปิดบริการตามปกติให้ใช้ `docker compose --env-file ../.env down` เพื่อเก็บ volume ฐานข้อมูลไว้

# CSTU Space — ระบบจัดการโครงงานนักศึกษา

> **Branch:** `CSTU-SPACE-dev` — development branch สำหรับฟีเจอร์ใหม่และการทดสอบ
> **Base branch:** `main` (production)

**CSTU Space** เป็นระบบจัดการโครงงานพิเศษ (CS303 / CS403) สำหรับภาควิชาวิทยาการคอมพิวเตอร์ รองรับ workflow ตั้งแต่นักศึกษาสร้างกลุ่ม เสนอหัวข้อ ส่งรายงาน จนถึงอาจารย์ประเมินคะแนน

---

## What's New in This Branch

- **Dynamic Evaluation Criteria** — แยกเกณฑ์การประเมินตาม subject_code (CS303 / CS403) ผ่าน `evaluation_criteria` table
- **Export รวม PDF** — อาจารย์ export ใบประเมินทุกโครงงานรวมเป็น PDF เล่มเดียว พร้อมแจ้งเตือนโครงงานที่ยังไม่ประเมิน
- **Quick Edit Modal** — แก้ไขรายวิชาโดยไม่ออกจากหน้า subjects index
- **Bulk Term Date Edit** — อัปเดตช่วงเวลาทุกวิชาในเทอมพร้อมกันในคลิกเดียว
- **UI Fixes** — แก้ double eye icon บนหน้า login, จัดหน้า footer ใหม่

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 12.x / PHP 8.2 |
| Frontend | Blade + Bootstrap 5 + Vite |
| Database | MySQL 8.0 |
| Web Server | Nginx |
| Container | Docker & Docker Compose |

---

## Features

- **RBAC แบบ Bitmask** — Admin (32768), Coordinator (16384), Lecturer (8192), Staff (4096), Student (2048) บวกรวมกันได้ เช่น Coordinator+Lecturer = 24576
- **Dual Auth Guard** — `web` guard สำหรับ Staff/Admin/Lecturer, `student` guard สำหรับนักศึกษา
- **Dynamic Evaluation Criteria** — เกณฑ์คะแนน (labels + max) เปลี่ยนตาม subject_code ผ่าน `EvaluationCriteria` model พร้อม CS303 fallback
- **Subject-based Access Control** — แต่ละรายวิชา (CS303/CS403) มีช่วงเวลาเปิด-ปิดเป็นอิสระ
- **Project Lecturers Pivot** — อาจารย์ที่ปรึกษาและกรรมการเก็บใน `project_lecturers` table รองรับ co-advisor
- **PDF Submission** — นักศึกษา (หัวหน้ากลุ่ม) อัปโหลดรายงาน PDF
- **XLSX Import/Export** — Coordinator นำเข้า/ส่งออกข้อมูลโครงงานด้วย Excel

---

## Project Structure

```
CSTU_SPACE_PHASE1/
├── app/
│   ├── Http/
│   │   ├── Controllers/        # Admin, Coordinator, Lecturer, Staff, Student
│   │   └── Middleware/         # CheckSubjectAccess, RedirectIfAuthenticated
│   ├── Models/                 # Eloquent Models (รวม EvaluationCriteria)
│   └── Helpers/                # PermissionHelper, SubjectTimingHelper
├── database/
│   ├── migrations/             # 5 consolidated + evaluation_criteria migration
│   └── seeders/                # User, Student, Subject, EvaluationCriteria, Role seeders
├── resources/views/            # Blade templates (coordinator/lecturer/student/staff/admin)
├── docker/
│   ├── docker-compose.yml
│   ├── Dockerfile
│   ├── nginx/
│   ├── php/
│   └── mysql/
├── routes/web.php
└── ER_DIAGRAM.md               # ER Diagram (Mermaid) + คำอธิบาย schema
```

---

## Quick Start (Dev)

### Prerequisites
- Docker Desktop (running)
- Git

### 1. Clone & Checkout Dev Branch

```bash
git clone https://github.com/Phurinat-Musikanon-6509650658/CSTU_SPACE_PHASE1.git
cd CSTU_SPACE_PHASE1
git checkout CSTU-SPACE-dev

# Windows
copy .env.docker .env

# Linux / macOS
cp .env.docker .env
```

### 2. Install Dependencies

```bash
cd docker
docker compose --env-file ../.env run --rm app composer install
```

### 3. Generate App Key

```bash
docker compose --env-file ../.env run --rm app php artisan key:generate
```

### 4. Start Containers

```bash
docker compose --env-file ../.env up -d
```

### 5. Run Migrations & Seed

```bash
# สร้างตารางทั้งหมดและใส่ข้อมูลเริ่มต้น (รวม evaluation_criteria)
docker compose --env-file ../.env exec app php artisan migrate --seed

# Fix permissions
docker compose --env-file ../.env exec app chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
docker compose --env-file ../.env exec app chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache
```

### 6. เข้าใช้งาน

| Service | URL |
|---|---|
| Web App | http://localhost |
| phpMyAdmin | http://localhost:8081 |
| Vite Dev | http://localhost:5173 |

---

## เข้าสู่ระบบด้วยบัญชีมหาวิทยาลัยธรรมศาสตร์

ขอ `TU_API_KEY` จากผู้ดูแลแชนแนลของโครงงานผ่านช่องทางส่วนตัว หากยังระบุผู้ดูแลไม่ได้ ให้ประสานอาจารย์ที่ปรึกษาหรือ [ICT TU](https://ict.tu.ac.th/) สำหรับบริการ Authentication / AD verify ใส่ค่าที่ได้รับใน `.env` ของเครื่อง และให้ผู้ดูแลระบบจัดเตรียมบัญชีและบทบาทในระบบด้วยชื่อผู้ใช้เดียวกับบัญชี TU

หลังตั้งค่า ให้รัน `docker compose --env-file ../.env exec app php artisan optimize:clear` จากโฟลเดอร์ `docker` แล้วทดสอบเข้าระบบด้วยบัญชี TU ของตนเอง หน้าเข้าสู่ระบบอ่านคีย์จาก environment โดยตรง สำหรับการติดตั้งนี้จึงให้คง config cache ว่างไว้

## บัญชีผู้ดูแลสำหรับการติดตั้งใหม่

Seeder มาตรฐานเตรียมบทบาท รายวิชา และเกณฑ์การประเมิน ให้สร้างบัญชีผู้ดูแลในฐานข้อมูลสำหรับพัฒนาด้วย `docker compose --env-file ../.env exec app php artisan tinker` แล้วใช้คำสั่งต่อไปนี้ โดยกำหนดชื่อผู้ใช้ อีเมล และรหัสผ่านของตนเองก่อนรัน

```php
App\Models\User::create([
    'username_user' => 'local-admin',
    'user_code' => 'LOCAL_ADMIN',
    'firstname_user' => 'Local',
    'lastname_user' => 'Administrator',
    'email_user' => 'admin@example.test',
    'password_user' => Illuminate\Support\Facades\Hash::make('replace-before-running'),
    'role' => 32768,
]);
```

ตรวจปีการศึกษา ภาคเรียน และช่วงเปิดใช้งานของ CS303 และ CS403 ให้ตรงกับรอบที่จะทดสอบผ่านเมนูจัดการรายวิชา


## Database

### Schema (Migration Files)

| ไฟล์ | Tables |
|---|---|
| `100001_create_core_tables` | user, student, user_role, login_logs, sessions, jobs |
| `100002_create_group_tables` | groups, group_members, group_invitations |
| `100003_create_project_tables` | relationship_with_projects, projects, project_proposals, project_evaluations |
| `100004_create_exam_and_lecturer_tables` | exam_schedule, project_lecturers |
| `100005_create_subjects_table` | subjects |
| `2026_05_17_000001_create_evaluation_criteria_table` | evaluation_criteria |

ดู schema เต็มและ ER Diagram ได้ที่ [ER_DIAGRAM.md](./ER_DIAGRAM.md)

### Migration Commands

```bash
cd docker

# Fresh reset (ลบทุก table แล้วสร้างใหม่ + seed)
docker compose --env-file ../.env exec app php artisan migrate --seed

# รัน migration ใหม่ที่ยังไม่ได้รัน
docker compose --env-file ../.env exec app php artisan migrate

# ดูสถานะ migration
docker compose --env-file ../.env exec app php artisan migrate:status
```

### Seeder Commands

```bash
cd docker

# รัน seeder ทั้งหมด
docker compose --env-file ../.env exec app php artisan db:seed

# รัน seeder เฉพาะตัว

docker compose --env-file ../.env exec app php artisan db:seed --class=SubjectSeeder
docker compose --env-file ../.env exec app php artisan db:seed --class=EvaluationCriteriaSeeder
```

**Seeder ที่มี:**

| Seeder | ข้อมูลที่ใส่ |
|---|---|
| `RelationshipWithProjectsSeeder` | บทบาทอาจารย์ 4 ประเภท (Advisor, Committee, Co-Advisor-Int/Ext) |
| `UserRoleSeeder` | Role definitions 8 รายการ |


| `SubjectSeeder` | CS303 และ CS403 |
| `EvaluationCriteriaSeeder` | เกณฑ์คะแนนสำหรับ CS303 และ CS403 |

---

## Docker Commands

```bash
cd docker

# Start / Stop / Restart
docker compose --env-file ../.env up -d
docker compose --env-file ../.env stop
docker compose --env-file ../.env restart app

# ดู logs
docker compose --env-file ../.env logs -f app
docker compose --env-file ../.env logs -f webserver

# เข้า shell ของ container
docker compose --env-file ../.env exec app bash

# Stop + ลบ container (เก็บ data volume)
docker compose --env-file ../.env down

# Stop + ลบทุกอย่างรวม data (⚠️ ข้อมูลหาย)

```

---

## Cache & Optimization

```bash
cd docker

# Clear ทุก cache (ใช้บ่อยระหว่าง dev)
docker compose --env-file ../.env exec app php artisan optimize:clear

# Cache สำหรับ production
docker compose --env-file ../.env exec app php artisan view:cache
```

---

## Troubleshooting

### Error 500 / ไม่มี .env
```bash
copy .env.docker .env   # Windows
cp .env.docker .env     # Linux/Mac
cd docker
docker compose --env-file ../.env exec app php artisan key:generate
docker compose --env-file ../.env exec app php artisan optimize:clear
docker compose --env-file ../.env restart app
```

### Permission Denied (storage)
```bash
cd docker
docker compose --env-file ../.env exec app chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
docker compose --env-file ../.env exec app chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache
```

### vendor/autoload.php not found
```bash
cd docker
docker compose --env-file ../.env run --rm app composer install
```

### Database error / ตาราง missing
```bash
cd docker
docker compose --env-file ../.env exec app php artisan migrate --seed
```

### Port 80 ถูกใช้อยู่
แก้ `docker/docker-compose.yml` บรรทัด `ports` ของ `webserver`:
```yaml
ports:
  - "8080:80"   # เปลี่ยนเป็น port ที่ว่าง
```

### Reset ทุกอย่าง (Fresh Install)
```bash
cd docker

docker compose --env-file ../.env run --rm app composer install
docker compose --env-file ../.env up -d
docker compose --env-file ../.env exec app php artisan migrate --seed
docker compose --env-file ../.env exec app chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
docker compose --env-file ../.env exec app chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache
```

---

## Default Configuration

```env
# App
APP_ENV=local
APP_DEBUG=true

# Database (ตรงกับ docker-compose.yml)
DB_HOST=db
DB_PORT=3306
DB_DATABASE=cstu_space
DB_USERNAME=root
DB_PASSWORD=<local-db-password>

# Cache & Session (ไม่ต้องใช้ Redis)
CACHE_STORE=file
SESSION_DRIVER=database
QUEUE_CONNECTION=database
```

---

## Useful Commands

```bash
cd docker

# Artisan tinker
docker compose --env-file ../.env exec app php artisan tinker

# ดู routes ทั้งหมด
docker compose --env-file ../.env exec app php artisan route:list

# Laravel version
docker compose --env-file ../.env exec app php artisan --version

# เข้า MySQL โดยตรง

```

---

## Links

- **Repository**: https://github.com/Phurinat-Musikanon-6509650658/CSTU_SPACE_PHASE1
- **Dev Branch**: https://github.com/Phurinat-Musikanon-6509650658/CSTU_SPACE_PHASE1/tree/CSTU-SPACE-dev
- **Laravel Docs**: https://laravel.com/docs/12.x
- **ER Diagram**: [ER_DIAGRAM.md](./ER_DIAGRAM.md)
