# Data & Reporting Features - Implementation Guide

## Overview
This guide documents the new data export, filtering, pagination, analytics, and audit logging features added to the RFID Portal.

---

## 1. CSV/Excel Export (`export_data.php`)

### Purpose
Export student records, attendance logs, grades, and teacher information in CSV format for analysis in Excel or other tools.

### Usage
**Student Export:**
```
GET /export_data.php?type=students&course=STUDENT&section=A
```

**Attendance Export:**
```
GET /export_data.php?type=attendance&date_range=this_month&course=STUDENT
GET /export_data.php?type=attendance&date_range=this_week
```

**Grades Export:**
```
GET /export_data.php?type=grades&course=STUDENT
```

**Teachers Export:**
```
GET /export_data.php?type=teachers
```

### Parameters
- `type` (required): `students`, `attendance`, `grades`, or `teachers`
- `course` (optional): Filter by course
- `section` (optional): Filter by section
- `date_range` (optional): `all`, `this_month`, `this_week`

### Features
✅ Automatic CSV formatting with proper escaping
✅ Timestamp formatting for readability
✅ Course and section filtering
✅ Date range filtering
✅ Automatic file download with timestamp

---

## 2. Advanced Search & Filter (`search_and_filter.php`)

### Purpose
Provide API for searching and filtering student, teacher, and attendance data with pagination support.

### Usage
**Search Students:**
```javascript
fetch('search_and_filter.php?type=students&search=John&course=STUDENT&page=1&per_page=20')
```

**Search Teachers:**
```javascript
fetch('search_and_filter.php?type=teachers&search=Math&page=1&per_page=20')
```

**Filter Attendance:**
```javascript
fetch('search_and_filter.php?type=attendance&search=STUDENT_ID&status=Present&date_from=2026-03-01&date_to=2026-03-06&page=1')
```

**Search Grades:**
```javascript
fetch('search_and_filter.php?type=grades&search=STUDENT_ID&course=STUDENT&page=1')
```

### Parameters
- `type` (required): `students`, `teachers`, `attendance`, or `grades`
- `search` (optional): Search by name, ID, or other fields
- `course` (optional): Filter by course
- `section` (optional): Filter by section
- `status` (optional): For attendance: `Present`, `Late`, `Absent`
- `date_from` (optional): Start date (YYYY-MM-DD)
- `date_to` (optional): End date (YYYY-MM-DD)
- `page` (optional): Page number (default: 1)
- `per_page` (optional): Items per page (default: 20)

### Response Format
```json
{
  "data": [
    {
      "student_id": "STUDENT_ID",
      "name": "Example User",
      "course": "STUDENT",
      "section": "A"
    }
  ],
  "pagination": {
    "page": 1,
    "per_page": 20,
    "total": 297,
    "pages": 15
  }
}
```

---

## 3. Pagination

### Features
✅ Automatic pagination in all search results
✅ Configurable items per page (default: 20)
✅ Total record count
✅ Page calculation (total pages)

### Example
```javascript
const response = await fetch('search_and_filter.php?type=students&page=2&per_page=50');
const data = await response.json();
console.log(`Showing page ${data.pagination.page} of ${data.pagination.pages}`);
console.log(`Total students: ${data.pagination.total}`);
```

---

## 4. Analytics Dashboard (`analytics_dashboard.html`)

### Purpose
Visual representation of school data including attendance trends, grade distribution, course enrollment, and key statistics.

### Access
Open `/analytics_dashboard.html` in your browser

### Charts Included
1. **Attendance Status Today** - Doughnut chart showing Present/Late/Absent counts
2. **Students by Course** - Bar chart showing enrollment per course
3. **Grade Distribution** - Bar chart showing grades in ranges (0-25, 26-50, etc.)
4. **Weekly Attendance Trend** - Line chart showing 7-day trend of attendance

### Statistics Displayed
- **Total Students** - Count of all registered students
- **Present Today** - Students marked present today
- **Late Today** - Students marked late today
- **Absent Today** - Students not marked present or late

