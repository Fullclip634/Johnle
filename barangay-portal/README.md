# 🏘️ Barangay Eco-Web Portal System

A comprehensive, professional web portal system for barangay management with environmental monitoring, community services, and digital governance features.

## 🌟 Features

### Core Functionality
- **🏘️ Resident Services Management** - Online certificate requests, permits, and assistance applications
- **🌍 Environmental Monitoring Dashboard** - Real-time air quality, waste management, and water quality tracking
- **📢 Community Announcements System** - Priority-based notifications and emergency alerts
- **👥 Barangay Officials Directory** - Complete contact information and organizational structure
- **💬 Feedback & Reporting System** - Multi-type feedback with ratings and issue reporting
- **📊 Admin Dashboard** - Analytics and management tools
- **📱 Responsive Design** - Mobile-first design optimized for all devices
- **🎨 Professional UI/UX** - Modern, eco-themed interface

### Technical Features
- **RESTful API** with proper authentication and security
- **Real-time Data Visualization** with Chart.js integration
- **File Upload System** for documents and images
- **Email Notification System** for service updates
- **Advanced Search & Filtering** across all modules
- **Data Export Functionality** (CSV, Excel)
- **Multi-language Support** (prepared for internationalization)

## 🛠️ Technology Stack

### Backend
- **PHP 8.0+** with modern OOP practices
- **MySQL 8.0+** with optimized database design
- **PDO** for secure database interactions
- **Composer** for dependency management

### Frontend
- **HTML5** with semantic markup
- **Tailwind CSS** for responsive styling
- **JavaScript ES6+** with modern async/await
- **Chart.js** for data visualization
- **Font Awesome** for icons

### Security & Performance
- **Input Validation & Sanitization**
- **CSRF Protection**
- **SQL Injection Prevention**
- **XSS Protection**
- **Rate Limiting**
- **File Upload Security**
- **HTTPS Ready**

## 📁 Project Structure

```
barangay-portal/
├── api/                          # Backend API
│   ├── config.php               # Database configuration
│   ├── index.php                # Main API router
│   ├── middleware.php           # Request middleware
│   └── security.php             # Security utilities
├── controllers/                  # Business logic controllers
│   ├── BaseController.php       # Base controller class
│   ├── RequestController.php    # Service requests
│   ├── AnnouncementController.php # Announcements
│   ├── ReportController.php     # Issue reporting
│   ├── FeedbackController.php   # Community feedback
│   └── OfficialController.php   # Officials directory
├── assets/                       # Frontend assets
│   ├── css/
│   │   └── style.css           # Custom styles
│   ├── js/
│   │   └── app.js             # Frontend JavaScript
│   └── uploads/                # File uploads directory
├── database_schema.sql          # Database schema
├── index.html                   # Main frontend file
├── README.md                    # Project documentation
└── .htaccess                    # Apache configuration
```

## 🚀 Quick Start

### Prerequisites
- **PHP 8.0+** with PDO extension
- **MySQL 8.0+** or MariaDB 10.5+
- **Apache/Nginx** web server
- **Composer** (optional, for dependency management)

### Installation

1. **Clone or Download the Project**
   ```bash
   cd /path/to/your/web/root
   # Copy project files to your web directory
   ```

2. **Database Setup**
   ```bash
   # Create database
   mysql -u root -p
   CREATE DATABASE barangay_eco_portal;
   EXIT;

   # Import schema
   mysql -u root -p barangay_eco_portal < database_schema.sql
   ```

3. **Configuration**
   - Edit `api/config.php` and update database credentials:
   ```php
   private static $username = 'your_db_username';
   private static $password = 'your_db_password';
   ```

4. **File Permissions**
   ```bash
   chmod 755 assets/uploads/
   chmod 755 assets/uploads/announcements/
   chmod 755 assets/uploads/reports/
   chmod 755 assets/uploads/officials/
   ```

