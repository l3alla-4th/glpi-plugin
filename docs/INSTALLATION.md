# Installation Guide

## Prerequisites

Before installing the ITStats plugin, ensure you have:

- **GLPI**: Version 10.0.x or 10.1.x installed and running
- **PHP**: Version 7.4 or higher
- **MySQL**: Version 5.7 or higher
- **Web Server**: Apache or Nginx configured
- **Administrator Access**: To GLPI with plugin installation permissions

## Step-by-Step Installation

### 1. Download the Plugin

#### Option A: Manual Download
1. Download the plugin archive from the releases page
2. Extract the archive to your GLPI plugins directory:
   ```bash
   cd /path/to/glpi/plugins/
   unzip itstats-plugin.zip
   ```

#### Option B: Git Clone
```bash
cd /path/to/glpi/plugins/
git clone [repository-url] itstats
```

### 2. Set File Permissions

Ensure proper file permissions for the plugin:

```bash
# Set directory permissions
chmod -R 755 itstats/
chown -R www-data:www-data itstats/

# Set specific file permissions
chmod 644 itstats/plugin.xml
chmod 644 itstats/setup.php
```

### 3. Install via GLPI Interface

1. **Log in to GLPI** as an administrator
2. Navigate to **Setup** → **Plugins**
3. Look for "IT Team Statistics" in the plugin list
4. Click the **Install** button
5. Wait for the installation to complete
6. Click **Enable** to activate the plugin

### 4. Verify Installation

After installation, verify that:

1. **Plugin appears** in the Tools menu
2. **Database tables** are created (check `glpi_plugin_itstats_*` tables)
3. **Permissions** are available in profile settings

## Database Setup

The plugin automatically creates the following tables during installation:

### `glpi_plugin_itstats_sla_delays`
```sql
CREATE TABLE `glpi_plugin_itstats_sla_delays` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `incident_delay` int(11) NOT NULL DEFAULT 1,
  `assistance_delay` int(11) NOT NULL DEFAULT 5,
  `evolution_delay` int(11) NOT NULL DEFAULT 15,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### `glpi_plugin_itstats_ticket_subtypes`
```sql
CREATE TABLE `glpi_plugin_itstats_ticket_subtypes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `glpi_category_id` int(11) NOT NULL,
  `custom_name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## Initial Configuration

### 1. Set Up Permissions

1. Go to **Setup** → **Users** → **Profiles**
2. Select the profile you want to configure
3. Go to the **IT Statistics** tab
4. Configure the desired permissions:
   - **plugin_itstats**: Access to view statistics
   - **plugin_itstats_config**: Configure SLA settings
   - **plugin_itstats_export**: Export data and reports
5. Click **Save**

### 2. Configure SLA Delays

1. Go to **Tools** → **IT Statistics**
2. Navigate to the SLA configuration section
3. Set the default delays for:
   - **Incident Delay**: Response time for incidents (default: 1 day)
   - **Assistance Delay**: Response time for assistance requests (default: 5 days)
   - **Evolution Delay**: Response time for evolution requests (default: 15 days)
4. Save the configuration

## Troubleshooting Installation

### Common Issues

#### Plugin Not Appearing in List
- **Cause**: File permissions or missing files
- **Solution**: Check file permissions and ensure all files are present

#### Installation Fails
- **Cause**: Database connection issues or insufficient permissions
- **Solution**: Verify database connectivity and user permissions

#### Tables Not Created
- **Cause**: Database user lacks CREATE TABLE permissions
- **Solution**: Grant necessary database permissions

#### Permission Tab Not Visible
- **Cause**: Plugin not properly registered
- **Solution**: Reinstall the plugin and clear cache

### Verification Commands

Check if tables exist:
```sql
SHOW TABLES LIKE 'glpi_plugin_itstats_%';
```

Check plugin registration:
```sql
SELECT * FROM glpi_plugins WHERE directory = 'itstats';
```

Check permissions:
```sql
SELECT * FROM glpi_profilerights WHERE name LIKE 'plugin_itstats%';
```

## Post-Installation

After successful installation:

1. **Test the plugin** by accessing the main dashboard
2. **Configure SLA settings** according to your requirements
3. **Set up user permissions** for different roles
4. **Test the export functionality** if needed
5. **Monitor the logs** for any errors

## Uninstallation

To uninstall the plugin:

1. Go to **Setup** → **Plugins**
2. Find "IT Team Statistics"
3. Click **Uninstall**
4. Confirm the uninstallation

**Note**: Uninstallation will remove all plugin data and tables from the database.

## Support

If you encounter issues during installation:

1. Check the [troubleshooting section](../README.md#troubleshooting)
2. Review GLPI and PHP error logs
3. Verify system requirements
4. Contact support with detailed error information 