# Grades & Notes System Documentation

## Overview
This system allows teachers to add grades and private notes for each student per subject. Students can view their grades but cannot see the private notes that teachers write about them.

## Features

### Teacher Side
- **Add/Edit Grades**: Add numerical grades (0-100) for each student in their subject
- **Private Notes**: Write detailed observations and comments about student performance
- **Notes are Private**: Students cannot see teacher notes, only their grades
- **Subject-Based**: Grades are organized by the subject the teacher teaches

### Student Side
- **View Grades**: See their grades on the dashboard in a dedicated "My Grades" card
- **Grade Display**: Shows grade percentage, teacher name, and subject
- **Last Updated**: See when the grade was last updated by the teacher

## Quick Start

### Step 1: Initialize the Grades Table

1. Start XAMPP:
   ```bash
   sudo /opt/lampp/./xampp start
   ```

2. Go to the initialization URL:
   ```
   http://192.168.1.178/rfid_portal/init_grades_table.php
   ```

3. You should see a success message confirming the table was created

### Step 2: Teacher Usage

1. **Log in as a teacher** at `http://192.168.1.178/rfid_portal/login_choice.html`
   - Click "Teacher Login"
   - Use credentials like TEACHER_ID / [demo password omitted]

2. **Go to Grades & Notes Page**
   - Click "Grades & Notes" in the navbar
   - Or direct URL: `http://192.168.1.178/rfid_portal/teacher_grades.php?teacher_id=TEACHER_ID`

3. **Select a Student**
   - Choose a student from the left panel
   - The student's name and ID appear on the right

4. **Enter Grade and Notes**
   - **Grade Field**: Enter a number 0-100 (e.g., 85.5)
   - **Private Notes Field**: Write comments about the student (not visible to students)
   - Click "Save Grade & Notes" button

5. **View and Edit**
   - Selecting the student again loads their existing grade and notes
   - Edit and save again to update

### Step 3: Student Usage

1. **Log in as a student** at `http://192.168.1.178/rfid_portal/login_choice.html`
   - Click "Student Login"
   - Use credentials like STUDENT_ID / [demo password omitted]

2. **View Grades on Dashboard**
   - The student dashboard now has a "My Grades" card
   - Shows all grades from all teachers
   - Displays teacher name, subject, and grade %
   - Shows when the grade was last updated

3. **What Students CANNOT See**
   - Teacher's private notes
   - Why they got a certain grade (from notes)
   - Other students' grades

## Files Created/Modified

### New Files
1. **`teacher_grades.php`** - Teacher interface for adding/editing grades and notes
2. **`grades_api.php`** - Backend API for saving and retrieving grades
3. **`init_grades_table.php`** - Database initialization script

### Modified Files
1. **`student_home.html`** - Added "My Grades" card on student dashboard
2. **`teacher_home.html`** - Added "Grades & Notes" link to navbar

## Database Schema

```sql
CREATE TABLE grades_notes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    teacher_id VARCHAR(50) NOT NULL,
    student_id VARCHAR(50) NOT NULL,
    subject VARCHAR(100) NOT NULL,
    grade DECIMAL(5,2) DEFAULT NULL,          -- Grade 0-100
    notes TEXT,                                -- Private teacher notes
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(teacher_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(student_id) ON DELETE CASCADE,
    UNIQUE KEY unique_entry (teacher_id, student_id, subject)
);
```

## API Endpoints

### Save/Update Grade
**Endpoint**: `POST grades_api.php`
```
Parameter: action=save_grade
POST Data:
- teacher_id: Teacher ID (e.g., TEACHER_ID)
- student_id: Student ID (e.g., STUDENT_ID)
- subject: Subject name (e.g., Mathematics)
- grade: Grade 0-100 (optional)
- notes: Private notes (optional)
```

### Get Student's Grades (For Teachers)
**Endpoint**: `GET grades_api.php?action=get_student_grades`
```
Parameters:
- teacher_id: Teacher ID
- student_id: Student ID
```

### Get Student's Grades (For Students - No Notes)
**Endpoint**: `GET grades_api.php?action=get_my_grades`
```
Parameters:
- student_id: Student ID
```

### Delete Grade
**Endpoint**: `POST grades_api.php`
```
Parameter: action=delete_grade
POST Data:
- teacher_id: Teacher ID
- student_id: Student ID
- subject: Subject name
```

## Example Workflow

### Teacher TEACHER_ID (Mathematics) adds grade for student STUDENT_ID (Example User):

1. Open teacher_grades.php?teacher_id=TEACHER_ID
2. Select "Example User" from the students list
3. Enter Grade: 87.5
4. Enter Notes: "Excellent progress in algebra, needs to work on word problems"
5. Click "Save Grade & Notes"

### Student STUDENT_ID logs in:

1. Opens student home page
2. Sees "My Grades" card showing:
   - **Mathematics**
   - **Teacher**: Dr. Example User
   - **Grade**: 87.5%
   - **Updated**: Mar 05

Example User does NOT see the note about word problems - that's private to the teacher.

## Security & Privacy

✅ **Student Privacy**: Notes are only retrieved via `get_student_grades` or `get_my_grades` endpoints
✅ **No Notes in Student View**: The `get_my_grades` endpoint filters out the notes field
✅ **Teacher Verification**: Grades can only be saved by the logged-in teacher for their subject
✅ **Data Validation**: Prepared statements prevent SQL injection

## Troubleshooting

### Grades not showing on student dashboard
- Check database initialization: Visit `http://192.168.1.178/rfid_portal/init_grades_table.php`
- Verify teacher has added grades for the student
- Check browser console (F12) for JavaScript errors

### Can't access teacher grades page
- Make sure you're logged in as a teacher (check navbar for teacher name)
- Use correct URL: `http://192.168.1.178/rfid_portal/teacher_grades.php`

### Grades saved but not showing for student
- Wait 5 seconds (auto-refresh interval) or refresh the page
- Check that the correct teacher_id is being used in the save request

## Future Enhancements

Potential additions:
- Grade statistics (average, min, max) for the class
- Grade history and trends
- Bulk grade imports from CSV
- Grade submission deadlines
- Parent notifications of grades
- GPA calculation
- Export grades report
