# Teacher Advisor Role Setup Guide

## Overview
This feature allows you to assign teachers as advisors for specific student sections. Each section can have one assigned advisor teacher who will be responsible for that section.

## Available Sections
- Serenity
- Sagacity
- Simplicity
- Solidarity
- Sincerity
- Sublimity
- Serendipity

## Setup Steps

### Step 1: Run the Migration Script
Navigate to: `http://your-domain/rfid_portal/add_teacher_advisor_role.php`

This will:
- Create the `advisor_section` column in the `teachers` table if it doesn't exist
- Display all teachers currently assigned as advisors
- Show the available sections

### Step 2: Assign Teachers as Advisors

You have **two options**:

#### Option A: Using the Admin Panel (Recommended)

1. **Go to Admin Panel** → **Teachers**
2. **To add a new teacher as advisor:**
   - Click "Add New Teacher"
   - Fill in all required fields (ID, Name, Email, Subject, Password)
   - Select the **"Advisor Section"** dropdown and choose a section
   - Click "Add Teacher"

3. **To assign an existing teacher as advisor:**
   - Find the teacher in the Teachers List
   - Click the **Edit button** (pencil icon)
   - In the modal, select the **"Advisor Section"** dropdown
   - Choose the desired section (or "-- Not an Advisor --" to remove)
   - Click "Save Changes"

#### Option B: Direct Database Query (Alternative)

Execute this SQL query, replacing values as needed:

```sql
UPDATE teachers SET advisor_section = 'serenity' WHERE teacher_id = 'TEACHER_ID';
```

You can also use phpMyAdmin to set the `advisor_section` column directly.

### Step 3: Verify the Assignment

1. **In Teachers List:**
   - Go to Admin Panel → Teachers
   - Look for the **"Advisor Section"** column
   - Teachers with an assigned section will show a green badge with the section name
   - Teachers without assignments will show a gray "None" badge

2. **In Sections Management:**
   - Go to Admin Panel → Sections
   - View each section card
   - Each section will now display the assigned advisor's name and teacher ID
   - If no advisor is assigned, it will show "Not Assigned"

## Section Advisor Information

Each section card in the Sections Management view now displays:
- Section name (e.g., "Section Serenity")
- Number of students
- Today's attendance statistics
- **Assigned Advisor Name** and **Teacher ID**

Example display:
```
Section Serenity
20 Students | Today: 18 Present, 2 Late | 
Advisor: Example User (TEACHER_ID)
```

## Managing Advisors

### To Change an Advisor for a Section
1. Go to Admin Panel → Teachers
2. Click Edit on the current advisor
3. Change the "Advisor Section" dropdown to a different section (or "-- Not an Advisor --")
4. Save changes
5. Go to Teachers → Add New Teacher (or Edit another teacher)
6. Assign the new advisor to the section

### To Remove an Advisor from a Section
1. Go to Admin Panel → Teachers
2. Click Edit on the teacher assigned as advisor
3. Change the "Advisor Section" dropdown to "-- Not an Advisor --"
4. Click "Save Changes"
5. The section will now show "Not Assigned" for advisor

### To Reassign an Advisor to a Different Section
1. Go to Admin Panel → Teachers
2. Click Edit on the teacher (advisor)
3. Change the "Advisor Section" dropdown to the new section
4. Click "Save Changes"

## Best Practices

1. **One Advisor per Section**: Assign only one teacher as advisor per section
2. **Update Assignments Regularly**: Keep advisor assignments current with your school's organizational changes
3. **Check Assignments**: Periodically review the Sections page to ensure all advisors are properly assigned
4. **Log Activity**: All advisor assignments are logged in the activity log for audit purposes

## Database Schema

The system uses the `advisor_section` column in the `teachers` table:
- **Column Name**: `advisor_section`
- **Data Type**: VARCHAR(50)
- **Allowed Values**: 'serenity', 'sagacity', 'simplicity', 'solidarity', 'sincerity', 'sublimity', 'serendipity', or NULL
- **Default**: NULL (no advisor assignment)

## Troubleshooting

### Advisor Not Appearing in Sections
1. Check if the teacher was saved correctly in Admin Panel → Teachers
2. Verify the "Advisor Section" badge shows the correct section
3. Refresh the page and check the Sections view again

### Cannot Select Advisor Section Dropdown
- Ensure you have a teacher record created first
- The dropdown only appears in Add Teacher or Edit Teacher dialogs

### Advisor Appears in Multiple Sections
- Only the most recent assignment will be active
- Check the Teachers list for any duplicate assignments
- Update one of them to "-- Not an Advisor --" to resolve

## Activity Logging

All advisor role changes are logged in the admin activity log with details such as:
- Which teacher was modified
- What section was assigned/removed
- Timestamp of the change
- Status of the operation (SUCCESS/FAILED)

To view logs: Admin Panel → Audit Logs
