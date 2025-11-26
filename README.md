# Barangay San Miguel - Online Incident Report Recommender System

A comprehensive web application for managing and processing barangay incident reports with machine learning-powered classification, real-time heatmap visualization, and comprehensive audit logging.

## 📋 Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Technology Stack](#technology-stack)
- [System Architecture](#system-architecture)
- [Installation](#installation)
- [Configuration](#configuration)
- [Usage](#usage)
- [API Documentation](#api-documentation)
- [Project Structure](#project-structure)
- [Database Schema](#database-schema)
- [Security](#security)
- [Contributing](#contributing)
- [License](#license)

## 🎯 Overview

The Barangay San Miguel Online Incident Report Recommender System is designed to streamline incident reporting and management for barangay operations. The system features:

- **Google OAuth Authentication** - Secure third-party authentication
- **Role-Based Access Control** - Admin and Desk Officer roles with different permissions
- **Machine Learning Classification** - Automatic incident categorization using fine-tuned RoBERTa model
- **Real-Time Heatmap** - Visual representation of incident locations
- **Comprehensive Audit Logging** - Complete activity tracking for security and compliance
- **Multi-Format Export** - PDF and CSV export capabilities
- **Philippine Address Support** - Full address component integration

## ✨ Features

### For Desk Officers
- 📝 **Incident Reporting** - Multi-step form with validation
- 📊 **Dashboard Analytics** - Visual statistics and charts
- 📋 **Report Management** - View and manage assigned reports
- 📤 **Export Capabilities** - PDF and CSV export options
- 🗺️ **Interactive Maps** - Location-based incident visualization

### For Administrators
- 👥 **User Management** - Complete user account administration
- 📈 **System Monitoring** - Real-time audit log viewing
- 📊 **Advanced Analytics** - Comprehensive reporting and statistics
- 🔍 **Report Management** - Full CRUD operations on reports
- 📤 **Bulk Data Export** - Export large datasets efficiently

### System-Wide Features
- 🤖 **ML-Powered Classification** - Automatic incident categorization into 31 categories
- 🗺️ **Heatmap Visualization** - Real-time incident location mapping
- 🔐 **Security** - Comprehensive audit trail and access control
- 📱 **Responsive Design** - Mobile-friendly interface
- 🌐 **Public Incident View** - Public-facing incident heatmap (no login required)

## 🛠️ Technology Stack

### Backend
- **PHP 7.4+** - Server-side scripting
- **MySQL 5.7+** - Database management
- **Flask (Python)** - ML API server
- **XAMPP** - Local development environment

### Frontend
- **HTML5, CSS3, JavaScript (ES6+)** - Core web technologies
- **Tailwind CSS** - Utility-first CSS framework
- **Chart.js** - Data visualization
- **Leaflet.js** - Interactive maps
- **SweetAlert2** - Beautiful alerts and modals

### Machine Learning
- **PyTorch** - Deep learning framework
- **Transformers (Hugging Face)** - Pre-trained models
- **RoBERTa** - Fine-tuned text classification model

### Authentication & Services
- **Google OAuth 2.0** - User authentication
- **Google Maps API** - Geocoding services

## 🏗️ System Architecture

```
┌─────────────────┐
│   Web Browser   │
└────────┬────────┘
         │
         ▼
┌─────────────────┐
│   PHP Backend   │◄──────┐
│  (XAMPP/Apache) │       │
└────────┬────────┘       │
         │                │
    ┌────┴────┐      ┌────┴────┐
    │         │      │         │
    ▼         ▼      ▼         ▼
┌──────┐  ┌──────┐ ┌──────┐ ┌──────┐
│MySQL │  │ ML   │ │Google│ │Audit │
│      │  │ API  │ │ OAuth│ │Logger│
└──────┘  └──────┘ └──────┘ └──────┘
```

## 🚀 Installation

### Prerequisites

- **XAMPP** (Apache + MySQL + PHP 7.4+)
- **Python 3.8+** (for ML API)
- **Composer** (PHP dependency manager)
- **Google OAuth Credentials** (Client ID and Secret)
- **Modern web browser**

### Step 1: Clone the Repository

```bash
git clone <repository-url>
cd p2-local
```

### Step 2: Database Setup

1. Start XAMPP MySQL service
2. Open phpMyAdmin (`http://localhost/phpmyadmin`)
3. Create a new database named `p2`
4. Import the database schema (see `Document/DATABASE_SETUP_README.md`)

```sql
CREATE DATABASE p2;
-- Import database_setup.sql or run the setup scripts
```

### Step 3: Install PHP Dependencies

```bash
composer install
```

This will install:
- `vlucas/phpdotenv` - Environment variable management
- `google/apiclient` - Google API client library

### Step 4: Configure Environment Variables

Create a `.env` file in the root directory:

```env
GOOGLE_OAUTH_CLIENT_ID_INCIDENT=your-client-id
GOOGLE_OAUTH_CLIENT_SECRET_INCIDENT=your-client-secret
```

### Step 5: Setup Machine Learning API

```bash
cd ml_api
pip install -r requirements.txt
```

For GPU support (optional):
```bash
pip install torch==2.1.0+cu118 --index-url https://download.pytorch.org/whl/cu118
pip install -r requirements.txt
```

### Step 6: Verify Model Files

Ensure the model directory `fine_tuned_model_RoBerta_text_Classification/` contains:
- `config.json`
- `model.safetensors`
- `tokenizer.json`
- `tokenizer_config.json`
- `vocab.json`
- `merges.txt`
- `special_tokens_map.json`

### Step 7: Start ML API Server

```bash
cd ml_api
python app.py
```

The API will run on `http://127.0.0.1:5001`

### Step 8: Configure Google OAuth

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select existing one
3. Enable Google+ API
4. Create OAuth 2.0 credentials
5. Add authorized redirect URI: `http://localhost/p2-local/callback.php`
6. Update `.env` file with Client ID and Secret

### Step 9: Set File Permissions

```bash
chmod 755 /path/to/p2-local/
```

## ⚙️ Configuration

### Database Connection

Update database credentials in:
- `includes/AuditLogger.php`
- `google-oauth.php`
- `blotter.php`
- Other PHP files with database connections

### Google OAuth

Configure in `.env` file:
```env
GOOGLE_OAUTH_CLIENT_ID_INCIDENT=your-client-id
GOOGLE_OAUTH_CLIENT_SECRET_INCIDENT=your-client-secret
```

### ML API Configuration

The ML API runs on port `5001` by default. Update the port in `ml_api/app.py` if needed.

## 📖 Usage

### Accessing the Application

1. **Start XAMPP Services**
   - Start Apache
   - Start MySQL

2. **Start ML API Server**
   ```bash
   cd ml_api
   python app.py
   ```

3. **Access the Application**
   - Navigate to `http://localhost/p2-local/`
   - Click "Login with Google"
   - Authenticate with your Google account

### User Roles

#### Admin
- Full system access
- User management
- Audit log viewing
- Report management
- System configuration

#### Desk Officer
- Incident report creation
- View assigned reports
- Dashboard access
- Limited settings access

### Creating an Incident Report

1. Login to the system
2. Navigate to "Blotter" or "Incident Form"
3. Fill out the multi-step form:
   - Incident details
   - Location (with map picker)
   - Complainant information
   - Victim information (if applicable)
   - Witness information (if applicable)
   - Respondent information (if applicable)
   - Detailed statement
4. Submit the form
5. The system will automatically classify the incident using ML

### Viewing Reports

- **Dashboard**: Overview with statistics and charts
- **Reports**: Detailed list of all reports
- **Heatmap**: Visual representation of incident locations

## 🔌 API Documentation

### Machine Learning API

#### Health Check
```http
GET http://127.0.0.1:5001/health
```

**Response:**
```json
{
  "status": "healthy",
  "model_loaded": true
}
```

#### Predict Incident Category
```http
POST http://127.0.0.1:5001/predict
Content-Type: application/json

{
  "text": "Someone was making loud noise at midnight disturbing the neighbors"
}
```

**Response:**
```json
{
  "success": true,
  "prediction": "noise complaint",
  "label_id": 17,
  "confidence": 0.9542,
  "all_probabilities": {
    "noise complaint": 0.9542,
    "public disturbance": 0.0321,
    ...
  }
}
```

### Incident Classification Categories

The ML model classifies incidents into 31 categories:
- threat
- public disturbance
- vandalism/property damage
- minor physical altercation
- petty theft
- missing person
- boundary dispute
- unlawful occupancy
- alarm and scandal
- defamation
- family/domestic dispute
- debt dispute
- verbal dispute
- harassment
- lost item
- curfew violation
- illegal dumping
- noise complaint
- unregistered vendor
- improper parking
- open burning
- illegal gambling
- public intoxication/drinking
- road obstruction
- unattended construction
- stray animal/pet issue
- water leakage
- power outage
- contractual dispute
- labor dispute
- public service issue

## 📁 Project Structure

```
p2-local/
├── actions/                          # Server-side action handlers
│   ├── archive_complaint.php
│   ├── export_blotter.php
│   ├── export_incident_report.php
│   ├── geocoding_proxy.php
│   ├── get_complaint_heatmap_data.php
│   ├── get_dashboard_data.php
│   ├── get_heatmap_data.php
│   ├── get_incident_details.php
│   ├── get_prediction_data.php
│   ├── get_prediction_data_admin.php
│   ├── get_public_incidents.php
│   ├── get_report_details.php
│   ├── get_report_predictions.php
│   ├── get_report_predictions_admin.php
│   ├── log_pdf_export.php
│   ├── unarchive_complaint.php
│   └── update_incident_status.php
├── css/                              # Stylesheets
│   ├── dashboard.css
│   ├── main.css
│   ├── styles.css
│   └── template.css
├── database/                         # Database schemas
│   └── audit_log_schema.sql
├── Document/                         # Documentation
│   ├── AUDIT_LOGGING_README.md
│   ├── BARANGAY_MAP_IMPLEMENTATION.md
│   ├── BLOTTER_CLASSIFICATION_UPDATE.md
│   ├── BLOTTER_FORMAT_README.md
│   ├── DATABASE_SETUP_README.md
│   ├── MAP_INTEGRATION_README.md
│   ├── ML_INTEGRATION_GUIDE.md
│   ├── ML_SETUP_COMPLETE.md
│   ├── PHILIPPINE_ADDRESS_COMPONENT_README.md
│   └── QUICK_START_NEW_BLOTTER_FORMAT.md
├── fine_tuned_model_RoBerta_text_Classification/  # ML Model
│   ├── config.json
│   ├── model.safetensors
│   ├── tokenizer.json
│   └── ...
├── includes/                         # PHP classes and utilities
│   ├── AuditLogger.php              # Audit logging class
│   ├── auth_check.php               # Authentication check
│   ├── auth_checkadmin.php          # Admin auth check
│   ├── auth_checkdesk.php           # Desk officer auth check
│   ├── header.php                   # Common header
│   ├── sidebar.php                  # Sidebar navigation
│   └── sidebaradmin.php             # Admin sidebar
├── js/                               # JavaScript modules
│   ├── blotter.js
│   ├── charts_Blotter.js
│   ├── charts_Incident.js
│   ├── heatmap.js
│   ├── inactivity-logout.js
│   ├── ml_classification.js
│   ├── philippine-address-component.js
│   ├── predictions.js
│   ├── predictionsadmin.js
│   └── sidebar.js
├── ml_api/                           # Machine Learning API
│   ├── app.py                       # Flask application
│   ├── model_loader.py              # Model loading utility
│   ├── requirements.txt             # Python dependencies
│   ├── start_server.sh              # Server startup script
│   └── README.md                    # ML API documentation
├── pics/                             # Static assets
│   ├── brgybg.jpg
│   ├── brgylogo.png
│   └── ...
├── vendor/                           # Composer dependencies
├── accountsadmin.php                 # User management
├── audit_logs.php                    # Audit log viewer
├── blotter.php                       # Blotter entry form
├── blotteradmin.php                  # Admin blotter management
├── callback.php                      # OAuth callback handler
├── composer.json                     # PHP dependencies
├── dashboard.php                     # Desk officer dashboard
├── dashboardadmin.php                # Admin dashboard
├── google-oauth.php                  # OAuth configuration
├── index.php                         # Login page
├── incidentform.php                  # Incident report form
├── reports.php                       # Reports view
├── reportsadmin.php                  # Admin reports management
└── settings.php                      # User settings
```

## 🗄️ Database Schema

### Core Tables

#### `accounts`
- `email` (VARCHAR, PRIMARY KEY) - User email
- `role` (VARCHAR) - User role (admin, desk officer)

#### `complaints`
- `case_no` (AUTO_INCREMENT, PRIMARY KEY) - Case number
- `incident_datetime` (DATETIME) - When incident occurred
- `complaint_description` (TEXT) - Type of complaint
- `complainant_*` (VARCHAR) - Complainant information
- `victim_*` (VARCHAR) - Victim information
- `witness_*` (VARCHAR) - Witness information
- `respondent_*` (VARCHAR) - Respondent information
- `complaint_statement` (TEXT) - Detailed statement
- `desk_officer_name` (VARCHAR) - Officer handling case
- `is_archived` (BOOLEAN) - Archive status
- `received_datetime` (TIMESTAMP) - When received

#### `audit_log`
- `id` (AUTO_INCREMENT, PRIMARY KEY) - Log entry ID
- `timestamp` (DATETIME) - When action occurred
- `user_email` (VARCHAR) - Who performed action
- `user_name` (VARCHAR) - User display name
- `action` (VARCHAR) - Action type
- `details` (TEXT) - Additional context (JSON)
- `ip_address` (VARCHAR) - User IP address
- `user_agent` (TEXT) - Browser information

#### `predictions`
- Stores ML prediction results for incident classification

For complete database schema, see `Document/DATABASE_SETUP_README.md`

## 🔐 Security

### Authentication & Authorization
- **Google OAuth 2.0** - Secure third-party authentication
- **Role-Based Access Control** - Admin vs Desk Officer permissions
- **Session Management** - Secure session handling with timeout
- **CSRF Protection** - Form token validation

### Audit Logging
- **Comprehensive Tracking** - All user actions logged
- **Detailed Information** - IP addresses, timestamps, user agents
- **Admin Monitoring** - Real-time audit log viewing
- **Data Integrity** - Immutable audit trail

### Data Protection
- **SQL Injection Prevention** - Prepared statements throughout
- **XSS Protection** - Input sanitization and output escaping
- **Input Validation** - Client and server-side validation
- **Secure Headers** - Proper HTTP security headers

## 🐛 Troubleshooting

### Common Issues

1. **Database Connection Failed**
   - Check MySQL service status in XAMPP
   - Verify database credentials
   - Ensure database `p2` exists

2. **Google OAuth Not Working**
   - Verify OAuth credentials in `.env`
   - Check redirect URI configuration in Google Console
   - Ensure redirect URI matches exactly: `http://localhost/p2-local/callback.php`

3. **ML API Not Responding**
   - Ensure Python server is running: `python ml_api/app.py`
   - Check if model files are present
   - Verify port 5001 is not in use
   - Check API health: `curl http://127.0.0.1:5001/health`

4. **Audit Logging Issues**
   - Check database table exists
   - Verify file permissions
   - Review PHP error logs

5. **Permission Denied Errors**
   - Check user role assignments in database
   - Verify session data
   - Review access control logic

### Debug Mode

Enable debug mode by adding to PHP files:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## 📚 Additional Documentation

- [Audit Logging System](Document/AUDIT_LOGGING_README.md)
- [Database Setup Guide](Document/DATABASE_SETUP_README.md)
- [ML Integration Guide](Document/ML_INTEGRATION_GUIDE.md)
- [Map Integration](Document/MAP_INTEGRATION_README.md)
- [Blotter Format](Document/BLOTTER_FORMAT_README.md)
- [Philippine Address Component](Document/PHILIPPINE_ADDRESS_COMPONENT_README.md)

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

### Code Standards
- **PHP**: PSR-12 coding standards
- **JavaScript**: ES6+ with proper error handling
- **CSS**: Tailwind CSS utility classes
- **Security**: Always use prepared statements and input validation

## 📝 License

This project is developed for Barangay San Miguel, Pasig City, Metro Manila.

---

**Version**: 2.0  
**Last Updated**: December 2024  
**Maintainer**: Barangay San Miguel Development Team

## 📞 Support

For technical support or questions:
1. Check the documentation in the `Document/` directory
2. Review PHP error logs
3. Check browser console for JavaScript errors
4. Verify database connectivity and permissions

---

**Made with ❤️ for Barangay San Miguel**

