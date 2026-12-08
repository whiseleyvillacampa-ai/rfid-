# Grades System - Troubleshooting Guide

## Issue: "Error saving grade"

The "Error saving grade" message when trying to save grades has been fixed with improved error handling and diagnostics.

## What Was Fixed

1. **Automatic Table Creation**: The API now automatically creates the `grades_notes` table if it doesn't exist
2. **Better Error Messages**: More detailed error descriptions are now shown to users
3. **Logging System**: All attempts to save grades are now logged for debugging
4. **Validation Checks**: The API now reports exactly which fields are missing

## Quick Troubleshooting

### Step 1: Check Database Connection
Visit: `http://192.168.1.178/rfid_portal/test_grades_setup.php`

This will:
- ✓ Verify database connection
- ✓ Create the grades_notes table
- ✓ Test data insertion
- ✓ Report any errors

**Expected output:**
```
✓ Database connection successful
✓ Grades table created/verified successfully
✓ Table grades_notes is accessible
✓ Test insert successful
✓ Test data retrieved...
✓ Test data cleaned up
✅ All tests passed! System is ready to use.
```

### Step 2: Check Error Logs
Visit: `http://192.168.1.178/rfid_portal/debug_grades.html`

This shows:
- All attempts to save grades
- Any validation errors
- Any database errors
- Detailed timestamps

### Step 3: Test the API Directly
Visit: `http://192.168.1.178/rfid_portal/test_grades_api.html`

This allows you to:
- Test saving a grade via API
- Test retrieving grades via API
- See exact API responses

## Common Issues & Solutions

### Issue 1: "Invalid action"
**Cause**: The API didn't receive the action parameter
**Solution**: Make sure the form is posting correctly and the action is 'save_grade'

### Issue 2: "Missing required fields"
**Cause**: One or more required fields (teacher_id, student_id, subject) weren't provided
**Solution**: 
- Ensure you selected a student first
- Check browser console (F12) for any errors
- Check the debug page: `http://192.168.1.178/rfid_portal/debug_grades.html`

### Issue 3: "Database error: FOREIGN KEY constraint fails"
**Cause**: The teacher_id or student_id doesn't exist in the database
**Solution**: 
- Verify the teacher and student exist in the admin panel
- Use valid teacher/student IDs (e.g., TEACHER_ID, STUDENT_ID)

### Issue 4: Grade appears to save but then disappears
**Cause**: Session expired between saving and reloading
**Solution**: 
- The page will auto-reload if you stay on it
- Make sure you're logged in as a teacher
- Try selecting the student again after saving

## Debugging Steps

### Enable Browser Console (F12)
1. Press `F12` to open developer tools
2. Go to "Console" tab
3. Look for any JavaScript errors
4. Try saving a grade again and check the console output

### Check Error Log
1. Visit `http://192.168.1.178/rfid_portal/debug_grades.html`
2. Look for your action in the log
3. See if there's an error message
4. For example:
   ```
   [2026-03-05 10:30:45] Save grade request: teacher_id=TEACHER_ID, student_id=STUDENT_ID, subject=Mathematics, grade=87.5
   [2026-03-05 10:30:45] Inserting new grade record
   [2026-03-05 10:30:45] Grade saved successfully for teacher=TEACHER_ID, student=STUDENT_ID
   ```

### Clear the Log
If the log gets too large:
1. Visit `http://192.168.1.178/rfid_portal/debug_grades.html`
2. Click "Clear Log" button

## Technical Details

### Database Table Structure
```sql
CREATE TABLE grades_notes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    teacher_id VARCHAR(50) NOT NULL,
    student_id VARCHAR(50) NOT NULL,
    subject VARCHAR(100) NOT NULL,
    grade DECIMAL(5,2) DEFAULT NULL,   -- 0-100 scale
    notes TEXT,                         -- Private teacher notes
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(...),
    FOREIGN KEY (student_id) REFERENCES users(...),
    UNIQUE KEY unique_entry (teacher_id, student_id, subject)
);
```

### Error Logging Location
All errors are logged to: `/opt/lampp/htdocs/rfid_portal/grades_errors.log`

### Files Involved
- **API**: `grades_api.php` - Handles all grade save/retrieve operations
- **Teacher UI**: `teacher_grades.php` - Teacher interface for entering grades
- **Student UI**: `student_home.html` - Shows student their grades (read-only)
- **Initialization**: `init_grades_table.php` - One-time table creation

## Manual Database Testing

If you need to manually check the database:

```bash
# Connect to MySQL
mysql -u root school_portal

# Check if table exists
SELECT * FROM grades_notes;

# Check a specific student's grades
SELECT * FROM grades_notes WHERE student_id='STUDENT_ID';

# Check a teacher's entries
SELECT * FROM grades_notes WHERE teacher_id='TEACHER_ID';

# Manual insert (for testing)
INSERT INTO grades_notes (teacher_id, student_id, subject, grade, notes) 
VALUES ('TEACHER_ID', 'STUDENT_ID', 'Mathematics', 95.5, 'Excellent work');
```

## When All Else Fails

1. **Reinitialize the table**:
   - Visit `http://192.168.1.178/rfid_portal/init_grades_table.php`
   - This will create a fresh table if needed

2. **Check XAMPP is running**:
   ```bash
   sudo /opt/lampp/./xampp status
   ```

3. **Restart everything**:
   ```bash
   sudo /opt/lampp/./xampp stop
   sudo /opt/lampp/./xampp start
   ```

4. **Check file permissions**:
   ```bash
   ls -l /opt/lampp/htdocs/rfid_portal/grades*
   ```

5. **Contact Support**:
   - Include output from:
     - The test page: `test_grades_setup.php`
     - The debug page: `debug_grades.html`
     - The error log file contents

## Testing Workflow

### As a Teacher:
1. ✓ Log in to teacher home
2. ✓ Click "Grades & Notes" in navbar
3. ✓ Select a student from the list
4. ✓ Enter Grade: 87.5
5. ✓ Write Notes: "Great progress"
6. ✓ Click "Save Grade & Notes" button
7. ✓ Should see "Grade and notes saved successfully!" message
8. ✓ Select another student and back - grade should still be there

### As a Student:
1. ✓ Log in to student home
2. ✓ Look at "My Grades" card on dashboard
3. ✓ Should show grades from all teachers
4. ✓ Shows grade percentage and last updated date
5. ✗ Should NOT see teacher notes

## Expected Behavior

### Successful Save:
- Green success message appears
- Alert stays for 3 seconds then disappears
- Grade form clears
- Browser console shows no errors
- Debug log shows "Grade saved successfully..."

### Failed Save:
- Red error message with specific problem
- Alert stays visible until dismissed
- Browser console shows error details
- Debug log shows the error with timestamp

---

**Last Updated**: March 5, 2026
**System Version**: ProAttend v2.0 (with Grades)