### API Endpoints Used

**Get Basic Stats:**
```
GET /analytics_api.php?action=stats
```
Response:
```json
{
  "total_students": 297,
  "present_today": 4,
  "late_today": 0,
  "absent_today": 0
}
```

**Get Attendance Today:**
```
GET /analytics_api.php?action=attendance_today
```

**Get Course Distribution:**
```
GET /analytics_api.php?action=course_distribution
```

**Get Grade Distribution:**
```
GET /analytics_api.php?action=grade_distribution
```

**Get Attendance Trend (7 days):**
```
GET /analytics_api.php?action=attendance_trend
```

---

## 5. Audit Logs (`audit_logs.html` + `audit_log_api.php`)

### Purpose
Track all administrative actions including user logins, data modifications, and system changes for security and compliance.

### Access
Open `/audit_logs.html` in your browser

### Features
✅ Searchable activity log
✅ Filter by action type
✅ Filter by status (Success/Failed)
✅ Date range filtering
✅ 50 results per page with pagination
✅ Real-time log display

### Log Table Columns
- **Timestamp** - When the action occurred
- **Action** - Description of the action performed
- **Status** - SUCCESS or FAILED
- **Admin ID** - ID of the admin who performed the action
- **Details** - Additional context about the action

### API Endpoints

**Get Audit Logs:**
```
GET /audit_log_api.php?action=get_logs&page=1&per_page=50&filter_action=login&filter_status=SUCCESS&date_from=2026-03-01&date_to=2026-03-06
```

**Log an Activity:**
```javascript
fetch('audit_log_api.php', {
  method: 'POST',
  body: new URLSearchParams({
    action: 'log_activity',
    admin_id: '1',
    action: 'Added student',
    status: 'SUCCESS',
    details: 'Added student STUDENT_ID'
  })
})
```

### Database Table
```sql
CREATE TABLE admin_activity_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_id INT,
  action VARCHAR(255),
  status VARCHAR(50),
  details TEXT,
  timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX(admin_id, timestamp)
)
```

---

## Integration Examples

### Example 1: Export Attendance Report
```javascript
function exportAttendanceReport() {
  const dateFrom = document.getElementById('dateFrom').value;
  const dateTo = document.getElementById('dateTo').value;
  
  const url = new URL('export_data.php', window.location);
  url.searchParams.set('type', 'attendance');
  url.searchParams.set('date_from', dateFrom);
  url.searchParams.set('date_to', dateTo);
  
  window.location.href = url.toString();
}
```

### Example 2: Search and Display Students
```javascript
async function searchStudents(query) {
  const response = await fetch(
    `search_and_filter.php?type=students&search=${encodeURIComponent(query)}&page=1`
  );
  const data = await response.json();
  
  data.data.forEach(student => {
    console.log(`${student.name} (${student.student_id})`);
  });
  
  console.log(`Showing ${data.data.length} of ${data.pagination.total} results`);
}
```

### Example 3: Load Dashboard Data
```javascript
async function loadDashboard() {
  const stats = await fetch('analytics_api.php?action=stats').then(r => r.json());
  const attendance = await fetch('analytics_api.php?action=attendance_today').then(r => r.json());
  
  console.log(`Total Students: ${stats.total_students}`);
  console.log(`Present Today: ${attendance.present}`);
}
```

---

## Security Notes

✅ All export functions require admin authentication (session check)
✅ All search endpoints require admin authentication
✅ Audit logs track all administrative actions
✅ Sensitive data is properly escaped in exports
✅ Date validation prevents SQL injection

## Performance Notes

✅ Pagination limits queries to prevent server overload
✅ Database indexes on frequently searched columns recommended
✅ Charts use Chart.js for client-side rendering (lightweight)
✅ Attendance trend queries limited to 7-day window

## Future Enhancements

📋 JSON export format (in addition to CSV)
📋 Advanced filtering UI in admin panel
📋 Scheduled automated exports
📋 Email report delivery
📋 Real-time dashboard updates
📋 Custom date range analytics

