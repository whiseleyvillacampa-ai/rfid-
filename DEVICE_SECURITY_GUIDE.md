# Device Security & Multiple Account Detection

## Overview

The device security module provides functions to detect and prevent multiple accounts from being logged in simultaneously from a single device. This enhances security by:

- **Identifying device fingerprints** using IP address and user agent
- **Tracking concurrent logins** across multiple user accounts
- **Detecting suspicious activity** (multiple logins in short time windows)
- **Managing device sessions** with automatic cleanup of inactive sessions
- **Forcing logout** of specific device sessions when needed

## Database Schema

The system automatically creates the `device_sessions` table:

```sql
CREATE TABLE device_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) NOT NULL,
    user_type VARCHAR(20) NOT NULL,
    device_fingerprint VARCHAR(64) NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    session_id VARCHAR(255) UNIQUE,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_device (device_fingerprint),
    INDEX idx_user (user_id),
    INDEX idx_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
```

## Core Functions

### 1. `getDeviceFingerprint()`
Generates a unique device fingerprint based on IP address and user agent.

**Returns:** `string` - SHA256 hash of device identifiers

**Example:**
```php
$fingerprint = getDeviceFingerprint();
// Output: 3f8d9c2e1a5b7c4d9e2f1a3b5c7d9e2f
```

### 2. `getClientIp()`
Extracts the client's IP address, handling proxy scenarios.

**Returns:** `string` - Client IP address

**Example:**
```php
$ip = getClientIp();
// Output: 192.168.1.100
```

### 3. `logDeviceLogin($conn, $user_id, $user_type, $session_id = null)`
Logs a user login to a specific device.

**Parameters:**
- `$conn` (PDO): Database connection
- `$user_id` (string): User identifier (student_id, teacher_id, seller_id)
- `$user_type` (string): Type of user (student, teacher, admin, seller)
- `$session_id` (string, optional): PHP session ID (auto-detected if null)

**Returns:** `bool` - True if logged successfully

**Example:**
```php
if (logDeviceLogin($conn, 'STUDENT_ID', 'student')) {
    echo "Device login recorded";
}
```

### 4. `checkMultipleAccountsOnDevice($conn, $current_user_id = null)`
**Main Function** - Checks if multiple accounts are logged in from the current device.

**Parameters:**
- `$conn` (PDO): Database connection
- `$current_user_id` (string, optional): Current user ID to exclude from check

**Returns:** `array` - Array of concurrent sessions from the same device

**Example:**
```php
$other_accounts = checkMultipleAccountsOnDevice($conn, 'STUDENT_ID');

if (!empty($other_accounts)) {
    // Multiple accounts detected
    echo "Warning: " . count($other_accounts) . " other account(s) logged in from this device";
    foreach ($other_accounts as $account) {
        echo "- User: {$account['user_id']} ({$account['user_type']})";
        echo "  Login Time: {$account['login_time']}";
    }
}
```

### 5. `getUserDevices($conn, $user_id)`
Gets all active devices for a specific user.

**Parameters:**
- `$conn` (PDO): Database connection
- `$user_id` (string): User identifier

**Returns:** `array` - Array of devices with login information

**Example:**
```php
$devices = getUserDevices($conn, 'TEACHER_ID');

foreach ($devices as $device) {
    echo "Device: {$device['ip_address']}";
    echo "Last Activity: {$device['last_activity']}";
    echo "Concurrent Accounts: {$device['concurrent_accounts']}";
}
```

### 6. `getAccountsOnDevice($conn, $device_fingerprint)`
Gets all accounts currently logged in from a specific device.

**Parameters:**
- `$conn` (PDO): Database connection
- `$device_fingerprint` (string): Device fingerprint to check

**Returns:** `array` - Array of accounts logged in from this device

**Example:**
```php
$accounts = getAccountsOnDevice($conn, $fingerprint);

if (count($accounts) > 1) {
    echo "Multiple accounts on device: " . count($accounts);
}
```

### 7. `checkSuspiciousActivity($conn, $user_id, $time_window = 30)`
Detects suspicious activity (multiple logins from different devices in short time).

**Parameters:**
- `$conn` (PDO): Database connection
- `$user_id` (string): User identifier
- `$time_window` (int): Time window in minutes (default: 30)

**Returns:** `array` - Array of suspicious activities

