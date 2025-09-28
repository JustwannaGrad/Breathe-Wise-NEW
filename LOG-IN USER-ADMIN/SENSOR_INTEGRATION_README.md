# BreatheWise Real Sensor Integration

This document explains how to set up and use the real sensor integration system that replaces the mock data with actual sensor readings.

## Overview

The BreatheWise application now includes a comprehensive real sensor integration system that can:

- Connect to actual IoT sensors via HTTP APIs
- Store sensor readings in a database
- Provide real-time data updates
- Handle connection failures gracefully with offline mode
- Support multiple sensor types (PM2.5, PM10, CO2, VOC, Temperature, Humidity)

## Files Added/Modified

### New Files:
- `assets/js/sensor-service.js` - Main sensor service for real-time data handling
- `api/sensors.php` - Backend API endpoint for sensor data
- `SENSOR_INTEGRATION_README.md` - This documentation

### Modified Files:
- `assets/js/app.js` - Updated to use real sensor service instead of mock data
- `indexadmin.html` - Updated script references
- `database_setup.sql` - Added sensor_readings table

### Removed Files:
- `assets/js/mock.js` - Mock data generator (no longer needed)

## Database Setup

Run the updated `database_setup.sql` to create the sensor readings table:

```sql
-- Sensor Readings Table
CREATE TABLE IF NOT EXISTS sensor_readings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sensor_type VARCHAR(20) NOT NULL,
    value DECIMAL(10, 2) NOT NULL,
    unit VARCHAR(10) NOT NULL,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sensor_type (sensor_type),
    INDEX idx_timestamp (timestamp),
    INDEX idx_sensor_timestamp (sensor_type, timestamp)
);
```

## Sensor Service Features

### Real-time Data Updates
- Automatic data fetching every 2 seconds
- Real-time chart updates
- Connection status monitoring

### Connection Management
- Automatic reconnection on failure
- Exponential backoff for reconnection attempts
- Graceful fallback to offline mode
- Connection status indicator in the UI

### Data Processing
- Sensor reading validation
- Status determination based on thresholds
- Data history management for charts
- Unit conversion and formatting

### Error Handling
- Comprehensive error logging
- User-friendly error messages
- Offline mode with simulated data

## Supported Sensor Types

| Sensor Type | Unit | Description | Status Thresholds |
|-------------|------|-------------|-------------------|
| PM2.5 | µg/m³ | Fine Particulate Matter | Good: 0-12, Moderate: 12-35, Poor: 35-55, Severe: 55+ |
| PM10 | µg/m³ | Coarse Particulate Matter | Good: 0-54, Moderate: 54-154, Poor: 154-254, Severe: 254+ |
| CO2 | ppm | Carbon Dioxide | Good: 0-800, Moderate: 800-1200, Poor: 1200-2000, Severe: 2000+ |
| VOC | ppb | Volatile Organic Compounds | Good: 0-200, Moderate: 200-600, Poor: 600-2000, Severe: 2000+ |
| Temperature | °C | Temperature | Good: 18-24, Moderate: 24-28, Poor: 28-32, Severe: 32+ |
| Humidity | % | Relative Humidity | Good: 30-50, Moderate: 50-70, Poor: 70-80, Severe: 80+ |

## Integration Options

### 1. HTTP API Integration

For sensors that provide HTTP APIs, update the `getRealSensorData()` method in `api/sensors.php`:

```php
// Example for HTTP-based sensors
$sensorEndpoints = [
    'pm25' => 'http://sensor-device-1.local/pm25',
    'pm10' => 'http://sensor-device-1.local/pm10',
    'co2' => 'http://sensor-device-2.local/co2',
    'voc' => 'http://sensor-device-2.local/voc',
    'temperature' => 'http://sensor-device-3.local/temp',
    'humidity' => 'http://sensor-device-3.local/humidity'
];
```

### 2. Serial Connection (Arduino/Raspberry Pi)

For local sensors connected via serial port, you can integrate using PHP serial functions or Python integration.

### 3. MQTT Integration

For IoT sensors using MQTT protocol, integrate with an MQTT broker:

