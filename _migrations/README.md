# Migration Scripts & Archives

This directory contains all deprecated migration and initialization scripts. These files were used during development and initial setup but are no longer part of the active codebase.

## Purpose

These scripts were one-time initialization scripts that:
- Created database tables
- Added new columns to existing tables  
- Migrated data between schemas
- Set up integration features

**They should NOT be run again** as the database is already properly configured with all necessary tables and columns.

## Contained Files

### Database Migrations

#### `migrate_users_to_student.php`
- **Purpose**: Renamed `users` table to `student` 
- **Status**: ✅ Completed and incorporated into codebase
- **Date**: March 9, 2026
- **Note**: All PHP files have been updated to use `student` table

#### `add_teacher_admin_role.php`
- **Purpose**: Added `is_admin` column to teachers table
- **Status**: ✅ Completed
- **Date**: March 9, 2026
- **Note**: All teachers can now have admin role

#### `add_teacher_advisor_role.php`
- **Purpose**: Added `advisor_section` column for section advisors
- **Status**: ✅ Completed
- **Date**: March 10, 2026
- **Note**: Teachers can now be assigned as section advisors

### Table Initialization

#### `migrate_users_to_student.php`
- **Purpose**: Created students table (part of migration)
- **Note**: See migrate_users_to_student.php above

#### `init_section_subject_teachers.php` (formerly `init_table.php`)
- **Purpose**: Created junction table for subject-teacher-section assignments
- **Status**: ✅ Completed
- **Date**: March 6, 2026
- **Table**: `section_subject_teachers`

#### `init_grades_table.php`
- **Purpose**: Created `grades_notes` table for grade management
- **Status**: ✅ Completed  
- **Date**: March 6, 2026
- **Table**: `grades_notes`

#### `init_seller_tables.php`
- **Purpose**: Created canteen seller management tables
- **Status**: ✅ Completed
- **Date**: March 6, 2026
- **Tables**: 
  - `canteen_sellers`
  - `canteen_seller_products`
  - `canteen_seller_orders`

#### `init_advisor_subjects_old.php` (formerly `init_advisor_subjects.php`)
- **Purpose**: Early version of subject teacher assignment
- **Status**: ⚠️ Superseded by `init_section_subject_teachers.php`
- **Note**: Kept for reference only - do not use

### Integration Examples

#### `device_security_integration_example.html`
- **Purpose**: Reference implementation for device security features
- **Status**: ⚠️ Example/documentation file
- **Note**: Shows how to integrate device security - not for production use

## Database Schema Status

✅ All tables are properly created and configured:
- `student` - Student records
- `teachers` - Teacher records  
- `admin_logs` - Admin activity logs
- `device_sessions` - Device security tracking
- `grades_notes` - Grade and note records
- `section_subject_teachers` - Subject-teacher-section assignments
- `canteen_sellers` - Canteen vendor records
- `canteen_seller_products` - Product inventory
- `canteen_seller_orders` - Order history
- And more...

## Important Notes

⚠️ **DO NOT RUN THESE SCRIPTS AGAIN**

The database is already fully configured. Running these scripts may:
- Cause errors if tables already exist
- Duplicate data
- Overwrite existing configurations

## If You Need to Replicate This Database

1. Use `init_table.php` in the main directory to set up a fresh database
2. Or import the complete schema from active files
3. These archived scripts are for historical reference only

## Cleanup Date

- **Archived**: March 12, 2026
- **Purpose**: Remove clutter from active codebase
- **Status**: All functionality preserved in live codebase

---

**Last Updated**: March 12, 2026
