# Session Refresh Detection & Automatic Redirect

## Overview

The session refresh detection system ensures that users are automatically redirected to the login page when:
- Their server-side session has expired
- They refresh the page after the server session has ended
- Their browser was closed and reopened (PHP session expired)
- They try to access a page after session timeout

## How It Works

### Server-Sde Session Check
1. When a user logs in, a server-side PHP session is created
2. When they refresh a page or revisit it, the system validates the session with the server
3. If the session is invalid/expired on the server, they're redirected to login
4. Local browser storage (`sessionStorage`) is cleared to prevent stale data

### Client-Side Validation
The updated `checkLogin()` function now:
1. Checks for user ID in browser's `sessionStorage`
2. **Validates with the server** via `session_check.php?action=validate`
3. Only loads the page if BOTH client and server sessions are valid
4. Redirects to login if either validation fails

## Files Modified/Created

### New Files:
- **`session_check.php`** - REST API for session validation
  - `?action=validate` - Check if session is still valid
  - `?action=check_expired` - Check if session exceeded timeout threshold
  - `?action=destroy` - Destroy the session

### Modified Files:
- **`student_home.html`** - Updated `checkLogin()` to validate server session
- **`teacher_home.html`** - Updated `checkLogin()` to validate server session

### Existing Server-Side Checks:
- **`admin_panel.php`** - Already has session timeout (1 hour)
- **`seller_dashboard.php`** - Already validates seller session

## API Endpoints

### Validate Session
**URL:** `session_check.php?action=validate`

**Method:** GET

**Response (Valid Session):**
```json
{
  "valid": true,
  "session_exists": true,
  "user_info": {
    "user_id": "STUDENT_ID",
    "user_type": "student",
    "name": "Example User"
  },
  "session_id": "abc123...",
  "timestamp": "2024-01-15 11:45:00"
}
```

**Response (Invalid Session):**
```json
{
  "valid": false,
  "session_exists": false,
  "user_info": [],
  "session_id": "abc123...",
  "timestamp": "2024-01-15 11:45:00"
}
```

### Check Session Expiration
**URL:** `session_check.php?action=check_expired&timeout=1800`

**Method:** GET

**Parameters:**
- `timeout` - Timeout in seconds (default: 1800 = 30 minutes)

**Response:**
```json
{
  "expired": false,
  "elapsed_seconds": 600,
  "timeout_seconds": 1800,
  "user_type": "student",
  "session_exists": true
}
```

### Destroy Session
**URL:** `session_check.php?action=destroy`

**Method:** POST

**Response:**
```json
{
  "success": true,
  "message": "Session destroyed"
}
```

## Usage Examples

### For Student/Teacher Home Pages
The system automatically works when the page loads:

```javascript
// Called on DOMContentLoaded
async function checkLogin() {
    const studentId = sessionStorage.getItem('student_id');
    
    if (!studentId) {
        window.location.href = 'unified_login.html';
        return;
    }
    
    // Validate with server
    const isValidOnServer = await validateServerSession();
    if (!isValidOnServer) {
        return; // Already redirected in validateServerSession()
    }
    
    loadStudentData();
}

// Server validation helper
async function validateServerSession() {
    try {
        const response = await fetch('session_check.php?action=validate');
        const data = await response.json();
        
        if (!data.valid) {
            sessionStorage.clear();
            window.location.href = 'unified_login.html';
            return false;
        }
        return true;
    } catch (error) {
        console.error('Error validating server session:', error);
        return true; // Allow on network error
    }
}
```

### For Custom Pages
Add this validation to any protected page:

```html
<script>
    async function validateAndLoad() {
        // Check local storage
        const userId = sessionStorage.getItem('student_id');
        
        if (!userId) {
            window.location.href = 'unified_login.html';
            return;
        }
        
        // Validate with server
        try {
            const response = await fetch('session_check.php?action=validate');
            const data = await response.json();
            
            if (!data.valid) {
                sessionStorage.clear();
                window.location.href = 'unified_login.html';
                return;
            }
            
            // Session valid, load content
            loadPageContent();
        } catch (error) {
            console.error('Session validation error:', error);
            loadPageContent(); // Fall back to loading
        }
    }
    
    // Call on page load
    document.addEventListener('DOMContentLoaded', validateAndLoad);
</script>
```

### Manual Session Validation
You can manually validate the session from anywhere:

```javascript
// Check if current session is valid
fetch('session_check.php?action=validate')
    .then(r => r.json())
    .then(data => {
        if (data.valid) {
            console.log('User is:', data.user_info.name);
        } else {
            console.log('Session expired');
        }
    });
```

