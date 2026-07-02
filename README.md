<div align="center">

# 🔍 FindIt — Lost & Found Platform

**A full-stack PHP/MySQL web application that helps communities report, search, and reclaim lost & found items.**

[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.x-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![XAMPP](https://img.shields.io/badge/XAMPP-Compatible-FB7A24?style=for-the-badge&logo=xampp&logoColor=white)](https://www.apachefriends.org/)
[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)

</div>

---

## 📋 Table of Contents

- [About the Project](#-about-the-project)
- [Features](#-features)
- [Project Structure](#-project-structure)
- [Tech Stack](#-tech-stack)
- [Getting Started](#-getting-started)
  - [Prerequisites](#prerequisites)
  - [Installation](#installation)
- [Database Setup](#-database-setup)
- [Usage](#-usage)
- [Admin Panel](#-admin-panel)
- [Security](#-security)
- [Contributing](#-contributing)
- [License](#-license)

---

## 📖 About the Project

**FindIt** is a community-driven Lost & Found platform designed for campuses, universities, or any shared environment. Users can:

- Post reports for items they've **lost** or **found**
- Browse & search all active listings
- View full item details with photos and location info
- Contact reporters directly to arrange returns

Administrators get a dedicated dashboard to moderate posts, manage users, and track statistics — keeping the platform clean and trusted.

---

## ✨ Features

| Feature | Description |
|---|---|
| 🔐 **Authentication** | Secure user registration & login with session management |
| 📝 **Post Lost Item** | Report a lost item with title, description, category, location, date & optional photo |
| 📦 **Post Found Item** | Report something you found with the same rich detail form |
| 🔎 **Search & Browse** | Full-text search across all active listings with filters |
| 📊 **Live Statistics** | Homepage shows real-time counts of lost, found & returned items |
| 👤 **User Dashboard** | Personal dashboard to view and manage your own posts |
| ✏️ **Edit / Delete Posts** | Users can update or remove their own listings |
| 🖼️ **Image Uploads** | Upload photos to help identify items |
| 🛡️ **Admin Panel** | Manage all posts and users from a protected admin area |
| 📱 **Responsive Design** | Mobile-friendly UI built with vanilla CSS |

---

## 📁 Project Structure

```
findit/
├── admin/                  # Admin-only area
│   ├── dashboard.php       # Admin overview & stats
│   ├── login.php           # Admin login page
│   ├── posts.php           # Manage all item posts
│   └── users.php           # Manage registered users
│
├── config/
│   ├── database.php        # ⚠️ DB credentials (NOT committed — see .gitignore)
│   └── database.example.php# Template — copy & rename to database.php
│
├── css/
│   └── style.css           # Global stylesheet
│
├── database/
│   └── findit.sql          # SQL dump to set up the schema
│
├── includes/
│   ├── auth.php            # Session/auth helpers
│   ├── header.php          # Shared HTML header & nav
│   └── footer.php          # Shared HTML footer
│
├── js/
│   └── app.js              # Client-side interactivity
│
├── uploads/                # User-uploaded images (not committed)
│   └── .gitkeep            # Keeps the empty folder in git
│
├── index.php               # Homepage — hero, stats, recent items
├── login.php               # User login
├── register.php            # User registration
├── dashboard.php           # User dashboard (my posts)
├── create-lost.php         # Form to report a lost item
├── create-found.php        # Form to report a found item
├── search.php              # Search & browse all listings
├── details.php             # Single item detail page
├── edit-item.php           # Edit an existing post
├── profile.php             # User profile page
└── .gitignore              # Files excluded from version control
```

---

## 🛠️ Tech Stack

- **Backend:** PHP 8.x (PDO for database access)
- **Database:** MySQL 8.x
- **Frontend:** HTML5, Vanilla CSS, Vanilla JavaScript
- **Server:** Apache (via XAMPP / any LAMP stack)
- **No external frameworks or libraries required**

---

## 🚀 Getting Started

### Prerequisites

Make sure you have the following installed:

- [XAMPP](https://www.apachefriends.org/) (or any LAMP/WAMP stack)
- PHP **8.0+**
- MySQL **8.0+**
- A modern web browser

### Installation

**1. Clone the repository**

```bash
git clone https://github.com/haseebashraf5656/Findit.git
cd Findit
```

**2. Move to your server root**

Place the `Findit` folder (or its contents) inside your web server's document root:

- XAMPP → `C:\xampp\htdocs\findit\`
- WAMP → `C:\wamp64\www\findit\`
- Linux → `/var/www/html/findit/`

**3. Configure the database**

```bash
# Copy the example config
cp config/database.example.php config/database.php
```

Then open `config/database.php` and fill in your database credentials:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_mysql_username');
define('DB_PASS', 'your_mysql_password');
define('DB_NAME', 'findit_db');
```

---

## 🗄️ Database Setup

**1. Create the database**

Open **phpMyAdmin** (or your MySQL client) and run:

```sql
CREATE DATABASE findit_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

**2. Import the schema**

Import the provided SQL dump:

```bash
mysql -u root -p findit_db < database/findit.sql
```

Or via phpMyAdmin:
1. Select the `findit_db` database
2. Click **Import**
3. Choose `database/findit.sql`
4. Click **Go**

---

## 💻 Usage

1. Start **Apache** and **MySQL** from the XAMPP Control Panel
2. Open your browser and navigate to:
   ```
   http://localhost/findit/
   ```
3. **Register** a new account or **log in**
4. Use **"I Lost Something"** or **"I Found Something"** to create a post
5. **Search** existing listings to find a match
6. Contact the original reporter via the **details page**

---

## 🛡️ Admin Panel

Access the admin area at:

```
http://localhost/findit/admin/
```

> **Default admin credentials** are set up in the SQL dump. Change them immediately after setup.

Admin capabilities:
- View overall platform statistics
- Browse, filter, and delete any post
- View and manage all registered users

---

## 🔒 Security

- **Database credentials** are stored in `config/database.php` which is listed in `.gitignore` and **never committed to the repository**
- All database queries use **PDO prepared statements** to prevent SQL injection
- User input is sanitized with `htmlspecialchars()` before rendering
- Sessions are used for authentication — PHP session defaults apply
- Uploaded files are stored in `uploads/` which is also excluded from version control

> ⚠️ For production deployment, make sure to:
> - Use a strong, unique `DB_PASS`
> - Set `display_errors = Off` in `php.ini`
> - Use HTTPS
> - Change the default admin password

---

## 🤝 Contributing

Contributions are welcome! Here's how to get started:

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/your-feature-name`
3. Commit your changes: `git commit -m 'Add some feature'`
4. Push to the branch: `git push origin feature/your-feature-name`
5. Open a **Pull Request**

---

## 📄 License

This project is licensed under the **MIT License** — see the [LICENSE](LICENSE) file for details.

---

<div align="center">
Made with ❤️ by <a href="https://github.com/haseebashraf5656">haseebashraf5656</a>
</div>