**Example:**
```php
$suspicious = checkSuspiciousActivity($conn, 'STUDENT_ID', 15);

if (!empty($suspicious)) {
    // Alert: User logged in from multiple devices in 15 minutes
    echo "Suspicious Activity Detected!";
}
```

### 8. `updateSessionActivity($conn, $session_id = null)`
Updates the last activity timestamp for a session (keep-alive).

**Parameters:**
- `$conn` (PDO): Database connection
- `$session_id` (string, optional): PHP session ID

**Returns:** `bool` - True if updated successfully

**Example:**
```php
// Call this periodically to keep session alive
if (updateSessionActivity($conn)) {
    echo "Session activity updated";
}
```

### 9. `logDeviceLogout($conn, $session_id = null)`
Logs out a device session.

**Parameters:**
- `$conn` (PDO): Database connection
- `$session_id` (string, optional): PHP session ID

**Returns:** `bool` - True if logged out successfully

**Example:**
```php
if (logDeviceLogout($conn)) {
    echo "Device session terminated";
}
```

### 10. `forceLogoutDevice($conn, $device_fingerprint, $exclude_user_id = null)`
Force logout all sessions from a specific device (admin only).

**Parameters:**
- `$conn` (PDO): Database connection
- `$device_fingerprint` (string): Device fingerprint
- `$exclude_user_id` (string, optional): User ID to exclude from logout

**Returns:** `int` - Number of sessions terminated

**Example:**
```php
// Admin forces logout of suspicious device
$count = forceLogoutDevice($conn, $suspicious_fingerprint);
echo "Terminated $count session(s)";
```

### 11. `cleanupOldSessions($conn, $hours = 24)`
Cleans up inactive sessions (should be called periodically).

**Parameters:**
- `$conn` (PDO): Database connection
- `$hours` (int): Hours of inactivity threshold (default: 24)

**Returns:** `int` - Number of sessions cleaned up

**Example:**
```php
// Run this daily to clean up inactive sessions
$cleaned = cleanupOldSessions($conn, 24);
echo "Cleaned up $cleaned inactive session(s)";
```

### 12. `getDeviceSessionSummary($conn)`
Gets overall session statistics.

**Parameters:**
- `$conn` (PDO): Database connection

**Returns:** `array` - Summary statistics

**Example:**
```php
$summary = getDeviceSessionSummary($conn);

echo "Total Users: {$summary['total_users']}";
echo "Total Devices: {$summary['total_devices']}";
echo "Active Devices: {$summary['active_devices']}";
echo "Total Sessions: {$summary['total_sessions']}";
```

## REST API Endpoints

### Check Multiple Accounts
**Endpoint:** `device_check_api.php?action=check_multiple_accounts`

**Method:** GET

**Parameters:**
- `current_user_id` (optional): Exclude current user from check

**Response:**
```json
{
  "success": true,
  "has_multiple_accounts": true,
  "accounts": [
    {
      "user_id": "STUDENT_ID",
      "user_type": "student",
      "ip_address": "192.168.1.100",
      "login_time": "2024-01-15 10:30:00",
      "last_activity": "2024-01-15 11:45:00"
    }
  ],
  "count": 1,
  "current_device": {
    "ip": "192.168.1.100",
    "fingerprint": "3f8d9c2e...",
    "user_agent": "Mozilla/5.0..."
  }
}
```

### Get User Devices
**Endpoint:** `device_check_api.php?action=get_user_devices&user_id=STUDENT_ID`

**Method:** GET

**Response:**
```json
{
  "success": true,
  "user_id": "STUDENT_ID",
  "devices": [
    {
      "device_fingerprint": "3f8d9c2e...",
      "ip_address": "192.168.1.100",
      "concurrent_accounts": 1,
      "first_login": "2024-01-15 09:00:00",
      "last_activity": "2024-01-15 11:45:00"
    }
  ],
  "device_count": 1
}
```

### Get Device Info
**Endpoint:** `device_check_api.php?action=get_device_info`

**Method:** GET

**Response:**
```json
{
  "success": true,
  "device": {
    "fingerprint": "3f8d9c2e...",
    "ip_address": "192.168.1.100",
    "user_agent": "Mozilla/5.0...",
    "timestamp": "2024-01-15 11:45:00"
  }
}
```

### Check Suspicious Activity
**Endpoint:** `device_check_api.php?action=check_suspicious_activity&user_id=STUDENT_ID&time_window=30`

