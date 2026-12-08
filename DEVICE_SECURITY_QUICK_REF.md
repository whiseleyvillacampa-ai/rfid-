# Device Security Quick Reference

## Quick Start

### 1. Include in Your File
```php
<?php
require 'device_security.php';
```

### 2. Main Function to Check Multiple Accounts
```php
// Check if other accounts are logged in from this device
$other_accounts = checkMultipleAccountsOnDevice($conn, $current_user_id);

if (!empty($other_accounts)) {
    echo "Warning! " . count($other_accounts) . " other account(s) logged in from this device";
}
```

### 3. Integration Points

#### Already Integrated:
- ✅ `login_api.php` - Student, Teacher, Admin, Seller unified login
- ✅ `seller_login_api.php` - Seller-specific login
- ✅ Login responses now include `other_devices` flag

#### What Happens on Login:
1. User logs in successfully
2. `logDeviceLogin()` is called automatically
3. `checkMultipleAccountsOnDevice()` checks for conflicts
4. Response includes `"other_devices": true/false`

## Common Use Cases

### Use Case 1: Alert User of Concurrent Logins
```javascript
// Using fetch (frontend)
if (loginResponse.other_devices) {
    showWarning("Multiple accounts detected on this device!");
}
```

### Use Case 2: Force Logout Suspicious Devices (Admin)
```php
// Admin action
$suspicious_fingerprint = "3f8d9c2e1a5b7c4d9e2f1a3b5c7d9e2f";
$count = forceLogoutDevice($conn, $suspicious_fingerprint);
echo "Terminated $count session(s)";
```

### Use Case 3: Show User's Devices
```php
// In user account settings
$devices = getUserDevices($conn, $user_id);
foreach ($devices as $device) {
    echo "IP: {$device['ip_address']} - Last Active: {$device['last_activity']}";
}
```

### Use Case 4: Detect Suspicious Activity
```php
// Check if user logged in from multiple places in 15 minutes
$suspicious = checkSuspiciousActivity($conn, $user_id, 15);
if (!empty($suspicious)) {
    // Alert user about possible account compromise
}
```

### Use Case 5: Maintenance - Clean Old Sessions
```php
// Run daily via cron job
cleanupOldSessions($conn, 24);  // Remove sessions inactive > 24 hours
```

## API Endpoints Reference

| Endpoint | Method | Auth | Purpose |
|----------|--------|------|---------|
| `device_check_api.php?action=check_multiple_accounts` | GET | Optional | Check for multiple accounts on current device |
| `device_check_api.php?action=get_user_devices&user_id=X` | GET | Optional | List all devices for a user |
| `device_check_api.php?action=get_device_info` | GET | No | Get current device fingerprint and IP |
| `device_check_api.php?action=check_suspicious_activity&user_id=X` | GET | Optional | Check for suspicious login patterns |
| `device_check_api.php?action=get_session_summary` | GET | Admin Only | Get system-wide session stats |
| `device_check_api.php?action=force_logout_device` | POST | Admin Only | Force logout a device |
| `device_check_api.php?action=update_activity` | POST | Optional | Keep session alive |
| `device_check_api.php?action=cleanup_sessions` | POST | Admin Only | Remove old sessions |

## Function Overview Table

| Function | Returns | Purpose |
|----------|---------|---------|
| `getDeviceFingerprint()` | string | Get device hash |
| `getClientIp()` | string | Get client IP |
| `logDeviceLogin()` | bool | Log new login |
| `checkMultipleAccountsOnDevice()` | array | **Check for conflicts** |
| `getUserDevices()` | array | Get user's devices |
| `getAccountsOnDevice()` | array | Get accounts on device |
| `checkSuspiciousActivity()` | array | Detect suspicious patterns |
| `updateSessionActivity()` | bool | Keep session alive |
| `logDeviceLogout()` | bool | Log logout |
| `forceLogoutDevice()` | int | Force logout device |
| `cleanupOldSessions()` | int | Remove old sessions |
| `getDeviceSessionSummary()` | array | Get stats |

## Database Table

Automatically created: `device_sessions`

Fields:
- `id` - Primary key
- `user_id` - User identifier
- `user_type` - student/teacher/admin/seller
- `device_fingerprint` - SHA256 hash
- `ip_address` - Client IP
- `user_agent` - Browser info
- `session_id` - PHP session ID
- `login_time` - When user logged in
- `last_activity` - Last activity time

## Testing

### Test Multiple Account Detection
```bash
# Terminal 1 - Login as student STUDENT_ID
curl -X POST http://localhost/rfid_portal/login_api.php \
  -d "action=student_login&student_id=STUDENT_ID&password=[demo password omitted]"

# Terminal 2 (same IP) - Login as student STUDENT_ID
curl -X POST http://localhost/rfid_portal/login_api.php \
  -d "action=student_login&student_id=STUDENT_ID&password=[demo password omitted]"

# Check if conflicts detected
curl "http://localhost/rfid_portal/device_check_api.php?action=check_multiple_accounts"
```

### Test Device Info
```bash
curl "http://localhost/rfid_portal/device_check_api.php?action=get_device_info"
```

## Important Notes

⚠️ **Important Considerations:**

1. **IP-Based Detection**: System uses IP + User Agent. Users behind same proxy/firewall may be flagged as conflicts.

2. **Session Cleanup**: Run `cleanupOldSessions()` regularly to prevent database growth. Recommend daily via cron.

3. **Time Zones**: Ensure server time zone matches application time zone for accurate tracking.

4. **HTTPS Recommended**: Always use HTTPS for production to protect session data.

5. **VPN/Proxy Issues**: Users with VPN may have inconsistent IP detection.

## Troubleshooting

### Q: Database error about table not found
**A:** First API call automatically creates the table. Try again.

### Q: Same user showing as "different accounts"
**A:** Clean up old sessions: `cleanupOldSessions($conn, 24);`

### Q: False positives for multiple accounts
**A:** User might be behind proxy. Verify IP detection with `getClientIp()`.

### Q: Performance degradation
**A:** Run cleanup more often or archive old sessions to separate table.

## Files Modified/Created

✅ **New Files:**
- `device_security.php` - Core functions library
- `device_check_api.php` - REST API endpoints
- `DEVICE_SECURITY_GUIDE.md` - Full documentation
- `DEVICE_SECURITY_QUICK_REF.md` - This file

✅ **Modified Files:**
- `login_api.php` - Added device logging to all login types
- `seller_login_api.php` - Added device logging to seller login

## Next Steps

1. Test device security on development environment
2. Run `cleanupOldSessions()` daily via cron job
3. Monitor `device_sessions` table growth
4. Integrate multi-device warning UI in frontend
5. Consider adding admin dashboard widget for device monitoring

## Support

For full documentation, see: `DEVICE_SECURITY_GUIDE.md`

Questions? Check the function docstrings in `device_security.php`
