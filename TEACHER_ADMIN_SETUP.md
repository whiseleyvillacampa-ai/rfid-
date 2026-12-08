# Teacher Admin Role Setup Guide

## Overview
This feature allows you to assign admin privileges to specific teachers. When a teacher with admin role logs in through the teacher login page, they will see an "Admin Panel" button on their dashboard that grants them access to the admin panel.

## Setup Steps

### 1. Add the Database Column
First, ensure the `is_admin` column exists in the `teachers` table. You can do this in two ways:

**Option A: Run the migration script (Recommended)**
Navigate to: `http://your-domain/rfid_portal/add_teacher_admin_role.php`

This will:
- Create the `is_admin` column if it doesn't exist
- Display all teachers with admin role
- Show instructions for granting admin access

**Option B: Manual SQL (Alternative)**
Execute this SQL query in your database:
```sql
ALTER TABLE teachers ADD COLUMN is_admin INT DEFAULT 0 AFTER password;
```

### 2. Grant Admin Role to a Teacher
Execute the following SQL query in your database, replacing `TEACHER_ID` with the actual teacher ID:

```sql
UPDATE teachers SET is_admin = 1 WHERE teacher_id = 'TEACHER_ID';
```

You can also use phpMyAdmin or any database management tool to set the `is_admin` column to `1` for the desired teacher.

### 3. Test the Implementation

1. **Teacher Login:**
   - Go to the Teacher login page
   - Enter the teacher ID and password of the teacher you marked as admin
   - Click "Login as Teacher"

2. **Verify Admin Button:**
   - On the teacher's dashboard, you should see an "Admin Panel" button in the navbar
   - This button only appears if the teacher has `is_admin = 1`

3. **Access Admin Panel:**
   - Click the "Admin Panel" button
   - You should be granted access to the admin panel without requiring additional authentication

## How It Works

### On Teacher Login:
1. User enters their teacher ID and password
2. The system checks the teachers table and retrieves the `is_admin` value
3. The `is_admin` status is returned in the login response
4. The status is stored in both:
   - `sessionStorage` (client-side for UI display)
   - `$_SESSION` (server-side for admin panel access)

### On Dashboard:
1. The teacher dashboard checks the `teacher_is_admin` value from sessionStorage
2. If `teacher_is_admin = 1`, the "Admin Panel" button is displayed in the navigation bar
3. If `teacher_is_admin = 0`, the button remains hidden

### On Admin Panel Access:
1. When a teacher-admin clicks the "Admin Panel" button, they're redirected to `admin_panel.php`
2. The admin panel checks for either:
   - Standard admin session (`$_SESSION['admin_id']`), OR
   - Teacher with admin role (`$_SESSION['teacher_is_admin'] = 1`)
3. If either condition is true, access is granted
4. If neither condition is met, the admin login form is displayed

## Revoking Admin Access

To remove admin privileges from a teacher:

```sql
UPDATE teachers SET is_admin = 0 WHERE teacher_id = 'TEACHER_ID';
```

## Database Schema

The `is_admin` column has the following properties:
- **Column Name:** `is_admin`
- **Data Type:** INT
- **Default Value:** 0 (not an admin)
- **Allowed Values:** 0 (false) or 1 (true)

## Notes

- Multiple teachers can be assigned admin role
- A teacher with admin role still needs to log in with their own credentials
- The admin role is separate from the standard admin account login
- Teacher-admins have the same access and capabilities as the main admin account while using the admin panel