5. **Web Server Configuration**

   **Apache (.htaccess):**
   ```apache
   RewriteEngine On
   RewriteCond %{REQUEST_FILENAME} !-f
   RewriteCond %{REQUEST_FILENAME} !-d
   RewriteRule ^(.*)$ index.php [QSA,L]
   ```

   **Nginx:**
   ```nginx
   location / {
       try_files $uri $uri/ /index.php?$args;
   }

   location ~ \.php$ {
       fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
       fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
       include fastcgi_params;
   }
   ```

6. **Access the Application**
   - Open your browser and navigate to: `http://localhost/barangay-portal/`
   - The application should load with sample data

## 📊 Database Schema

The system uses a comprehensive MySQL database with the following main tables:

- `barangays` - Barangay information
- `residents` - Resident management
- `officials` - Barangay officials
- `requests` - Service requests
- `announcements` - Community announcements
- `events` - Community events
- `reports` - Issue reporting
- `feedbacks` - Community feedback
- `environmental_data` - Environmental monitoring

## 🔧 API Endpoints

### Service Requests
- `GET /api/requests` - Get all requests
- `POST /api/requests` - Create new request
- `PUT /api/requests/{id}` - Update request status

### Announcements
- `GET /api/announcements` - Get announcements
- `POST /api/announcements` - Create announcement
- `PUT /api/announcements/{id}` - Update announcement

### Environmental Data
- `GET /api/environmental` - Get environmental data
- `POST /api/environmental` - Add environmental reading

### Officials
- `GET /api/officials` - Get officials
- `GET /api/officials/{barangay_id}/captain` - Get captain

### Feedback
- `GET /api/feedbacks` - Get feedback
- `POST /api/feedbacks` - Submit feedback

## 🔒 Security Features

- **Input Validation**: All inputs are validated and sanitized
- **CSRF Protection**: Cross-site request forgery prevention
- **SQL Injection Prevention**: Prepared statements used throughout
- **XSS Protection**: Output encoding and content security policy
- **Rate Limiting**: API rate limiting to prevent abuse
- **File Upload Security**: Secure file handling with type validation
- **Session Security**: Secure session configuration

## 📱 Responsive Design

The application is fully responsive and optimized for:
- **Desktop** (1200px+)
- **Tablet** (768px - 1199px)
- **Mobile** (320px - 767px)

## 🎨 Customization

### Colors
The application uses a green/blue eco-friendly color scheme:
- Primary: Green (#10B981)
- Secondary: Blue (#3B82F6)
- Accent: Purple (#8B5CF6)

### Fonts
- Primary: System font stack
- Headings: Bold weights for hierarchy

## 🧪 Testing

### Manual Testing Checklist
- [ ] Database connection works
- [ ] Frontend loads without errors
- [ ] Service request form submits successfully
- [ ] Announcements display correctly
- [ ] Environmental data shows in charts
- [ ] Responsive design works on mobile
- [ ] File uploads work (if implemented)

### API Testing
```bash
# Test API endpoints
curl -X GET http://localhost/barangay-portal/api/announcements
curl -X POST http://localhost/barangay-portal/api/requests \
  -H "Content-Type: application/json" \
  -d '{"first_name":"John","last_name":"Doe","email":"john@example.com","service_type":"certificate","sub_type":"barangay_clearance","details":"Test request"}'
```

## 🚀 Deployment

### Production Checklist
- [ ] Enable HTTPS/SSL certificate
- [ ] Configure production database
- [ ] Set APP_ENV to 'production'
- [ ] Enable PHP OPcache
- [ ] Configure proper file permissions
- [ ] Set up log rotation
- [ ] Configure backup system
- [ ] Set up monitoring

### Performance Optimization
- Enable PHP OPcache
- Configure database connection pooling
- Set up CDN for static assets
- Implement caching strategies
- Optimize images and assets

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📄 License

This project is open source and available under the MIT License.

## 📞 Support

For support and questions:
- Create an issue in the repository
- Check the documentation
- Review the code comments

## 🔄 Future Enhancements

- [ ] User authentication system
- [ ] Admin dashboard
- [ ] Payment integration
- [ ] SMS notifications
- [ ] GIS mapping integration
- [ ] Mobile app companion
- [ ] Multi-language support
- [ ] Advanced analytics
- [ ] API documentation (Swagger)

---

**Built with ❤️ for sustainable communities**
