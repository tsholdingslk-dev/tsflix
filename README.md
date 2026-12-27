# TSFlix – Stream. Watch. Enjoy.

TSFlix is Sri Lanka's premier Tamil Cinema OTT platform, offering a premium streaming experience for movies, series, and exclusive content.

## 🚀 Key Features

- **Premium OTT Landing Page**: A modern, cinematic interface for both guests and members.
- **Vibrant Genre Selection**: Browse movies through an elegant, emoji-enhanced category system.
- **Subscription Management**: Integrated plans (FREE, BASIC, PREMIUM) for unlimited access.
- **Unified Production Database**: A single, clean SQL schema optimized for high-performance streaming.
- **Mobile-First Design**: Fully responsive across all devices, from smartphones to desktops.
- **Role-Based Access**: Secure admin and user dashboards with optimized routing.

## 🛠️ Quick Start

### Prerequisites
- PHP 7.4+
- MySQL 5.7+ (with utf8mb4 support)
- Web Server (Apache/Nginx)

### Installation
1. **Database**: Import `tsflix_production.sql` into your MySQL database using phpMyAdmin or terminal.
2. **Configuration**: Update `config.php` with your database credentials.
3. **Deployment**: Follow the detailed [CPANEL_INSTALL_GUIDE.md](CPANEL_INSTALL_GUIDE.md) for production hosting.

## 📁 Project Structure

- `admin/`: Unified administrative dashboard.
- `services/`: Core OTT streaming and content delivery scripts.
- `includes/`: Shared components and helpers.
- `tsflix_production.sql`: The only database file you need for a fresh installation.

## 🔐 Security
- Password hashing (Bcrypt) for all users.
- Protected administrative routes.
- Sanitized database interactions via PDO.

## 📄 License
© 2026 TSFlix OTT. All rights reserved.
