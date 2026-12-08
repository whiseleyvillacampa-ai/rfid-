# Teacher Admin Role - Quick Reference

## One-Time Setup

### Step 1: Add Database Column
Visit this URL: `add_teacher_admin_role.php`

Or run this SQL:
```sql
ALTER TABLE teachers ADD COLUMN is_admin INT DEFAULT 0 AFTER password;
```

### Step 2: Grant Admin Role to Teacher
```sql
UPDATE teachers SET is_admin = 1 WHERE teacher_id = 'TEACHER_ID';
```

## Management Commands

### Grant Admin Role
```sql
UPDATE teachers SET is_admin = 1 WHERE teacher_id = 'TEACHER_ID';
```

### Revoke Admin Role
```sql
UPDATE teachers SET is_admin = 0 WHERE teacher_id = 'TEACHER_ID';
```

### View All Teacher Admins
```sql
SELECT teacher_id, name, email FROM teachers WHERE is_admin = 1;
```

### Check Specific Teacher
```sql
SELECT teacher_id, name, is_admin FROM teachers WHERE teacher_id = 'TEACHER_ID';
```

## Troubleshooting

### Admin Button Not Appearing
- Verify the teacher's `is_admin` column is set to 1 in the database
- Clear browser cache and log out/log in again
- Check browser console for JavaScript errors

### Cannot Access Admin Panel
- Ensure the teacher logged in through the teacher login, not admin login
- Verify `is_admin = 1` for that teacher in the database
- Check session is still active (not expired)

### Column Doesn't Exist Error
- Run the migration script: `add_teacher_admin_role.php`
- Or manually run: `ALTER TABLE teachers ADD COLUMN is_admin INT DEFAULT 0 AFTER password;`

## Features

| Feature | Teacher | Teacher-Admin | Admin Account |
|---------|---------|---------------|---------------|
| Login via teacher page | ✅ | ✅ | ❌ |
| See admin button | ❌ | ✅ | N/A |
| Access admin panel | ❌ | ✅ | ✅ |
| Direct access | N/A | ✅ | ✅ |
| Re-auth needed | N/A | ❌ | N/A |

## SQL Examples

### Make TEACHER_ID an Admin
```sql
UPDATE teachers SET is_admin = 1 WHERE teacher_id = 'TEACHER_ID';
```

### Make Multiple Teachers Admins
```sql
UPDATE teachers SET is_admin = 1 
WHERE teacher_id IN ('TEACHER_ID', 'TEACHER_ID', 'TEACHER_ID');
```

### Remove Admin from All Teachers
```sql
UPDATE teachers SET is_admin = 0 WHERE is_admin = 1;
```

### Export Admin Teachers
```sql
SELECT teacher_id, name, email, is_admin, password 
FROM teachers 
WHERE is_admin = 1 
ORDER BY name;
```
