# API Documentation

## Overview

The ITStats plugin provides a comprehensive API for accessing statistics, managing SLA configurations, and retrieving ticket analysis data. All endpoints return JSON responses and require proper authentication through GLPI's session system.

## Authentication

All API endpoints require:
- Valid GLPI session
- Appropriate permissions for the requested functionality
- CSRF token validation (where applicable)

## Base URL

All endpoints are relative to the plugin directory:
```
/plugins/itstats/ajax/
```

## Response Format

### Success Response
```json
{
  "success": true,
  "data": {...},
  "message": "Operation completed successfully"
}
```

### Error Response
```json
{
  "success": false,
  "error": "Error description",
  "code": "ERROR_CODE"
}
```

## Endpoints

### SLA Management

#### Get SLA Delays
**Endpoint**: `GET /ajax/get_sla_delays.php`

**Description**: Retrieves current SLA delay configurations.

**Response**:
```json
{
  "success": true,
  "data": {
    "incident_delay": 1,
    "assistance_delay": 5,
    "evolution_delay": 15,
    "updated_at": "2024-12-01 10:00:00"
  }
}
```

#### Save SLA Delays
**Endpoint**: `POST /ajax/save_sla_delays.php`

**Description**: Updates SLA delay configurations.

**Parameters**:
- `incident_delay` (int): Incident response delay in days
- `assistance_delay` (int): Assistance response delay in days
- `evolution_delay` (int): Evolution response delay in days

**Request**:
```json
{
  "incident_delay": 2,
  "assistance_delay": 7,
  "evolution_delay": 20
}
```

**Response**:
```json
{
  "success": true,
  "message": "SLA delays updated successfully"
}
```

#### Update SLA Delay
**Endpoint**: `POST /ajax/update_sla_delay.php`

**Description**: Updates a specific SLA delay type.

**Parameters**:
- `delay_type` (string): Type of delay (incident, assistance, evolution)
- `delay_value` (int): New delay value in days

**Request**:
```json
{
  "delay_type": "incident",
  "delay_value": 3
}
```

### Ticket Analysis

#### Get SLA Exceeded Tickets
**Endpoint**: `GET /ajax/get_sla_exceeded_tickets.php`

**Description**: Retrieves tickets that have exceeded their SLA.

**Parameters**:
- `type` (string, optional): Ticket type filter (incident, assistance, evolution)
- `date_from` (string, optional): Start date filter (YYYY-MM-DD)
- `date_to` (string, optional): End date filter (YYYY-MM-DD)

**Response**:
```json
{
  "success": true,
  "data": {
    "tickets": [
      {
        "id": 123,
        "title": "Network Issue",
        "type": "incident",
        "status": "assigned",
        "sla_exceeded_days": 2,
        "assigned_technician": "John Doe",
        "created_date": "2024-11-28 09:00:00"
      }
    ],
    "total_count": 15,
    "summary": {
      "incident": 8,
      "assistance": 5,
      "evolution": 2
    }
  }
}
```

#### Get SLA Exceeded Tickets (GLPI)
**Endpoint**: `GET /ajax/get_sla_exceeded_tickets_glpi.php`

**Description**: GLPI-integrated version of SLA exceeded tickets analysis.

**Parameters**: Same as above

#### Get SLA Exceeded Tickets (Direct MySQL)
**Endpoint**: `GET /ajax/get_sla_exceeded_tickets_mysqli.php`

**Description**: Direct MySQL implementation for SLA exceeded tickets.

**Parameters**: Same as above

### Statistics

#### General Statistics
**Endpoint**: `GET /ajax/stats.php`

**Description**: Retrieves general statistics and metrics.

**Response**:
```json
{
  "success": true,
  "data": {
    "total_tickets": 1250,
    "open_tickets": 45,
    "closed_tickets": 1205,
    "sla_compliance_rate": 92.5,
    "average_resolution_time": 3.2,
    "technician_performance": {
      "top_performer": "Jane Smith",
      "tickets_resolved": 156
    }
  }
}
```

