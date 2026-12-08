# Unified Login System - Implementation Guide

## Overview
The system has been redesigned to use a single unified login page instead of separate login options for students and teachers. Users now enter their User ID (Student ID, Teacher ID, or Admin account) and password, and the system automatically determines their role and logs them in accordingly.

## Changes Made

### 1. **New Unified Login Page** (`unified_login.html`)
- Single login form with User ID and Password fields
- Accepts Student IDs, Teacher IDs, or Admin account names
- Automatically detects user type after submission
- Clean, modern UI matching the existing design

### 2. **Updated Login API** (`login_api.php`)
**New action: `unified_login`**
- Accepts `user_id` and `password`
- Checks in this order:
  1. Students table (users table)
  2. Teachers table
  3. Admin account
- Returns appropriate response with `user_type` field
- Handles validation and error messages

### 3. **Admin Session Handler** (`admin_session.php`)
- Helper file to set PHP session for admin users
- Used after unified login redirects to admin panel

### 4. **Updated Entry Point** (`index.php`)
- Changed redirect from `login_choice.html` to `unified_login.html`

### 5. **Updated Logout Functions**
- **teacher_home.html**: Logout now redirects to `unified_login.html`
- **student_home.html**: Logout now redirects to `unified_login.html`
- **teacher_home.html**: Updated back links to point to `unified_login.html`
- **student_login.html**: Updated back links to point to `unified_login.html`

### 6. **Updated PHP Pages**
- **teacher_modules.php**: Updated logout link
- **student_modules.php**: Updated logout link
- **teacher_attendance.php**: Updated logout link
- **teacher_grades.php**: Updated logout function

## How It Works

### Login Flow

1. **User visits root URL** (`http://localhost/rfid_portal/` or `index.php`)
   - Redirects to `unified_login.html`

2. **User enters credentials**
   - User ID: Can be a Student ID, Teacher ID, or Admin account
   - Password: User's password

3. **Frontend submits to API**
   - Sends `action=unified_login`, `user_id`, and `password` to `login_api.php`

4. **Backend verification**
   - Checks students table first
   - Then checks teachers table
   - Then checks admin account
   - Returns user type and information

5. **Frontend handles response**
   - **Student login**: Stores data and redirects to `student_home.html`
   - **Teacher login**: Stores data (including admin role if applicable) and redirects to `teacher_home.html`
   - **Admin login**: Sets session via `admin_session.php` and redirects to `admin_panel.php`

## User Experience

### For Students
- Visit: `http://localhost/rfid_portal/`
- Enter Student ID and password
- Automatically logged into student dashboard

### For Teachers
- Visit: `http://localhost/rfid_portal/`
- Enter Teacher ID and password
- Automatically logged into teacher dashboard
- If teacher has admin role, sees "Admin Panel" button

### For Admin
- Visit: `http://localhost/rfid_portal/`
- Enter admin account name and password
- Automatically logged into admin panel

## Backward Compatibility

**Old login pages have been deprecated:**
- `teacher_login.html` - No longer available (use `unified_login.html`)
- `student_login.html` - Still works, but not linked from main flow
- `login_choice.html` - No longer the default entry point

## Database

No database schema changes were required. The system uses existing tables:
- `users` table for students
- `teachers` table for teachers
- Admin credentials stored in config (hardcoded in API for now)

## Files Modified

1. `/index.php` - Changed redirect to unified_login.html
2. `/login_api.php` - Added unified_login action
3. `/teacher_home.html` - Updated logout and login redirect functions
4. `/student_home.html` - Updated logout function
5. `/student_login.html` - Updated back link (legacy)
6. `/teacher_modules.php` - Updated login redirect
7. `/teacher_attendance.php` - Updated login redirect
8. `/teacher_grades.php` - Updated login redirect

## Files Created

1. `/unified_login.html` - New unified login page
2. `/admin_session.php` - Admin session helper

## Testing Checklist

- [ ] Can login with a valid student ID and password
- [ ] Can login with a valid teacher ID and password
- [ ] Can login with admin account credentials
- [ ] Invalid credentials show error message
- [ ] Student is redirected to student_home.html
- [ ] Teacher is redirected to teacher_home.html
- [ ] Admin is redirected to admin_panel.php
- [ ] Teacher with admin role sees admin button on dashboard
- [ ] Logout from student page redirects to unified_login.html
- [ ] Logout from teacher page redirects to unified_login.html
- [ ] Old login pages still work if accessed directly

## Security Notes

- Session management is maintained for both client (sessionStorage) and server ($_SESSION)
- Password validation handled server-side
- Admin session properly set before redirecting to admin panel
- Each user type checked individually to prevent role confusion
