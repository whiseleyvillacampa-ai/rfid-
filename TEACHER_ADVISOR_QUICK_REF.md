# Teacher Advisor Role - Quick Reference

## What is a Teacher Advisor?
A teacher advisor is a designated teacher who is responsible for a specific student section.

## Sections Available
| Section Name | Teacher Advisor | Count |
|---|---|---|
| Serenity | | |
| Sagacity | | |
| Simplicity | | |
| Solidarity | | |
| Sincerity | | |
| Sublimity | | |
| Serendipity | | |

## Quick Actions

### ✅ Add New Teacher as Advisor
1. Admin Panel → **Teachers**
2. Click **"Add New Teacher"**
3. Fill in: ID, Name, Email, Subject, Password
4. Select **Advisor Section** from dropdown
5. Click **"Add Teacher"**

### ✏️ Change Teacher's Advisor Role
1. Admin Panel → **Teachers**
2. Click **Edit** (pencil icon) on the teacher's row
3. Change **Advisor Section** dropdown
4. Click **"Save Changes"**

### 👥 View Advisors by Section
1. Admin Panel → **Sections**
2. Find the desired section
3. Look at **"Advisor:"** field in section card

### 🔍 Verify All Advisors
Run: `http://your-domain/rfid_portal/add_teacher_advisor_role.php`

## Database Details
- **Table**: `teachers`
- **Column**: `advisor_section`
- **Values**: NULL (none) or section name (serenity, sagacity, etc.)

## Admin Features
- ✅ Assign advisor when creating teacher
- ✅ Update advisor role for existing teacher
- ✅ Remove advisor role (set to "-- Not an Advisor --")
- ✅ View all advisors in Teachers list
- ✅ View section advisors in Sections view
- ✅ Activity logging for all changes

## Common Cases

### Case 1: Teacher Example User (TEACHER_ID) should advise Serenity section
```sql
UPDATE teachers SET advisor_section = 'serenity' WHERE teacher_id = 'TEACHER_ID';
```

### Case 2: Move advisor from one section to another
```sql
UPDATE teachers SET advisor_section = 'sagacity' WHERE teacher_id = 'TEACHER_ID';
```

### Case 3: Remove advisor role
```sql
UPDATE teachers SET advisor_section = NULL WHERE teacher_id = 'TEACHER_ID';
```

### Case 4: Find all advisors
```sql
SELECT teacher_id, name, advisor_section FROM teachers WHERE advisor_section IS NOT NULL;
```

## Support Files
- **Setup Guide**: `/TEACHER_ADVISOR_SETUP.md`
- **Migration Script**: `/add_teacher_advisor_role.php`
- **Admin Panel**: `/admin_panel.php` (Teachers & Sections sections)
