
# **Bus Reservation System | BCA 4th Semester Project (TU)**

A comprehensive bus reservation platform built with **native PHP, MySQL, HTML, CSS, and JavaScript** following modular architecture without frameworks. Features role-based access (Admin/User), seat selection, and payment integration.

Live Demo: [Bus Sewa](https://bussewa.infinityfreeapp.com/pages/public/home.php)

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.x-blue?style=for-the-badge">
  <img src="https://img.shields.io/badge/MySQL-Database-orange?style=for-the-badge">
  <img src="https://img.shields.io/badge/UI-HTML%2FCSS%2FJS-yellow?style=for-the-badge">
</p>

---

## 📋 **Table of Contents**
- [Features](#-features)
- [Screenshots](#-screenshots)
- [Installation](#-installation--setup)
- [Docker Deployment Guide](deployment/docker/README.md)
- [InfinityFree Deployment Guide](deployment/infinityfree/README.md)
- [Project Structure](#-project-structure)
- [System Architecture](#-system-architecture)
- [Payment Integration](#-esewa-payment-integration)
- [Usage Guide](#-usage-guide)
- [API Endpoints](#-api-endpoints)
- [Future Enhancements](#-future-enhancements)

---

## ✨ **Features**

### **👤 User Features**
- User registration & login with validation
- Browse available buses with filters
- Interactive seat selection interface
- Real-time seat availability check
- Reservation history & tracking
- Profile management
- Secure payment integration (Esewa/Cash)
- PDF ticket generation

### **👨‍💼 Admin Features**
- Dashboard with analytics
- Bus management (CRUD operations)
- User management
- View all reservations
- Manage seat configurations
- Payment status tracking

---





## 📸 Screenshots

### 🌐 Public Pages

| Home                             | Login                              | Register                                 | About                              | Contact                                    |
| -------------------------------- | ---------------------------------- | ---------------------------------------- | ---------------------------------- | ------------------------------------------ |
| ![Home](UI/screenshots/home.png) | ![Login](UI/screenshots/login.png) | ![Register](UI/screenshots/register.png) | ![About](UI/screenshots/about.png) | ![Contact](UI/screenshots/contact-map.png) |

---

### 👤 User Dashboard

| Dashboard                                      | View Buses                                | Seat Selection                                |
| ---------------------------------------------- | ----------------------------------------- | --------------------------------------------- |
| ![Dashboard](UI/screenshots/userdashboard.png) | ![View Buses](UI/screenshots/viewbus.png) | ![Seat Selection](UI/screenshots/bookbus.png) |

| Seat Layout (Alt View)                      | Reservations                                               | Print Ticket                                               |
| ------------------------------------------- | ---------------------------------------------------------- | ---------------------------------------------------------- |
| ![Seat Layout](UI/screenshots/bookbus2.png) | ![User Reservations](UI/screenshots/user-reservations.png) | ![User Print Ticket](UI/screenshots/user-print-ticket.png) |

---

### 🛠️ Admin Panel

| Admin Dashboard                                        | Manage Buses                                   | Add Bus                                |
| ------------------------------------------------------ | ---------------------------------------------- | -------------------------------------- |
| ![Admin Dashboard](UI/screenshots/admin-dashboard.png) | ![Manage Buses](UI/screenshots/manage-bus.png) | ![Add Bus](UI/screenshots/add-bus.png) |

| Edit Bus                                | Manage Reservations                                            | Admin Print Ticket                                           |
| --------------------------------------- | -------------------------------------------------------------- | ------------------------------------------------------------ |
| ![Edit Bus](UI/screenshots/editbus.png) | ![Manage Reservations](UI/screenshots/manage-reservations.png) | ![Admin Print Ticket](UI/screenshots/admin-print-ticket.png) |

---



## 🚀 **Installation & Setup**

### **Prerequisites**
- PHP 7.4 or higher (PHP 8.x recommended) with `pdo_mysql`
- MySQL 5.7+ / MariaDB 10.3+
- Apache with `mod_rewrite` (or Docker)
- No Composer dependencies are required

The application reads configuration from, in order of precedence:

1. Real environment variables (`getenv`)
2. `config/config.local.php` (InfinityFree / shared hosting)
3. `.env` (local development / Docker Compose)
4. Built-in defaults

### **Option A: Docker Compose (recommended for local deployment)**

1. Create the local environment file. **Never commit it.**
```bash
cp .env.example .env
```
2. Set a strong `DB_PASS` and, optionally, `MYSQL_ROOT_PASSWORD`.
3. Start the stack:
```bash
docker compose up -d --build
```
4. Open <http://localhost:8000>.
5. View logs with `docker compose logs -f app`.

The Docker schema is imported automatically from `database/docker/schema.sql` on the first start of an empty volume. If you change the schema or want a clean database, run `docker compose down -v` (this deletes Docker DB data) and start again.

To upgrade an existing database without deleting data, run `database/migrations/2026-12-09_seat_lock_key.sql` once. Full instructions are in [deployment/docker/README.md](deployment/docker/README.md).

### **Option B: InfinityFree / shared hosting**

1. Create a database in the InfinityFree control panel.
2. Upload the project files.
3. In phpMyAdmin, import **`database/infinityfree/schema.sql`**. Do not use the Docker schema there: InfinityFree does not allow `CREATE VIEW`, `TRIGGER`, `PROCEDURE`, or `FUNCTION`.
4. Copy `config/config.local.example.php` to `config/config.local.php` and fill in the MySQL credentials and the public base URL.
5. Keep `config/config.local.php` private; it is excluded by `.gitignore` and blocked by Apache rules.

Full instructions: [deployment/infinityfree/README.md](deployment/infinityfree/README.md).

### **Option C: Existing Apache/PHP installation**

1. Create the database and import either schema:
   - `database/docker/schema.sql` when the server supports views/procedures/triggers
   - `database/infinityfree/schema.sql` for maximum compatibility
2. Create `.env` from `.env.example` (or `config/config.local.php`), then set the database and eSewa values.
3. Ensure `logs/` is writable by the web server.
4. Point the Apache document root at the project root and enable `AllowOverride All` so `.htaccess` can protect internal directories.

### **Default Admin Account**

```
Email:    admin@bus.com
Password: Password@123
```

Change this password immediately after the first login. It is a seed account from the schema, not a production credential.

---

## 📁 **Project Structure**
```
BusReservation/
    ├── Readme.md
    ├── UI
    │   ├── components
    │   │   ├── Alert.php
    │   │   ├── Footer.php
    │   │   ├── Header.php
    │   │   ├── Navbar.php
    │   │   └── SideBar.php
    │   ├── css
    │   │   ├── admin.css
    │   │   ├── style.css
    │   │   └── user.css
    │   └── js
    │       ├── admin.js
    │       ├── main.js
    │       └── validation.js
    ├── api
    │   ├── auth.php
    │   ├── buses.php
    │   └── reservations.php
    ├── config
    │   ├── constants.php
    │   └── database.php
    ├── controllers
    │   ├── AuthController.php
    │   ├── BusController.php
    │   ├── EsewaController.php
    │   ├── ReservationController.php
    │   └── UserController.php
    ├── debugnav.php
    ├── includes
    │   ├── functions.php
    │   └── session.php
    ├── middleware
    │   ├── admin.php
    │   └── auth.php
    ├── models
    │   ├── Bus.php
    │   ├── Reservation.php
    │   └── User.php
    ├── pages
    │   ├── admin
    │   │   ├── buses
    │   │   │   ├── create.php
    │   │   │   ├── delete.php
    │   │   │   ├── edit.php
    │   │   │   └── index.php
    │   │   ├── dashboard.php
    │   │   ├── reservations
    │   │   │   ├── index.php
    │   │   │   └── view.php
    │   │   └── users
    │   │       ├── index.php
    │   │       └── manage.php
    │   ├── payment
    │   │   ├── esewa-failure.php
    │   │   └── esewa-success.php
    │   ├── public
    │   │   ├── 404.php
    │   │   ├── about.php
    │   │   ├── contact.php
    │   │   ├── home.php
    │   │   ├── login.php
    │   │   ├── register.php
    │   │   └── viewbus.php
    │   └── user
    │       ├── dashboard.php
    │       ├── makereservation.php
    │       ├── profile.php
    │       ├── reservation_history.php
    │       └── reservations.php
    ├── test.php
    └── testcrud.php

19 directories, 55 files
```

---

## 🏗️ **System Architecture**

### **MVC-like Pattern**
```
┌─────────────────────────────────────────────────────────┐
│                    PRESENTATION LAYER                    │
│  (pages/*, UI/components/*, UI/css/*, UI/js/*)          │
└───────────────────────────┬─────────────────────────────┘
                            │ HTTP Requests/Responses
┌───────────────────────────▼─────────────────────────────┐
│                    API/ROUTING LAYER                     │
│  (api/*.php - RESTful endpoints)                        │
└───────────────────────────┬─────────────────────────────┘
                            │ Method Calls
┌───────────────────────────▼─────────────────────────────┐
│                  CONTROLLER LAYER                        │
│  (controllers/*.php - Business logic)                   │
└───────────────────────────┬─────────────────────────────┘
                            │ Model Interactions
┌───────────────────────────▼─────────────────────────────┐
│                    MODEL LAYER                           │
│  (models/*.php - Database operations)                   │
└───────────────────────────┬─────────────────────────────┘
                            │ SQL Queries
┌───────────────────────────▼─────────────────────────────┐
│                  DATABASE LAYER                          │
│  (MySQL Database)                                        │
└─────────────────────────────────────────────────────────┘
```

### **Request Flow Example**
1. **User Action**: User clicks "Book Seat"
2. **Frontend**: JavaScript sends AJAX request to `api/reservations.php`
3. **API Layer**: Validates input, calls `ReservationController`
4. **Controller**: Business logic validation, calls `Reservation` model
5. **Model**: Database operations (check availability, insert record)
6. **Response**: JSON response sent back to frontend
7. **UI Update**: JavaScript updates seat status

---


### **Database Schema Relationships**
- One User → One Reservations
- One Bus → Many Reservations
- Reservation belongs to one User and one Bus

---

## 💳 **Esewa Payment Integration**

### **Test Credentials**
```
eSewa ID: 9806800001/2/3/4/5
Password: Nepal@123
MPIN: 1122
Merchant ID/Service Code: EPAYTEST
Token:123456
```

### **Payment Flow**
1. User selects payment method → Esewa
2. System generates payment request with unique PID
3. Redirect to Esewa test environment
4. User enters test credentials
5. Esewa callback to success/failure endpoints
6. System updates payment status

### **Configuration**
Set these values in `.env` (Docker/local) or `config/config.local.php` (shared hosting):

```env
ESEWA_PRODUCT_CODE=EPAYTEST
ESEWA_SECRET_KEY=your-esewa-secret-key
ESEWA_PAYMENT_URL=https://rc-epay.esewa.com.np/api/epay/main/v2/form
```

The application now:
- calculates the amount on the server from the bus price and selected seat count;
- ignores any client-supplied amount or transaction UUID;
- generates the transaction UUID on the server;
- verifies the HMAC-SHA256 callback signature and the amount before creating a reservation;
- fails closed when `ESEWA_SECRET_KEY` is missing.

Use the eSewa test credentials only in the eSewa test environment. Never commit a live merchant secret.

---

## 📖 **Usage Guide**

### **For Users**
1. **Registration**: Create account with valid email
2. **Browse Buses**: Use filters to find available buses
3. **Select Seats**: Interactive seat map (green=available, red=booked)
4. **Make Payment**: Choose Esewa (test mode) or Cash on Board
5. **View Tickets**: Access reservation history with details

### **For Admin**
1. **Login**: Use admin credentials
2. **Dashboard**: View system statistics
3. **Manage Buses**: Add/edit/remove bus schedules
4. **Monitor Reservations**: View all bookings
5. **User Management**: Manage user accounts



## 🚧 **Future Enhancements**

### **Short-term Goals**
- [ ] Email notification system
- [ ] PDF ticket generation
- [ ] Advanced search filters
- [ ] User rating and reviews
- [ ] Password reset functionality

### **Medium-term Goals**
- [ ] Mobile-responsive design improvements
- [ ] Real-time seat updates with WebSockets
- [ ] Multiple payment gateways (Khalti, IME Pay)
- [ ] Booking cancellation with refund policy
- [ ] Admin report generation (PDF/Excel)

### **Long-term Goals**
- [ ] Mobile application (React Native)
- [ ] Microservices architecture
- [ ] Machine learning for demand prediction
- [ ] API documentation with Swagger
- [x] Docker containerization

### **Technical Improvements**
- [ ] Implement proper ORM (Doctrine)
- [ ] Add unit tests (PHPUnit)
- [ ] Implement caching (Redis)
- [ ] REST API versioning
- [ ] Rate limiting and API security

---

## 🛠️ **Troubleshooting**

### **Common Issues**

1. **Database Connection Failed**
   - Check MySQL is running
   - Verify credentials in `.env` or `config/config.local.php`
   - Ensure the database exists and the app user has privileges
   - Check `logs/php_errors.log`

2. **Session Issues**
   - Verify the web server can write PHP session storage
   - Check that cookies are not blocked; HTTPS enables secure cookies automatically

3. **eSewa Payment Failing**
   - Verify `ESEWA_PRODUCT_CODE`, `ESEWA_SECRET_KEY`, and `ESEWA_PAYMENT_URL`
   - Ensure `APP_BASE_URL` exactly matches the public site URL, including any subdirectory
   - Check that the success/failure callback URLs are publicly reachable
   - Do not reuse a transaction UUID

4. **Seat Availability Not Updating**
   - Seat counts are recalculated from confirmed reservations after booking/cancellation
   - If named locks are disabled by the host, booking falls back to transactions plus the unique `seat_lock_key`
   - Clear the browser cache after schema upgrades

### **Debug Mode**
Set `APP_DEBUG=1` and `APP_ENV=development` in `.env` or `config/config.local.php`. Errors are written to `logs/php_errors.log`; never leave debug mode enabled in production.

---

## 📚 **Documentation & Resources**

### **For Developers**
- [PHP Official Documentation](https://www.php.net/docs.php)
- [MySQL Documentation](https://dev.mysql.com/doc/)
- [Esewa API Documentation](https://developer.esewa.com.np/)

### **Learning Resources**
- PHP Basics: W3Schools PHP Tutorial
- MySQL: MySQL Tutorial
- Frontend: MDN Web Docs

---

## 🤝 **Contributing**


1. Fork the repository
2. Create feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit changes (`git commit -m 'Add AmazingFeature'`)
4. Push to branch (`git push origin feature/AmazingFeature`)
5. Open Pull Request

---

## 📄 **License**

This project is created for educational purposes as part of BCA 4th Semester (Tribhuvan University). Feel free to use and modify for academic purposes.

---

## 👨‍🏫 **Academic Information**

**Course**: BCA 4th Semester  
**University**: Tribhuvan University  
**Subject**: Project -I
**Year**: 2026  
**Team**: [Udesh Regmi, Sangam Sedai]

---

## 📞 **Contact & Support**

For queries related to this project:
- **Email**: [udesh.regmi.mail@gmail.com]
- **LinkedIn** [https://www.linkedin.com/in/udesh-regmi/]
- **GitHub Issues**: [Create Issue](https://github.com/Udesh-Regmi/BCA-4TH-PROJECT-BUS-RESERVATION/issues)
- **University**: Department of Humanities and Social Science, TU

---

## 🙏 **Acknowledgments**

- Tribhuvan University for curriculum
- Esewa for test payment integration
- Open source community for resources
- Project supervisor for guidance

---