## Scenarios Handled

### Scenario 1: User Closes Browser
1. User closes browser completely
2. PHP session is destroyed on server
3. User opens browser and revisits the page
4. Page calls `validateServerSession()`
5. Server returns `valid: false`
6. User is redirected to login ✓

### Scenario 2: Server Session Timeout
1. User idle for more than timeout period
2. PHP garbage collector clears the session
3. User interacts with page or refreshes
4. `validateServerSession()` detects expired session
5. User redirected to login ✓

### Scenario 3: Quick Page Refresh
1. User refreshes while still logged in
2. `checkLogin()` runs on page load
3. `validateServerSession()` confirms server session still valid
4. Page loads normally ✓

### Scenario 4: Session Expires During Activity
1. User is on page after session expires
2. User clicks button/makes request
3. API returns 401 Unauthorized (on server-side checks)
4. Recommend: Add retry with session validation ✓

### Scenario 5: Multiple Tabs/Windows
1. User has 2 browser tabs open
2. One tab logs out (destroys session)
3. Other tab gets stale session on next refresh
4. `validateServerSession()` detects invalid session
5. Redirected to login ✓

## Integration Checklist

- ✅ `session_check.php` endpoint created
- ✅ `student_home.html` updated with server validation
- ✅ `teacher_home.html` updated with server validation
- ✅ `admin_panel.php` already has timeout
- ✅ `seller_dashboard.php` already validates session
- ⬜ Optional: Add validation to other protected pages
- ⬜ Optional: Add session timeout configuration

## Configuration

### Session Timeout (Server-Side)
Edit the timeout in specific PHP files:

**admin_panel.php:**
```php
$timeout = 3600; // 1 hour in seconds
```

**session_check.php (for API):**
Use the `timeout` parameter:
```php
$timeout = intval($_GET['timeout'] ?? 1800); // 30 minutes default
```

### Redirect Pages
Change where users are redirected on logout:

**student_home.html:**
```javascript
window.location.href = 'unified_login.html';
```

**teacher_home.html:**
```javascript
window.location.href = 'unified_login.html';
```

## Troubleshooting

### Q: Users getting redirected on every page refresh
**A:** Check if PHP session is being destroyed. Verify:
- Session cookie settings are correct
- Server session storage has enough space
- No code is calling `session_destroy()`

### Q: Session validation showing "always valid" even after logout
**A:** Check if logout is properly destroying the session:
```php
// Verify logout properly destroys session
session_destroy();
```

### Q: Getting "Network error" messages
**A:** This means `session_check.php` is not accessible. Check:
- File exists at correct path
- PHP syntax is correct (`php -l session_check.php`)
- No permission issues

### Q: Mix of old and new behavior
**A:** Ensure all home page files have been updated:
- `student_home.html` - ✅ Updated
- `teacher_home.html` - ✅ Updated
- Other pages - May need updating

## Best Practices

1. **Always Validate on Protected Pages**: Never assume a session is valid just because it's in `sessionStorage`

2. **Clear Storage on Redirect**: Always clear `sessionStorage` when redirecting to login:
   ```javascript
   sessionStorage.clear();
   window.location.href = 'login.html';
   ```

3. **Add Logout Feature**: Provide explicit logout button:
   ```javascript
   function logout() {
       fetch('session_check.php?action=destroy', { method: 'POST' })
           .then(() => {
               sessionStorage.clear();
               window.location.href = 'unified_login.html';
           });
   }
   ```

4. **Monitor Failed Validations**: Consider logging unauthorized access attempts

5. **Use HTTPS**: Always use HTTPS for sensitive pages to protect session cookies

## Testing

### Test Old Session Detection
1. Log in as a student
2. Stop the Apache server: `sudo systemctl stop apache2`
3. Wait 60 seconds
4. Start Apache: `sudo systemctl start apache2`
5. Refresh the page
6. Should be redirected to login ✓

### Test Quick Refresh
1. Log in as a student
2. Page loads normally
3. Refresh the page
4. Should stay logged in and load normally ✓

### Test Multiple Tabs
1. Log in to student_home.html in Tab 1
2. Open student_home.html in Tab 2
3. Log out in Tab 1
4. Refresh Tab 2
5. Tab 2 should redirect to login ✓

## Security Notes

- Session data is stored on server, not client
- `sessionStorage` is only for convenience (UI state)
- Always validate critical operations on server
- Consider adding rate limiting to prevent brute force
- Log authentication failures for security monitoring

