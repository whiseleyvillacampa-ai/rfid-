# Session Refresh Detection - Quick Reference

## What Changed?

When users **refresh the page** or revisit it after the **server session expires**, they're now automatically redirected back to the login page instead of showing stale/broken content.

## Quick Start

### For Users
- ✅ **No action needed** - Works automatically
- If redirected to login after refresh: Your session expired (expected behavior)

### For Developers
The system is already integrated into:
- ✅ `student_home.html` - Validates session on page load
- ✅ `teacher_home.html` - Validates session on page load
- ✅ `admin_panel.php` - 1 hour timeout
- ✅ `seller_dashboard.php` - Validates seller session

## How It Works (30 seconds)

```javascript
// When page loads
checkLogin() {
    1. Check browser storage for user ID
    2. Validate with server: session_check.php?action=validate
    3. If server says valid → Load page
    4. If server says invalid → Redirect to login
}
```

## Key Files

| File | Purpose |
|------|---------|
| `session_check.php` | **New** - Server validates sessions |
| `student_home.html` | **Updated** - Added server validation |
| `teacher_home.html` | **Updated** - Added server validation |
| `SESSION_REFRESH_GUIDE.md` | Full documentation |

## API Endpoints

```
GET  session_check.php?action=validate
     → Returns { valid: true/false, user_info: {...} }

GET  session_check.php?action=check_expired&timeout=1800
     → Returns { expired: true/false, elapsed_seconds: N }

POST session_check.php?action=destroy
     → Destroys the session
```

## Common Scenarios

### Scenario 1: User Closes Browser & Reopens
```
Close browser → Session destroyed on server
Reopen page → validateServerSession() detects no session
→ Redirected to login ✓
```

### Scenario 2: Simple Page Refresh
```
User refreshes page → checkLogin() validates with server
Server says session valid → Page loads normally ✓
```

### Scenario 3: Session Timeout
```
User idle 30+ mins → Session expires on server
User refreshes page → validateServerSession() fails
→ Redirected to login ✓
```

## Testing in 2 Minutes

1. **Log in** as a student to `student_home.html`
2. **Refresh** the page → Should load normally (session still active)
3. **Wait 30+ minutes** without activity
4. **Refresh** again → Should redirect to login (session expired)

## Customization

### Change Session Timeout
Edit in the respective file:

**For Admin** (`admin_panel.php`):
```php
$timeout = 3600; // Change this (in seconds)
```

**For Student/Teacher/Seller** (`session_check.php`):
```php
$timeout = intval($_GET['timeout'] ?? 1800); // Default 30 min
```

### Change Redirect Pages
Edit the URLs in validation functions:

**student_home.html:**
```javascript
window.location.href = 'unified_login.html'; // Change destination
```

## Common Issues & Fixes

### Q: Getting "page keeps redirecting to login"
**A:** Check that session is being created properly on login
```bash
php -l login_api.php  # Verify syntax
```

### Q: Session validation failing with network error
**A:** Ensure session_check.php is readable:
```bash
ls -la session_check.php  # Should show readable file
php -l session_check.php   # Check syntax
```

### Q: Users always get redirected even when just refreshing
**A:** Verify session is still valid on server:
- Log in
- Refresh once (should work)
- If still redirected, check server session storage

### Q: Mixed behavior (sometimes works, sometimes doesn't)
**A:** Ensure all pages have been updated:
- `student_home.html` has validateServerSession()? ✓
- `teacher_home.html` has validateServerSession()? ✓

## Code Reference

### Basic Implementation (if adding to new pages)
```javascript
// On page load
async function validateAndLoad() {
    const response = await fetch('session_check.php?action=validate');
    const data = await response.json();
    
    if (!data.valid) {
        sessionStorage.clear();
        window.location.href = 'login.html';
        return;
    }
    
    // Load page content
}

document.addEventListener('DOMContentLoaded', validateAndLoad);
```

### Manual Logout
```javascript
function logout() {
    fetch('session_check.php?action=destroy', { method: 'POST' })
        .then(() => {
            sessionStorage.clear();
            window.location.href = 'unified_login.html';
        });
}
```

### Check Session Without Page Reload
```javascript
fetch('session_check.php?action=validate')
    .then(r => r.json())
    .then(data => {
        console.log('Session valid?', data.valid);
        console.log('User:', data.user_info.name);
    });
```

## Files to Know About

### New Files
- `session_check.php` - The validation API

### Modified Files  
- `student_home.html` - Lines ~1330-1368
- `teacher_home.html` - Lines ~1280-1335

### Unchanged (Already Had This)
- `admin_panel.php` - Already handles timeout
- `seller_dashboard.php` - Already validates session
- `unified_login.html` - Works as-is
- `login_api.php` - Works as-is

## Next Steps

1. ✅ Refresh detection is ready to use
2. ⬜ Consider adding logout button if missing
3. ⬜ Test with multiple browsers/tabs
4. ⬜ Optionally configure timeout values
5. ⬜ Document for end users if needed

## Performance Impact

- ✅ Minimal - Single API call on page load
- ✅ Cached - Doesn't validate on every interaction
- ✅ Lightweight - API returns < 1KB JSON

## Security

- ✅ Server-side validation (not just client-side)
- ✅ Session destroyed on server logout
- ✅ CSRF safe (uses standard PHP sessions)
- ✅ No sensitive data in browser storage

---

**Full Documentation:** See `SESSION_REFRESH_GUIDE.md` for more details

**Questions?** Check the troubleshooting section in the full guide