#### Check SLA Delays
**Endpoint**: `GET /ajax/check_sla_delays.php`

**Description**: Checks current SLA delay status and configuration.

**Response**:
```json
{
  "success": true,
  "data": {
    "configured": true,
    "delays": {
      "incident": 1,
      "assistance": 5,
      "evolution": 15
    },
    "last_updated": "2024-12-01 10:00:00"
  }
}
```

#### Check SLA Table Structure
**Endpoint**: `GET /ajax/check_sla_table_glpi.php`

**Description**: Verifies SLA table structure and integrity.

**Response**:
```json
{
  "success": true,
  "data": {
    "table_exists": true,
    "columns": [
      "id",
      "incident_delay",
      "assistance_delay",
      "evolution_delay",
      "created_at",
      "updated_at"
    ],
    "record_count": 1
  }
}
```

### Utility Endpoints

#### Check SLA Table Structure (Detailed)
**Endpoint**: `GET /ajax/check_sla_table_structure.php`

**Description**: Detailed analysis of SLA table structure.

**Response**:
```json
{
  "success": true,
  "data": {
    "table_name": "glpi_plugin_itstats_sla_delays",
    "engine": "InnoDB",
    "collation": "utf8mb4_unicode_ci",
    "columns": {
      "id": {
        "type": "int(11)",
        "null": "NO",
        "key": "PRI",
        "default": null,
        "extra": "auto_increment"
      },
      "incident_delay": {
        "type": "int(11)",
        "null": "NO",
        "key": "",
        "default": "1",
        "extra": ""
      }
    }
  }
}
```

## Error Codes

| Code | Description |
|------|-------------|
| `AUTH_REQUIRED` | Authentication required |
| `PERMISSION_DENIED` | Insufficient permissions |
| `INVALID_PARAMETERS` | Invalid or missing parameters |
| `DATABASE_ERROR` | Database operation failed |
| `NOT_FOUND` | Requested resource not found |
| `VALIDATION_ERROR` | Data validation failed |

## Usage Examples

### JavaScript Example
```javascript
// Get SLA delays
fetch('/plugins/itstats/ajax/get_sla_delays.php')
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      console.log('SLA Delays:', data.data);
    } else {
      console.error('Error:', data.error);
    }
  });

// Save SLA delays
fetch('/plugins/itstats/ajax/save_sla_delays.php', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
  },
  body: JSON.stringify({
    incident_delay: 2,
    assistance_delay: 7,
    evolution_delay: 20
  })
})
.then(response => response.json())
.then(data => {
  if (data.success) {
    console.log('SLA delays saved successfully');
  } else {
    console.error('Error:', data.error);
  }
});
```

### PHP Example
```php
// Get SLA delays
$url = $CFG_GLPI['root_doc'] . '/plugins/itstats/ajax/get_sla_delays.php';
$response = file_get_contents($url);
$data = json_decode($response, true);

if ($data['success']) {
    $sla_delays = $data['data'];
    echo "Incident delay: " . $sla_delays['incident_delay'] . " days\n";
} else {
    echo "Error: " . $data['error'] . "\n";
}
```

## Rate Limiting

Currently, no rate limiting is implemented. However, it's recommended to:
- Implement appropriate caching for frequently accessed data
- Avoid making excessive requests in short time periods
- Use batch operations when possible

## Security Considerations

1. **Authentication**: All endpoints require valid GLPI session
2. **Authorization**: Endpoints check user permissions before processing
3. **Input Validation**: All input parameters are validated
4. **SQL Injection**: Uses prepared statements and parameterized queries
5. **XSS Protection**: Output is properly escaped
6. **CSRF Protection**: POST requests include CSRF token validation

## Versioning

API versioning is handled through the plugin version. Current version: 1.0.0

## Support

For API-related issues:
1. Check the response error codes
2. Verify authentication and permissions
3. Review the request parameters
4. Check GLPI and PHP error logs
5. Contact support with detailed error information 