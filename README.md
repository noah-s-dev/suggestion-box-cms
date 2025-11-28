# 🚀 Digital Suggestion Box CMS

A modern, secure, and user-friendly Content Management System for managing user suggestions and feedback. Built with PHP and MySQL, featuring a responsive admin panel and intuitive user interface.

## 🛠️ Technologies Used

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript
- **Icons**: FontAwesome 6.0
- **Server**: Apache/Nginx (XAMPP/WAMP compatible)
- **Security**: CSRF protection, SQL injection prevention, XSS protection

## 📋 Project Overview

The Digital Suggestion Box CMS is a comprehensive solution for organizations, businesses, and communities to collect, manage, and respond to user suggestions and feedback. It provides a streamlined workflow from suggestion submission to implementation tracking.

### What It Does
- Allows users to submit suggestions anonymously or with contact information
- Provides administrators with tools to review, categorize, and manage suggestions
- Tracks suggestion status from submission to implementation
- Offers a clean, responsive interface for both users and administrators

## ✨ Key Features

### 🎯 User Features
- **Anonymous Submission**: Submit suggestions without revealing identity
- **Category Organization**: Choose from predefined categories for better organization
- **Contact Options**: Optional name and email for follow-up communication
- **Real-time Validation**: Form validation with helpful error messages
- **Responsive Design**: Works perfectly on desktop, tablet, and mobile devices

### 🔧 Admin Features
- **Dashboard Overview**: Real-time statistics and recent suggestions
- **Suggestion Management**: Review, approve, reject, or mark suggestions as implemented
- **Category Management**: Organize suggestions by custom categories
- **User Management**: Admin user accounts with secure authentication
- **Status Tracking**: Monitor suggestion progress through various stages
- **Search & Filter**: Find specific suggestions quickly with advanced filtering

### 🛡️ Security Features
- **CSRF Protection**: Prevents cross-site request forgery attacks
- **SQL Injection Prevention**: Prepared statements for all database queries
- **XSS Protection**: Input sanitization and output escaping
- **Session Management**: Secure admin sessions with timeout
- **Password Hashing**: Bcrypt password encryption for admin accounts

## 👥 User Roles

### 👤 Public Users
- Submit suggestions anonymously or with contact information
- Choose from predefined categories
- View submission confirmation

### 🔐 Administrators
- Access secure admin panel
- Manage all suggestions and categories
- Update suggestion statuses
- View system statistics
- Manage admin accounts

## 📁 Project Structure

```
suggestion-box-cms/
├── index.php                 # Main public page (suggestion submission)
├── logout.php               # Logout handler
├── admin/                   # Admin panel directory
│   ├── login.php           # Admin login page
│   ├── dashboard.php       # Admin dashboard
│   ├── suggestions.php     # Suggestion management
│   ├── profile.php         # Admin profile settings
│   └── logout.php          # Admin logout
├── includes/                # Core functionality
│   ├── auth.php            # Authentication system
│   ├── security.php        # Security utilities
│   └── suggestions.php     # Suggestion handling logic
├── config/                  # Configuration files
│   ├── config.php          # Application settings
│   └── database.php        # Database connection
└── sql/                     # Database setup
    └── setup.sql           # Database schema and initial data
```

## 🚀 Setup Instructions

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- XAMPP, WAMP, or similar local development environment

### Installation Steps

1. **Clone/Download the Project**
   ```bash
   # Place the project in your web server directory
   # e.g., C:\xampp\htdocs\suggestion-box-cms\
   ```

2. **Database Setup**
   ```bash
   # Create a new MySQL database
   CREATE DATABASE suggestion_box_cms;
   
   # Import the database schema
   mysql -u root -p suggestion_box_cms < sql/setup.sql
   ```

3. **Configuration**
   - Open `config/database.php`
   - Update database credentials if needed:
     ```php
     private $host = 'localhost';
     private $db_name = 'suggestion_box_cms';
     private $username = 'root';
     private $password = '';
     ```

4. **Access the Application**
   - **Public Site**: `http://localhost/suggestion-box-cms/`
   - **Admin Panel**: `http://localhost/suggestion-box-cms/admin/login.php`

### Default Admin Credentials
- **Username**: `admin`
- **Password**: `admin123`
- **⚠️ Important**: Change the default password after first login!

## 📖 Usage

### For Users
1. Visit the main page
2. Fill out the suggestion form
3. Choose a category
4. Optionally provide contact information
5. Submit your suggestion
6. Receive confirmation

### For Administrators
1. Login to admin panel
2. View dashboard with system overview
3. Navigate to "Manage Suggestions"
4. Review and update suggestion statuses
5. Use filters to find specific suggestions
6. Mark suggestions as reviewed, implemented, or rejected

## 🎯 Intended Use

### Perfect For
- **Businesses**: Collect customer feedback and improvement suggestions
- **Organizations**: Gather employee or member input
- **Communities**: Collect ideas for community improvement
- **Educational Institutions**: Gather student and staff suggestions
- **Non-profits**: Collect volunteer and donor feedback

### Use Cases
- Product improvement suggestions
- Service enhancement ideas
- Process optimization recommendations
- Community development proposals
- Organizational improvement feedback
- Customer satisfaction surveys

## 🚨 Security Considerations

- Always change default admin password
- Use HTTPS in production environments
- Regularly update PHP and MySQL versions
- Monitor admin access logs
- Consider implementing rate limiting for public submissions

## 🤝 Contributing

This project is maintained by RiverTheme. For feature requests, bug reports, or contributions, please contact us through our website.

---

# 📄 License

**License for RiverTheme**

RiverTheme makes this project available for demo, instructional, and personal use. You can ask for or buy a license from [RiverTheme.com](https://RiverTheme.com) if you want a pro website, sophisticated features, or expert setup and assistance. A Pro license is needed for production deployments, customizations, and commercial use.

**Disclaimer**

The free version is offered "as is" with no warranty and might not function on all devices or browsers. It might also have some coding or security flaws. For additional information or to get a Pro license, please get in touch with [RiverTheme.com](https://RiverTheme.com).

---

**© 2025 RiverTheme. All rights reserved.**