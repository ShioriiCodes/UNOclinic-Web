# 🏥 UNOclinic

**A Web-Based Clinic Management System for Palawan State University – Quezon Campus**

---

## 📌 Overview

UNOclinic is a **web-based clinic management system** designed to improve the efficiency, accuracy, and accessibility of healthcare services within Palawan State University – Quezon Campus.

The system replaces manual record-keeping with a **centralized digital platform**, allowing clinic administrators, staff, and clients (students, faculty, and personnel) to manage and access clinic-related services through a web browser.

---

## 🎯 Objectives

* Digitize and centralize patient health records
* Streamline clinic visit documentation
* Improve health certificate processing and authorization
* Track referrals and follow-ups efficiently
* Manage medical inventory with expiration monitoring
* Provide clients access to their records and service requests

---

## 👥 User Roles

### 🔐 Administrator

* Full system control
* Manage users (Admin, Staff, Clients)
* Approve and release health certificates
* Monitor clinic operations, reports, and inventory

### 🩺 Clinic Staff

* Manage patient records and visits
* Assist in certificate processing and referrals
* Monitor inventory and clinic activities

### 🎓 Clients (Students, Faculty, Personnel)

* Access personal health records
* Request health certificates
* View visit history and referral status
* ⚠️ Cannot download certificates without admin approval

---

## ⚙️ System Features

* Patient Profiling & Health Records
* Clinic Visits Management
* Health Certificate Processing (with approval workflow)
* Referral Tracking System
* Inventory Management (with expiration monitoring)
* Role-Based Access Control
* Dashboard Analytics (Admin, Staff, Client views)

---

## 🛠️ Technology Stack

* **Framework:** Laravel (PHP)
* **Database:** MySQL
* **Frontend:** Blade (HTML, CSS, JavaScript)
* **Architecture:** Client-Server
* **Hosting (Planned):** InfinityFree
* **Domain (Planned):** Namecheap

---

## 🎨 UI Design

* **Primary Color:** Orange `#F97316`
* **Accent Color:** Blue `#0F4C81`
* Clean, modern, and responsive dashboard design
* Optimized for desktop, tablet, and mobile devices

---

## 📁 Project Structure

```
unoclinic/
├── app/
├── database/
├── public/
│   └── css/
├── resources/
│   └── views/
│       ├── layouts/
│       ├── admin/
│       ├── staff/
│       └── client/
├── routes/
├── .env
└── README.md
```

---

## 🚀 Installation Guide

### 1. Clone the Repository

```bash
git clone https://github.com/ShioriiCodes/UNOclinic-Web.git
cd unoclinic
```

### 2. Install Dependencies

```bash
composer install
npm install && npm run build
```

### 3. Configure Environment

Copy `.env.example` to `.env` and update:

```env
DB_DATABASE=unoclinic
DB_USERNAME=root
DB_PASSWORD=
DB_PORT=3306
```

### 4. Generate Key

```bash
php artisan key:generate
```

### 5. Run Migrations

```bash
php artisan migrate
```

### 6. Start Server

```bash
php artisan serve
```

Visit:

```
http://127.0.0.1:8000
```

---

## 🔒 Security & Access Control

* Role-based authentication (Admin, Staff, Client)
* Clients can only access their own data
* Health certificates require admin approval before release
* Secure data handling using Laravel authentication system

---

## 📊 System Architecture

* Web-based system using **Client-Server Architecture**
* Centralized database for real-time data management
* Role-based dashboards for different user types

---

## 📱 Responsiveness

UNOclinic is designed to be fully responsive and accessible on:

* Desktop
* Laptop
* Tablet
* Mobile devices

---

## ⚠️ Limitations

* System is limited to PSU Quezon Campus users only
* Requires internet connection
* No integration with external hospital systems
* Mobile app version not included in this release

---

## 📜 License

This project is developed for academic purposes as a **Capstone Project**.

---

## 👨‍💻 Developers

* **Your Name / Team Name**
* Bachelor of Science in Information Technology
* Palawan State University – Quezon Campus

---

## 📬 Contact

For inquiries or suggestions, please contact:
📧 [your-email@example.com](mailto:your-email@example.com)

---

## ⭐ Notes

This system is continuously being improved for academic and potential real-world deployment.

---
