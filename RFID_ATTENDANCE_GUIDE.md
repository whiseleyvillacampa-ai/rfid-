# RFID Attendance System - ProAttend

## Overview
The RFID Attendance System automatically records student check-ins using RFID card scanning. Students tap their RFID cards at a scanner, and the system automatically marks them as Present or Late based on the time.

## Key Features

### ✅ RFID Scanner Page
- Real-time RFID scan input
- Automatic attendance recording
- Visual feedback for each scan (success/error)
- Shows student name and check-in time
- Distinguishes between "Present" and "Late" based on 8:00 AM cutoff

### 👨‍🏫 Teacher Dashboard Features
1. **Teacher Attendance Page** (`teacher_attendance.php`)
   - View all students' attendance for today
   - Filter by status: Present, Late, Absent, Not Recorded
   - See check-in times for each student
   - Auto-refreshes every 30 seconds
   - Quick stats showing Present, Late, Absent, Not Recorded counts

2. **Navigation**
   - Dashboard → Link to main teacher home
   - Attendance → Link to attendance page
   - Modules → Link to course materials
   - Scanner → Link to RFID scanner
   - Check In → Quick access for students

### 👨‍🎓 Student Dashboard Features
1. **Student Home Page** (`student_home.html`)
   - Shows today's attendance status
   - Displays check-in time
   - Shows attendance statistics (Present/Late/Absent counts)
   - Today's schedule
   - Access to learning materials

2. **Check In Option**
   - Students can tap their RFID card to check in
   - See confirmation with their name and time
   - Mobile-friendly interface

## How to Use

### For Students
1. Go to Student Home or access Check In link
2. Click "Check In" or navigate to RFID Scanner
3. Tap your RFID card on the scanner
4. You'll see confirmation with your name and check-in time
5. Your attendance is automatically recorded as:
   - **Present** - If you check in before 8:00 AM
   - **Late** - If you check in after 8:00 AM

### For Teachers
1. Go to Teacher Dashboard
2. Click "Attendance" to view all students' check-ins for today
3. Use filter buttons to filter by status:
   - All Students
   - Present
   - Late
   - Absent
   - Not Recorded
4. Click "Open Scanner" to enable RFID scanning
5. Attendance updates automatically every 30 seconds

### For RFID Scanning
**URL:** `http://your-server/rfid_portal/scan_rfid_attendance.php`

The scanner page has:
- Live pulse animation indicating it's ready for scanning
- Input field that auto-focuses (no button needed)
- Automatic feedback for each scan
- Information about Present/Late cutoff times
- Auto-hides feedback messages after 5 seconds

## Database Changes

### New Column Added to `attendance` Table:
- `time_in` (time) - Stores the exact time student checked in

### Updated Attendance Statuses:
- `Present` - Student checked in before 8:00 AM
- `Late` - Student checked in at or after 8:00 AM
- `Absent` - Not recorded in attendance yet (waiting for manual entry)

## Files Created/Modified

### New Files:
1. `scan_rfid_attendance.php` - RFID scanner interface with JSON API
2. `teacher_attendance.php` - Teacher's comprehensive attendance dashboard
3. `get_teacher_attendance.php` - API for fetching teacher's attendance data

### Updated Files:
1. `teacher_home.html` - Added RFID Scanner link to navbar
2. `student_home.html` - Added Check In link to navbar
3. `student_modules.php` - Now filters to show only visible modules
4. `teacher_modules.php` - Added visibility control and file type distinction

## Testing the System

### Test Data:
- Teacher: TEACHER_ID (Password: [demo password omitted])
- Students: STUDENT_ID-STUDENT_ID (Password: [demo password omitted])
- Test RFID UIDs: TEST001, TEST002, TEST003

### Test Workflow:
1. Log in as Teacher TEACHER_ID
2. Navigate to Attendance page
3. Open RFID Scanner
4. Scan student cards (use TEST001, TEST002, etc.)
5. See real-time updates on attendance dashboard
6. Log in as student STUDENT_ID
7. Check your attendance on Student Home
8. Verify your check-in time and status

## API Endpoints

### Record Attendance
**POST** `/rfid_portal/scan_rfid_attendance.php`
```
Parameters:
- rfid (string) - RFID UID of student

Response:
{
  "status": "success|already_scanned|error",
  "name": "Student Name",
  "student_id": "STUDENT_ID",
  "attendance_status": "Present|Late",
  "time": "HH:MM:SS",
  "message": "Description"
}
```

### Get Teacher Attendance Data
**GET** `/rfid_portal/get_teacher_attendance.php?action=attendance&teacher_id=TEACHER_ID`

Response includes:
- List of all students with today's attendance
- Attendance statistics
- Date of attendance

## Cutoff Times
- **Present**: Before 8:00 AM
- **Late**: At or after 8:00 AM

To change cutoff time, edit the hour in `scan_rfid_attendance.php`:
```php
$cutoff_hour = 8; // Change this value (0-23)
$cutoff_minute = 0; // Change this value (0-59)
```

## Troubleshooting

### RFID scanner not recognizing card:
- Ensure RFID UID in database is correct
- Try scanning again or using a different card
- Check if student is enrolled in the system

### Attendance not showing up:
- Refresh the attendance page (or wait for auto-refresh)
- Check that student exists in users table
- Verify RFID UID format matches exactly

### Already scanned today message:
- This is normal - teacher can rescans to update the time
- Shows that attendance is already recorded

## Security Notes
- RFID UIDs should be stored securely
- Consider encrypting RFID UID data
- Attendance records are tied to student_id for verification
- Session management prevents unauthorized access

## Future Enhancements
- Add manual attendance entry for missing students
- Export attendance reports as CSV/PDF
- Email notifications for late students
- Mobile app for RFID scanning
- Attendance trends and analytics
- Integration with student information system
