# Security & Code Quality Improvements Plan

## Security Enhancements

### 1. Password Hashing (password_hash)
- **Issue**: Passwords stored in plain text in database
- **Solution**: Implement password_hash() and password_verify()
- **Files to modify**: 
  - login_api.php
  - Create password_hash_helper.php utility

### 2. CSRF Protection
- **Issue**: No CSRF token validation on forms
- **Solution**: Add CSRF token generation and validation
- **Files to modify**:
  - Create csrf_helper.php
  - Update all forms to include CSRF tokens

## Code Quality Improvements

### 1. Consistent Error Handling
- **Issue**: Inconsistent error messages and handling
- **Solution**: Create standardized error handling utility
- **Files to modify**:
  - Create error_handler.php
  - Update API files to use consistent error handling

### 2. Input Validation
- **Issue**: Inconsistent input validation
- **Solution**: Create validation helper functions
- **Files to modify**:
  - Create validation_helper.php
  - Update login and form handlers

## Implementation Order
1. Create security utilities (password_hash, CSRF)
2. Create code quality utilities (error handler, validation)
3. Update login_api.php with new security features
4. Create database migration script for existing passwords
5. Update admin_panel.php with CSRF protection
