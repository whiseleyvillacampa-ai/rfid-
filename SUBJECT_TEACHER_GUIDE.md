# Subject Teacher Management for Advisors

## Overview
When a teacher is assigned as an **advisor** for a section, they gain access to the **Section Management** feature. This allows advisors to assign and manage subject teachers for their section.

## Prerequisites
1. Teacher must have an **advisor_section** assigned via Admin Panel
2. Database table `section_subject_teachers` must be created
3. Other teachers must exist in the system to assign as subject teachers

## Setup Steps

### Step 1: Run Migration Script
Navigate to: `http://your-domain/rfid_portal/init_advisor_subjects.php`

This will:
- Create the `section_subject_teachers` table if it doesn't exist
- Display confirmation of successful setup

### Step 2: Assign Advisor Roles
1. Go to Admin Panel → Teachers
2. Click "Edit" on a teacher
3. Select an **Advisor Section** (e.g., Serenity, Sagacity, etc.)
4. Click "Save Changes"

## How Advisors Use the Feature

### Accessing Section Management
1. Log in as a teacher with an advisor role
2. On the dashboard, a new **"Section Management"** option appears in the navigation
3. Click **"Section Management"** to open the modal

### Managing Subject Teachers

#### View Current Assignments
- The left side shows all currently assigned subject teachers
- Displays: Subject Name, Teacher Name, Action button
- Click the trash icon to remove a subject teacher

#### Assign a New Subject Teacher
1. **Enter Subject Name**
   - Type the subject name (e.g., "Mathematics", "English", "Science")
   
2. **Select Teacher**
   - Choose from the dropdown of available teachers
   - Shows teacher name and their primary subject

3. **Click "Assign Teacher"**
   - The subject teacher is assigned to the section
   - The list updates immediately

## Database Schema

### section_subject_teachers Table
```
- id (INT, Primary Key, Auto Increment)
- section (VARCHAR 50) - The section name
- subject (VARCHAR 100) - The subject name
- teacher_id (VARCHAR 20) - The teacher ID assigned to teach this subject
- assigned_by (VARCHAR 20) - The advisor who made the assignment
- created_at (TIMESTAMP) - Assignment creation time
- updated_at (TIMESTAMP) - Last update time

Unique Constraint: One teacher per subject per section
Indexes: section, subject, teacher_id
```

## API Endpoints

### Get Section Subjects
**POST** `subject_teacher_api.php`
- **Parameters**: `action=get_section_subjects`
- **Response**: List of all subject teachers for advisor's section

### Get Available Teachers
**POST** `subject_teacher_api.php`
- **Parameters**: `action=get_available_teachers`
- **Response**: List of all available teachers (except current advisor)

### Assign Subject Teacher
**POST** `subject_teacher_api.php`
- **Parameters**: 
  - `action=assign_subject_teacher`
  - `subject=Subject Name`
  - `teacher_id=TEACHER_ID`
- **Response**: Success/Failure message

### Remove Subject Teacher
**POST** `subject_teacher_api.php`
- **Parameters**: 
  - `action=remove_subject_teacher`
  - `subject=Subject Name`
- **Response**: Success/Failure message

### Get Section Subjects (Admin)
**GET** `subject_teacher_api.php`
- **Parameters**: 
  - `action=get_section_subject_teachers`
  - `section=section_name`
- **Response**: List of subject teachers for specified section

## Features

✅ **Easy Assignment** - Simple dropdown-based teacher selection  
✅ **Real-time Updates** - Changes appear immediately  
✅ **Unique Subjects** - Only one teacher per subject per section  
✅ **Activity Logging** - All assignments are logged (if admin log exists)  
✅ **Secure** - Only advisors can manage their own section  
✅ **Flexible** - Add, update, or remove subject teachers anytime  

## Limitations

- **One Teacher Per Subject**: Only one teacher can teach a subject per section
- **Advisor Only**: Regular teachers cannot access this feature
- **Same Section Only**: Advisors can only manage subject teachers for their assigned section

## Troubleshooting

### "Section Management" option doesn't appear
- Ensure teacher has an advisor_section assigned in Admin Panel
- Refresh the page (Ctrl+F5)
- Check browser console for JavaScript errors

### Cannot select teachers in dropdown
- Verify other teachers exist in the system
- Ensure teachers don't have null teacher_id values

### Changes not saving
- Check browser console for error messages
- Verify the API endpoint is accessible
- Ensure database table exists (run migration script)

## Best Practices

1. **Clear Subject Names** - Use consistent subject naming conventions
2. **Regular Updates** - Keep subject assignments current with school changes
3. **Verify Assignments** - Advisor should confirm all necessary subjects are covered
4. **Communication** - Inform teachers when they're assigned to teach a subject

## Related Features

- [Teacher Admin Setup Guide](TEACHER_ADMIN_SETUP.md)
- [Teacher Advisor Setup Guide](TEACHER_ADVISOR_SETUP.md)
- [Admin Panel Documentation](ADMIN_GUIDE.md)