```php
// Example MQTT integration
require 'phpMQTT.php';

$mqtt = new phpMQTT('broker.hivemq.com', 1883, 'BreatheWise');
if ($mqtt->connect()) {
    $topics['sensors/pm25'] = ['qos' => 0, 'function' => 'handlePM25'];
    $topics['sensors/pm10'] = ['qos' => 0, 'function' => 'handlePM10'];
    $mqtt->subscribe($topics, 0);
}
```

### 4. IoT Platform APIs

Integration with cloud IoT platforms like AWS IoT, Azure IoT Hub, or Google Cloud IoT.

## API Endpoints

### GET /api/sensors.php?path=readings
Returns current sensor readings from all available sources.

**Response:**
```json
{
  "success": true,
  "data": {
    "sensors": {
      "pm25": {
        "value": 15.5,
        "unit": "µg/m³",
        "timestamp": 1640995200000
      },
      "co2": {
        "value": 650,
        "unit": "ppm",
        "timestamp": 1640995200000
      }
    }
  },
  "source": "real|database|simulated"
}
```

### POST /api/sensors.php
Stores a sensor reading in the database.

**Request:**
```json
{
  "sensor_type": "pm25",
  "value": 15.5,
  "unit": "µg/m³"
}
```

### GET /api/sensors.php?path=history/pm25&hours=24
Returns historical data for a specific sensor.

## Configuration

### Sensor Service Configuration

The sensor service can be configured by modifying the `SensorService` class:

```javascript
// Update base URL if needed
this.baseUrl = 'api/sensors';

// Adjust update intervals
this.updateInterval = setInterval(async () => {
  await this.updateSensorData();
}, 2000); // Update every 2 seconds

// Configure reconnection settings
this.maxReconnectAttempts = 5;
this.reconnectDelay = 1000;
```

### Threshold Configuration

Update sensor thresholds in the `determineStatus()` method:

```javascript
const thresholds = {
  pm25: { good: [0, 12], moderate: [12, 35], poor: [35, 55], severe: [55, 150] },
  // ... other sensors
};
```

## Offline Mode

When real sensors are unavailable, the system automatically switches to offline mode:

- Generates realistic simulated data
- Continues to update charts and displays
- Shows "Disconnected" status indicator
- Attempts to reconnect periodically

## Monitoring and Logging

### Connection Status
The system provides visual feedback about connection status:
- 🟢 Connected: Real sensor data
- 🔴 Disconnected: Offline mode

### Console Logging
Enable browser console to see detailed logs:
- Connection attempts and failures
- Data update events
- Error messages and warnings

### Database Monitoring
Monitor sensor readings in the database:
```sql
SELECT sensor_type, value, unit, timestamp
FROM sensor_readings
ORDER BY timestamp DESC
LIMIT 10;
```

## Troubleshooting

### Common Issues

1. **No sensor data displayed**
   - Check browser console for connection errors
   - Verify API endpoint is accessible
   - Ensure database connection is working

2. **Connection failures**
   - Check network connectivity
   - Verify sensor devices are online
   - Check firewall settings

3. **Database errors**
   - Ensure sensor_readings table exists
   - Check database permissions
   - Verify database connection in config.php

### Debug Mode

Enable debug mode by adding to browser console:
```javascript
localStorage.setItem('sensorDebug', 'true');
```

## Future Enhancements

Potential improvements for the sensor integration:

1. **WebSocket Support** - Real-time bidirectional communication
2. **Sensor Calibration** - In-app sensor calibration tools
3. **Alert System** - Advanced alerting based on sensor thresholds
4. **Data Export** - Export sensor data to CSV/Excel
5. **Historical Analytics** - Advanced data analysis and reporting
6. **Mobile App Integration** - Sync data with mobile applications

## Support

For issues or questions regarding the sensor integration:

1. Check the browser console for error messages
2. Verify all required files are properly loaded
3. Ensure database is set up correctly
4. Test API endpoints directly
5. Check sensor device connectivity

## Security Considerations

- Validate all sensor data inputs
- Implement proper authentication for sensor APIs
- Use HTTPS for all sensor communications
- Regularly update sensor firmware
- Monitor for unusual data patterns that might indicate sensor tampering
