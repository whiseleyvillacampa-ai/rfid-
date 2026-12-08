# Admin Panel Documentation

## Overview
The Admin Panel is a comprehensive management interface for controlling all aspects of the RFID attendance system.

## Access

**URL:** `http://192.168.1.178/rfid_portal/admin.php`

**Default Login Credentials:**
- Password: `admin123`

## Features

### 1. Dashboard
- **System Overview**: Display key statistics at a glance
  - Total Teachers
  - Total Students
  - Total Attendance Records
  - Total Modules/Files Uploaded
- **System Information**: PHP version, Database type, Server status

### 2. Teachers Management
- **Add New Teacher**: Form to create new teacher accounts
  - Teacher ID (e.g., TEACHER_ID)
  - Full Name
  - Email Address
  - Subject
  - Password (default: [demo password omitted])
- **Teachers List**: View all teachers with options to delete

### 3. Students Management
- **Add New Student**: Form to create new student accounts
  - Student ID (e.g., STUDENT_ID)
  - Full Name
  - RFID UID (the unique identifier from RFID scanner)
  - Password (default: [demo password omitted])
- **Students List**: View all students with RFID UIDs

### 4. Attendance Management
- **View Records**: Last 100 attendance records with filtering by:
  - Student Name/ID
  - Date
  - Time
  - Status (Present, Late, Absent)
- **Clear All Records**: Dangerous operation to reset all attendance data (requires confirmation)

### 5. Modules & Files Management
- **View Uploads**: List all modules and files uploaded by teachers
- **Information displayed:**
  - Module/File Name
  - Uploading Teacher
  - Type (Module vs File)
  - Category
  - Visibility Status (Public/Hidden)
  - Upload Date

### 6. Settings
- Current system configuration
- Attendance cutoff time rules
- File upload limits
- Password management

## Quick Tasks

### Add a New Teacher
1. Go to "Teachers" tab
2. Fill in the form with:
   - ID: TEACHER_ID
   - Name: Example User
   - Email: user@example.invalid
   - Subject: Mathematics
   - Password: (defaults to [demo password omitted], can be changed)
3. Click the **+** button
4. Teacher will appear in the Teachers List below

### Add a New Student
1. Go to "Students" tab
2. Fill in the form with:
   - ID: STUDENT_ID
   - Name: Example User
   - RFID UID: (scan the RFID card or enter the UID manually)
   - Password: (defaults to [demo password omitted])
3. Click the **+** button
4. Student will appear in the Students List below and can now scan in

### View Today's Attendance
1. Go to "Attendance" tab
2. View the last 100 attendance records
3. Filter by status using the table columns
4. Students marked "Present" checked in before 8:00 AM
5. Students marked "Late" checked in after 8:00 AM

### Check If a Module Is Visible to Students
1. Go to "Modules" tab
2. Look for the "Visible" column
3. "Yes" = visible in student dashboard
4. "No" = hidden from students

## Backend Operations

### Database Tables Managed

**teachers**
- teacher_id (Primary Key)
- name
- email
- phone
- subject
- password
- role
- created_at

**users** (Students)
- student_id (Primary Key)
- name
- rfid_uid
- course
- password
- created_at

**attendance**
- id (Primary Key)
- student_id (Foreign Key)
- date
- time_in
- status (Present/Late/Absent)

**teacher_modules**
- id (Primary Key)
- teacher_id (Foreign Key)
- module_type
- module_name
- subject
- description
- file_path
- file_size
- is_visible (Boolean)
- item_type (module/file)
- upload_date

## Important Notes

⚠️ **Security**: The admin panel is accessible from the main navbar. In a production environment, you should:
- Change the default password from "admin123"
- Implement proper authentication (database user table for admins)
- Add role-based access control
- Restrict access to admin panel by IP address or VPN

⚠️ **Data Backup**: Before clearing attendance or deleting records, consider:
- Exporting data to CSV first
- Taking database backups
- Archiving old attendance records

⚠️ **RFID UID Format**: Ensure RFID UIDs are correctly entered in the Students tab:
- Must be unique per student
- Cannot be changed without deleting and re-adding the student
- Example: `0759935716`

## Maintenance Tasks

### Daily
- Monitor attendance via "Attendance" tab
- Check for any late arrivals

### Weekly
- Review new uploads in "Modules" tab
- Verify student visibility settings

### Monthly
- Archive old attendance records
- Review system performance statistics
- Update teacher/student directories as needed

## Troubleshooting

**Q: Admin password not working**
A: Password is case-sensitive. Default is: `admin123`

**Q: Can't add a student with that RFID UID**
A: The RFID UID already exists for another student. Each UID must be unique.

**Q: Attendance not showing in admin panel**
A: Make sure the RFID scanner has been used (scan_rfid_attendance.php). Admin panel shows last 100 records ordered by date.

**Q: How to make a module invisible to students?**
A: Go to Modules tab - look at the "Visible" column. Hidden = "No". Teachers can set this in their teacher_modules.php page.
