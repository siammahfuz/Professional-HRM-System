# Professional HRM System

### A Complete Human Resource Management System Built with Laravel & MySQL

**Developed by Md. Mahfuzur Rahman Siam**

A modern, responsive, and feature-rich Human Resource Management System (HRM) designed to simplify employee administration, attendance tracking, leave management, payroll processing, recruitment, and organizational operations.

---

## About the Project

The Professional HRM System is a web-based application designed to help organizations manage their human resources efficiently.

It provides a centralized platform for HR administrators, managers, accountants, and employees to manage daily HR operations with improved accuracy, productivity, and transparency.

## Developer Information

| Information | Details |
|---|---|
| Developer | Md. Mahfuzur Rahman Siam |
| Designation | Software Engineer & Laravel Developer |
| Project | Professional HRM System |
| Backend | Laravel & PHP |
| Database | MySQL |
| Frontend | HTML5, CSS3, Bootstrap 5, JavaScript |
| Development Environment | Windows & WAMP |

## Core Features

### 1. Employee Management
- Employee registration and profiles
- Employee ID generation
- Personal and professional information
- Employee documents
- Department and designation assignment
- Employment status management

### 2. Attendance Management
- Daily attendance
- Check-in and check-out
- Late arrival tracking
- Absence management
- Monthly attendance reports

### 3. Leave Management
- Leave applications
- Leave types and policies
- Leave balance tracking
- Leave approval and rejection
- Leave history and reports

### 4. Payroll Management
- Employee salary structures
- Basic salary and allowances
- Bonuses and deductions
- Monthly payroll processing
- Payslip generation
- Payroll reports

### 5. Recruitment Management
- Job posting management
- Candidate profiles
- Resume management
- Interview scheduling
- Recruitment status tracking

### 6. Performance Management
- Employee performance reviews
- KPI management
- Goal tracking
- Manager feedback
- Performance reports

### 7. Employee Self-Service
- Employee dashboard
- Personal profile
- Attendance history
- Leave applications
- Payslip access
- HR requests

### 8. Admin Dashboard
- HR analytics
- Employee statistics
- Attendance overview
- Payroll summaries
- Leave request monitoring
- User and role management

## Technology Stack

- **Backend:** Laravel, PHP
- **Database:** MySQL
- **Frontend:** HTML5, CSS3, Bootstrap 5
- **Programming:** JavaScript, AJAX
- **Development Tools:** WAMP, Composer, npm, Git
- **Version Control:** Git & GitHub

## Installation Guide

### Requirements
- PHP
- Composer
- MySQL
- WAMP Server
- Node.js and npm

### Step 1: Clone Repository

```bash
git clone https://github.com/siammahfuz/Professional-HRM-System.git
```

### Step 2: Enter Project Directory

```bash
cd Professional-HRM-System
```

### Step 3: Install Dependencies

```bash
composer install
npm install
```

### Step 4: Environment Configuration

```bash
copy .env.example .env
php artisan key:generate
```

### Step 5: Create MySQL Database

Create a database named:

```text
hrm_system
```

Configure your `.env` file:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hrm_system
DB_USERNAME=root
DB_PASSWORD=
```

### Step 6: Run Migrations

```bash
php artisan migrate --seed
```

### Step 7: Build Frontend Assets

```bash
npm run build
```

### Step 8: Start Application

```bash
php artisan serve
```

Open:

```text
http://127.0.0.1:8000
```

*Note: Installation commands and available modules may vary depending on the final project implementation.*

## Project Objectives

- Simplify human resource operations.
- Improve employee data management.
- Automate attendance and leave workflows.
- Streamline payroll processing.
- Improve organizational productivity.
- Provide centralized HR reporting and analytics.

## Developer

**Md. Mahfuzur Rahman Siam**

Software Engineer | Laravel Developer | Researcher | AI/ML Enthusiast

- **GitHub:** https://github.com/siammahfuz
- **Portfolio:** https://siammahfuz.github.io/
- **Company:** https://creativebrightstechnology.com/
- **Email:** creativebrightstechnology@gmail.com

## License

This project is intended for educational, development, and organizational use. Licensing and redistribution terms should be confirmed by the project owner.

---

**Developed with dedication by Md. Mahfuzur Rahman Siam.**
