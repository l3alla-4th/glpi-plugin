# ITStats Plugin for GLPI

A comprehensive IT Statistics plugin for GLPI (Gestionnaire Libre de Parc Informatique) that provides detailed analytics and reporting for IT teams.

## 📋 Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Usage](#usage)
- [API Endpoints](#api-endpoints)
- [Database Schema](#database-schema)
- [Permissions](#permissions)
- [Troubleshooting](#troubleshooting)
- [Development](#development)
- [Contributing](#contributing)
- [License](#license)

## 🎯 Overview

The ITStats plugin extends GLPI's functionality by providing comprehensive statistics and analytics for IT teams. It includes SLA monitoring, ticket analysis, technician performance tracking, and customizable reporting features.

## ✨ Features

### Core Features
- **SLA Monitoring**: Track and analyze Service Level Agreement compliance
- **Ticket Analytics**: Comprehensive ticket statistics and trends
- **Technician Performance**: Monitor individual and team performance
- **Custom Reporting**: Generate detailed reports with filtering options
- **Real-time Dashboard**: Live statistics and visualizations
- **Export Capabilities**: Export data in various formats

### Technical Features
- **Permission System**: Granular access control with three permission levels
- **AJAX Integration**: Dynamic data loading and real-time updates
- **Database Optimization**: Efficient queries and data management
- **GLPI Integration**: Seamless integration with GLPI's framework
- **Responsive Design**: Works on desktop and mobile devices

## 🔧 Requirements

### System Requirements
- **GLPI**: Version 10.0.x or 10.1.x
- **PHP**: Version 7.4 or higher
- **MySQL**: Version 5.7 or higher
- **Web Server**: Apache or Nginx
- **XAMPP**: For local development (optional)

### PHP Extensions
- `mysqli` or `pdo_mysql`
- `json`
- `session`
- `mbstring`

## 📦 Installation

### 1. Download and Extract
```bash
# Clone or download the plugin
cd /path/to/glpi/plugins/
git clone [repository-url] itstats
```

### 2. File Permissions
```bash
# Ensure proper permissions
chmod -R 755 itstats/
chown -R www-data:www-data itstats/
```

### 3. GLPI Plugin Installation
1. Log in to GLPI as an administrator
2. Go to **Setup** → **Plugins**
3. Find "IT Team Statistics" in the list
4. Click **Install**
5. Click **Enable**

### 4. Database Setup
The plugin will automatically create the required database tables during installation.

## ⚙️ Configuration

### Initial Setup
1. **Access the Plugin**: Go to **Tools** → **IT Statistics**
2. **Configure SLA Delays**: Set up your SLA parameters
3. **Set Permissions**: Configure user access rights

### SLA Configuration
Navigate to the SLA configuration section to set:
- **Incident Delay**: Default response time for incidents
- **Assistance Delay**: Default response time for assistance requests
- **Evolution Delay**: Default response time for evolution requests

## 🚀 Usage

### Accessing Statistics
1. **Main Dashboard**: Tools → IT Statistics
2. **SLA Monitoring**: View SLA compliance and delays
3. **Ticket Analysis**: Analyze ticket trends and patterns
4. **Technician Reports**: Monitor individual performance

### Permission Levels
The plugin provides three permission levels:

1. **plugin_itstats** (Access)
   - View basic statistics
   - Access the main dashboard

2. **plugin_itstats_config** (Configure)
   - Modify SLA settings
   - Configure plugin parameters
   - Manage system settings

3. **plugin_itstats_export** (Export)
   - Export data and reports
   - Generate custom reports
   - Download statistics

### Setting Permissions
1. Go to **Setup** → **Users** → **Profiles**
2. Select a profile
3. Go to the **IT Statistics** tab
4. Configure the desired permissions
5. Click **Save**

## 🔌 API Endpoints

### Core Endpoints

#### SLA Management
- `GET /ajax/get_sla_delays.php` - Retrieve SLA delay configurations
- `POST /ajax/save_sla_delays.php` - Save SLA delay configurations
- `POST /ajax/update_sla_delay.php` - Update specific SLA delays

#### Ticket Analysis
- `GET /ajax/get_sla_exceeded_tickets.php` - Get tickets exceeding SLA
- `GET /ajax/get_sla_exceeded_tickets_glpi.php` - GLPI-integrated ticket analysis
- `GET /ajax/get_sla_exceeded_tickets_mysqli.php` - Direct MySQL ticket analysis

#### Statistics
- `GET /ajax/stats.php` - General statistics endpoint
- `GET /ajax/check_sla_delays.php` - Check SLA delay status
- `GET /ajax/check_sla_table_glpi.php` - Verify SLA table structure

### Response Format
All API endpoints return JSON responses:
```json
{
  "success": true,
  "data": {...},
  "message": "Operation completed successfully"
}
```

## 🗄️ Database Schema

### Core Tables

#### `glpi_plugin_itstats_sla_delays`
Stores SLA delay configurations:
```sql
CREATE TABLE `glpi_plugin_itstats_sla_delays` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `incident_delay` int(11) NOT NULL DEFAULT 1,
  `assistance_delay` int(11) NOT NULL DEFAULT 5,
  `evolution_delay` int(11) NOT NULL DEFAULT 15,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);
```

#### `glpi_plugin_itstats_ticket_subtypes`
Stores ticket subtype mappings:
```sql
CREATE TABLE `glpi_plugin_itstats_ticket_subtypes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `glpi_category_id` int(11) NOT NULL,
  `custom_name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);
```

### GLPI Integration Tables
The plugin integrates with existing GLPI tables:
- `glpi_tickets` - Ticket data
- `glpi_itilcategories` - Ticket categories
- `glpi_profilerights` - User permissions
- `glpi_users` - User information

## 🔐 Permissions

### Permission System
The plugin uses GLPI's native permission system with three custom rights:

1. **plugin_itstats** (READ)
   - Access to main dashboard
   - View basic statistics

2. **plugin_itstats_config** (READ + UPDATE)
   - Configure SLA settings
   - Modify plugin parameters

3. **plugin_itstats_export** (READ + UPDATE)
   - Export data and reports
   - Generate custom reports

### Permission Management
Permissions are managed through GLPI's profile system:
- **Setup** → **Users** → **Profiles**
- Select profile → **IT Statistics** tab
- Configure permissions → **Save**

## 🛠️ Troubleshooting

### Common Issues

#### Plugin Not Appearing
1. Check if the plugin is installed and enabled
2. Verify file permissions
3. Check GLPI error logs
4. Ensure PHP extensions are installed

#### Permission Issues
1. Verify user has appropriate profile permissions
2. Check if permissions are properly saved
3. Clear browser cache and cookies
4. Restart web server if necessary

#### Database Errors
1. Check database connection
2. Verify table structure
3. Run installation script again
4. Check MySQL error logs

#### AJAX Errors
1. Check browser console for JavaScript errors
2. Verify AJAX endpoints are accessible
3. Check PHP error logs
4. Ensure proper file permissions

### Debug Mode
Enable debug logging by adding to `config/config_db.php`:
```php
$_CFG_GLPI['debug_mode'] = true;
```

### Error Logs
Check these locations for error information:
- **GLPI Logs**: `/var/log/glpi/`
- **PHP Logs**: `/var/log/php/`
- **Web Server Logs**: `/var/log/apache2/` or `/var/log/nginx/`

## 🏗️ Development

### Project Structure
```
itstats/
├── ajax/                 # AJAX endpoints
├── css/                  # Stylesheets
├── docs/                 # Documentation
├── front/                # Frontend pages
├── inc/                  # Core classes
├── install/              # Installation scripts
├── locales/              # Language files
├── scripts/              # Utility scripts
├── setup.php            # Plugin initialization
└── plugin.xml           # Plugin metadata
```

### Core Classes

#### `PluginItstatsProfile`
Manages plugin permissions and profile integration.

#### `PluginItstatsStats`
Core statistics and data processing class.

#### `PluginItstatsMenu`
Handles menu integration and navigation.

### Adding New Features
1. Create new class in `inc/` directory
2. Register class in `setup.php`
3. Add AJAX endpoints in `ajax/` directory
4. Update permissions if needed
5. Test thoroughly

### Code Standards
- Follow GLPI coding standards
- Use proper error handling
- Include comprehensive comments
- Test all functionality
- Update documentation

## 🤝 Contributing

### Development Setup
1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

### Testing
- Test on multiple GLPI versions
- Verify all permissions work correctly
- Check AJAX functionality
- Test database operations
- Validate user interface

### Code Review
- Ensure code follows GLPI standards
- Verify security best practices
- Check for proper error handling
- Validate documentation updates

## 📄 License

This project is licensed under the GPL v2+ License - see the [LICENSE](LICENSE) file for details.

## 📞 Support

### Getting Help
- Check the [troubleshooting section](#troubleshooting)
- Review the [GLPI documentation](https://glpi-project.org/documentation/)
- Search existing issues
- Create a new issue with detailed information

### Reporting Issues
When reporting issues, please include:
- GLPI version
- Plugin version
- PHP version
- Error messages
- Steps to reproduce
- Expected vs actual behavior

### Feature Requests
For feature requests, please:
- Describe the desired functionality
- Explain the use case
- Provide examples if possible
- Consider implementation complexity

---

**Version**: 1.0.0  
**Last Updated**: December 2024  
**GLPI Compatibility**: 10.0.x - 10.1.x 