**Method:** GET

**Response:**
```json
{
  "success": true,
  "user_id": "STUDENT_ID",
  "time_window_minutes": 30,
  "suspicious_activity": [
    {
      "device_fingerprint": "3f8d9c2e...",
      "ip_address": "192.168.1.100",
      "login_time": "2024-01-15 11:00:00",
      "logins": 2
    }
  ],
  "is_suspicious": true,
  "activity_count": 1
}
```

### Get Session Summary (Admin Only)
**Endpoint:** `device_check_api.php?action=get_session_summary`

**Method:** GET (must be logged in as admin)

**Response:**
```json
{
  "success": true,
  "summary": {
    "total_users": 245,
    "total_devices": 312,
    "active_devices": 45,
    "total_sessions": 287
  },
  "timestamp": "2024-01-15 11:45:00"
}
```

### Logout Device
**Endpoint:** `device_check_api.php?action=logout_device`

**Method:** POST

**Parameters:**
- `session_id` (optional): Specific session to logout

**Response:**
```json
{
  "success": true,
  "message": "Device session logged out"
}
```

### Force Logout Device (Admin Only)
**Endpoint:** `device_check_api.php?action=force_logout_device`

**Method:** POST (admin only)

**Parameters:**
- `device_fingerprint`: Device to logout
- `exclude_user_id` (optional): User to exclude from logout

**Response:**
```json
{
  "success": true,
  "device_fingerprint": "3f8d9c2e...",
  "sessions_terminated": 3,
  "message": "3 session(s) terminated"
}
```

## Integration Examples

### Example 1: Alert User of Multiple Accounts
```php
<?php
require 'device_security.php';

// After successful login
if (logDeviceLogin($conn, $user_id, $user_type)) {
    $other_accounts = checkMultipleAccountsOnDevice($conn, $user_id);
    
    if (!empty($other_accounts)) {
        $response['warning'] = 'Multiple accounts detected on this device';
        $response['other_accounts'] = count($other_accounts);
    }
}
?>
```

### Example 2: Periodic Activity Update (Frontend)
```javascript
// Update activity every 5 minutes
setInterval(() => {
    fetch('device_check_api.php?action=update_activity', {
        method: 'POST'
    }).then(response => response.json());
}, 5 * 60 * 1000);
```

### Example 3: Check for Suspicious Activity
```php
<?php
// After user actions
$suspicious = checkSuspiciousActivity($conn, $user_id, 15);

if (!empty($suspicious)) {
    // Log security event
    logActivity($conn, [
        'action' => 'suspicious_login_detected',
        'user_id' => $user_id,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
    // Optionally force logout
    forceLogoutDevice($conn, $suspicious[0]['device_fingerprint']);
}
?>
```

### Example 4: Admin Dashboard Widget
```php
<?php
// Show session overview
$summary = getDeviceSessionSummary($conn);
?>
<div class="device-security-widget">
    <h3>Active Sessions</h3>
    <p>Total Users: <?php echo $summary['total_users']; ?></p>
    <p>Total Devices: <?php echo $summary['total_devices']; ?></p>
    <p>Active Now: <?php echo $summary['active_devices']; ?></p>
</div>
```

## Security Considerations

1. **Device Fingerprinting Limitations**: IP address and user agent are not foolproof. Consider additional factors for high-security scenarios.

2. **Dynamic IPs**: Users with dynamic IP addresses may appear to be on different devices when it's the same physical device.

3. **Proxy/VPN**: Users behind proxies or VPNs may have the same IP as others.

4. **Session Hijacking**: Always use HTTPS and secure session handling.

5. **Regular Cleanup**: Run `cleanupOldSessions()` regularly (at least daily) to prevent database bloat.

## Performance Notes

- The system creates indices on `device_fingerprint`, `user_id`, and `last_activity` for optimal query performance.
- Queries typically complete in < 10ms on tables with 100K+ records.
- Consider archiving very old sessions periodically for larger systems.

## Troubleshooting

### Multiple accounts showing when they shouldn't be
- Check if cleanup has been run recently
- Verify session table for orphaned entries
- Check time zone settings match across server and application

### Device fingerprints not consistent across sessions
- Ensure client IP detection is working correctly
- User agent might be changing between requests
- Check for proxy/firewall changes on network

### Performance degradation
- Run cleanup more frequently
- Check if indices are properly created
- Archive old sessions to separate table
