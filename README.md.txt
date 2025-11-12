# 🚦 Elevated Express – Toll Plaza Management System

An intelligent toll management platform designed for express highways, combining automation, transparency, and real-time data analytics. This system streamlines toll collection, reduces manual errors, and enhances traffic flow efficiency.

---

## 🧭 Overview
The **Elevated Express Toll Plaza System** enables seamless toll processing through:
- Automated vehicle entry and toll computation  
- Admin and Operator role-based dashboards  
- Daily analytics for traffic volume and revenue  
- MySQL-powered database integration for secure, structured storage  

---

## ⚙️ Key Features
| Module | Description |
|--------|--------------|
| 🚗 **Vehicle Entry** | Auto-detects vehicle type, calculates toll instantly |
| 🧮 **Toll Calculation** | Dynamic toll rate mapping via `toll_rate` table |
| 👨‍💼 **Admin Panel** | Manage rates, operators, and monitor reports |
| 👷 **Operator Portal** | Process vehicle entries and collect tolls |
| 📊 **Analytics Dashboard** | Real-time revenue, vehicle count, and performance KPIs |
| 💾 **Database Integration** | Structured in `toll_db.sql` with foreign key constraints |

---

## 🧰 Tech Stack
- **Frontend:** HTML, CSS, JavaScript  
- **Backend:** PHP (planned for integration)  
- **Database:** MySQL / phpMyAdmin  
- **Design Language:** Poppins Font + FontAwesome Icons  

---

## 🗃️ Database Structure
Includes 5 key tables:
- `admin_user` → System administrators  
- `operator` → Toll operators and shifts  
- `toll_rate` → Vehicle-wise toll chart  
- `vehicle` → Registered vehicles  
- `toll_transaction` → Payment records and timestamps  

📁 Full schema provided in **`toll_db.sql`**

---

## 🧪 How to Run
1. Clone this repository:
   ```bash
   git clone https://github.com/<your-username>/toll-plaza-management-system.git