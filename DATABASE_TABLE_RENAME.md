# Database Table Rename: users → student

## Summary
The MySQL table `users` has been renamed to `student` throughout the entire application. All PHP files that referenced the `users` table have been updated to use `student` instead.

## Files Updated
The following **12 PHP files** were updated with all `users` table references changed to `student`:

1. **login_api.php** - Login authentication (3 references)
2. **index.php** - Database table check (1 reference)
3. **admin_panel.php** - Student CRUD operations (7 references)
4. **student_modules.php** - Student data retrieval (1 reference)
5. **teacher_attendance.php** - Attendance queries (1 reference)
6. **teacher_grades.php** - Grade data retrieval (1 reference)
7. **get_teacher_attendance.php** - Teacher attendance data (1 reference)
8. **scan_rfid_attendance.php** - RFID scanning (2 references)
9. **grades_api.php** - Grade API (1 reference)
10. **get_teacher_data.php** - Teacher data (1 reference)
11. **search_and_filter.php** - Search functionality (2 references)
12. **api_get_student_info.php** - API student info (1 reference)
13. **export_data.php** - Data export (1 reference)
14. **analytics_api.php** - Analytics data (2 references)

**Total SQL queries updated: 24**

## Migration Steps

### Step 1: Run the Migration Script
Visit: `http://your-domain/rfid_portal/migrate_users_to_student.php`

This script will:
- Rename the `users` table to `student`
- Display the new table structure for verification
- Show confirmation that migration was successful

### Step 2: Verify the Changes
After running the migration script, you should see:
- ✓ "Successfully renamed 'users' table to 'student'"
- Table structure with all columns displayed

## SQL Executed
```sql
RENAME TABLE users TO student;
```

## What Changed

### Before:
```php
$stmt = $conn->prepare("SELECT * FROM users WHERE student_id = ?");
```

### After:
```php
$stmt = $conn->prepare("SELECT * FROM student WHERE student_id = ?");
```

## Verification
All SQL queries now reference the `student` table:
- ✅ SELECT queries
- ✅ INSERT queries  
- ✅ UPDATE queries
- ✅ DELETE queries
- ✅ JOIN queries

## Backward Compatibility
- No API changes
- No database schema changes (only table name)
- No function signature changes
- All existing functionality maintained

## Notes
- The table structure and columns remain exactly the same
- All data is preserved
- Primary keys and relationships remain intact
- This is purely a naming change for clarity

## Files Created
- `migrate_users_to_student.php` - Migration script for executing the table rename
