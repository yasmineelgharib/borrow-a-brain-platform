# Borrow-a-Brain

A web-based mentorship and Q&A platform connecting learners with seniors, built with **PHP** and **MySQL**.

## ✨ Features

- **User Authentication:** Secure registration, login, and logout system using PHP sessions.
- **Q&A System:** Browse questions, view detailed answers, and interact with the community.
- **Mentorship Program:** Explore senior profiles and manage mentorship requests.
- **Leaderboard:** Track top contributors and active seniors.
- **User & Senior Profiles:** Customizable profiles with avatar upload support.
- **Dashboard & Admin Panel:** Manage platform content, users, and activities.

## 🛠️ Tech Stack

- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP
- **Database:** MySQL
- **Local Server:** XAMPP (Apache & MySQL)

## 📁 Project Structure

```text
borrow-a-brain/
├── api/                  # API endpoints
├── assets/               # CSS, JavaScript, images, and UI assets
├── config/               # Database connection and configuration
├── handlers/             # Backend form & request handlers
├── includes/             # Reusable components (header, footer, helpers)
├── uploads/              # Uploaded files and user avatars
├── admin.php             # Admin dashboard
├── dashboard.php         # User dashboard
├── database.sql          # MySQL database schema
├── index.php             # Home page
├── leaderboard.php       # Community leaderboard
├── login.php             # User login
├── logout.php            # User logout
├── mentorships.php       # Mentorship requests & management
├── profile.php           # User profile page
├── question-detail.php   # Single question details & answers
├── questions.php         # Questions listing page
├── register.php          # User registration
├── senior-profile.php    # Senior mentor profile page
└── seniors.php           # Seniors directory
