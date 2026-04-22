# 🏥 UNOclinic

**A Web-Based Clinic Management System for Palawan State University – Quezon Campus**

---

## 📌 Overview

UNOclinic is a **web-based clinic management system** designed to improve the efficiency, accuracy, and accessibility of healthcare services within Palawan State University – Quezon Campus.

The system replaces manual record-keeping with a **centralized digital platform**, allowing clinic administrators, staff, and clients (students, faculty, and personnel) to manage and access clinic-related services through a web browser.

---

## 🎯 Objectives

- Digitize and centralize patient health records  
- Streamline clinic visit documentation  
- Improve health certificate processing and authorization  
- Track referrals and follow-ups efficiently  
- Manage medical inventory with expiration monitoring  
- Provide clients access to their records and service requests  

---

## 👥 User Roles

### 🔐 Administrator
- Full system control  
- Manage users (Admin, Staff, Clients)  
- Approve and release health certificates  
- Monitor clinic operations, reports, and inventory  

### 🩺 Clinic Staff
- Manage patient records and visits  
- Assist in certificate processing and referrals  
- Monitor inventory and clinic activities  

### 🎓 Clients (Students, Faculty, Personnel)
- Access personal health records  
- Request health certificates and services  
- View visit history and referral status  
- ⚠️ Cannot download certificates without admin approval  

---

## ⚙️ Core Features

- Patient Profiling & Health Records  
- Clinic Visits Management  
- Health Certificate Processing (Approval Workflow)  
- Referral Tracking System  
- Service Request System (Client → Admin flow)  
- Inventory Management (Batch + Expiration Monitoring)  
- Role-Based Access Control  
- Dashboard Analytics (Admin, Staff, Client views)  

---

## 🔐 Authentication & Security

- Laravel Authentication System  
- Role-based access (Admin, Staff, Client)  
- Secure password hashing  
- Token-based password reset  
- Controlled document access (certificate download restriction)  

---

## 🔑 Forgot Password (Brevo SMTP)

UNOclinic uses **Laravel’s built-in password reset system** integrated with **Brevo SMTP** for real email delivery.

### 🔁 Reset Flow

1. User clicks **Forgot Password**  
2. Enters registered email  
3. Receives secure reset link via email  
4. Opens link and sets new password  

### 📧 Email Configuration

- Provider: **Brevo SMTP**
- Server: `smtp-relay.brevo.com`
- Port: `587`
- Encryption: `TLS`

---

## 🛠️ Technology Stack

| Layer        | Technology              |
|-------------|------------------------|
| Backend     | Laravel (PHP)          |
| Database    | MySQL                  |
| Frontend    | Blade (HTML, CSS, JS)  |
| Email       | Brevo SMTP             |
| Architecture| Client-Server          |

---

## 🎨 UI Design

- **Primary Color:** Orange `#F97316`  
- **Accent Color:** Blue `#0F4C81`  
- Clean, modern, and responsive dashboard  
- Optimized for desktop, tablet, and mobile  

---

## 📁 Project Structure
