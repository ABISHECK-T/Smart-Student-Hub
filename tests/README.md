# Student Organization System - Test Suite

This test suite provides comprehensive testing for the student organization system, covering student signup, department/class organization, and teacher access control features.

## Test Files Overview

### Core Test Files

1. **`StudentOrganizationTest.php`** - Unit tests for core functionality
   - Student signup with valid class/department
   - Teacher viewing own department students
   - Students organized by class
   - Input validation tests
   - Database schema verification
   - Teacher access control

2. **`StudentSignupIntegrationTest.php`** - Integration tests for signup workflow
   - Form field validation
   - Email domain validation (@kongu.edu for students)
   - Password confirmation
   - Complete signup process simulation

3. **`TestRunner.php`** - Web-based test runner with Bootstrap UI
   - Runs all tests in a user-friendly interface
   - Displays system information
   - Provides quick access to test components
   - Shows database status and configuration

4. **`RunTests.php`** - Automated command-line/browser test script
   - Quick verification of all system components
   - Can be run from browser or command line
   - Provides summary of system health

## How to Run Tests

### Method 1: Web Interface (Recommended)
```
http://localhost/SIH/tests/TestRunner.php
```
This provides a comprehensive web interface with:
- Tabbed interface for different test categories
- Real-time test results
- System information display
- Quick links to test actual functionality

### Method 2: Quick Automated Tests
```
http://localhost/SIH/tests/RunTests.php
```
This runs a quick automated test of all core functionality.

### Method 3: Individual Test Files
- Unit Tests: `http://localhost/SIH/tests/StudentOrganizationTest.php`
- Integration Tests: `http://localhost/SIH/tests/StudentSignupIntegrationTest.php`

## Test Categories

### Happy Path Tests ✓
- **Student signup with valid class/department**: Tests successful student registration
- **Teacher views own department students**: Verifies department-based access control
- **Students organized by class**: Confirms proper class-based organization

### Input Verification Tests 🔍
- **Invalid department in signup**: Tests validation of department field
- **Missing class field validation**: Ensures class field is required
- **Database class column exists**: Verifies database schema integrity

### Exception Handling Tests ⚠️
- **Teacher accessing other departments**: Tests security boundaries

### Branching Tests 🔀
- **Class filtering functionality**: Tests UI filtering capabilities

## System Requirements

### Database Schema
The tests verify that the `users` table contains these required columns:
- `id` (primary key)
- `name` 
- `email`
- `password_hash`
- `role` (student/teacher/principal)
- `department`
- `class` (I Year, II Year, III Year, IV Year)

### Required Files
- `config/db.php` - Database configuration
- `includes/helpers.php` - Helper functions
- `student/signup.php` - Student registration form
- `student/login.php` - Student login
- `teacher/department_students.php` - Teacher dashboard

## Features Tested

### Student Registration
- ✅ Form contains all required fields (name, email, department, class, password)
- ✅ Email validation for @kongu.edu domain
- ✅ Password confirmation matching
- ✅ Department and class validation
- ✅ Database insertion with correct role assignment

### Department Organization
- ✅ Students grouped by department
- ✅ Within departments, students organized by class
- ✅ Class ordering (I Year → II Year → III Year → IV Year)
- ✅ Teacher access restricted to own department

### Access Control
- ✅ Role-based access (student/teacher/principal)
- ✅ Department-based student visibility for teachers
- ✅ Email domain validation by role
- ✅ Session management and authentication

### Database Operations
- ✅ Schema validation
- ✅ CRUD operations for users
- ✅ Data integrity checks
- ✅ Proper indexing and relationships

## Troubleshooting

### Common Issues

1. **Database Connection Failed**
   - Check `config/db.php` configuration
   - Ensure XAMPP MySQL service is running
   - Verify database credentials

2. **Missing Database Columns**
   - Run `update_students_schema.php` to add the `class` column
   - Check database schema with the system info tab

3. **File Permission Issues**
   - Ensure web server has read access to all PHP files
   - Check file paths in test configurations

4. **PHP CLI Not Available**
   - Tests are designed to run in web browser
   - Use the web interface instead of command line

### Test Data Cleanup
Tests automatically clean up any test data they create. However, if tests are interrupted, you may need to manually remove test records:

```sql
DELETE FROM users WHERE email LIKE '%test%' OR name LIKE '%Test%';
```

## Expected Test Results

When all tests pass, you should see:
- ✅ All required files present
- ✅ Database connected successfully  
- ✅ All required columns present in database
- ✅ Email validation working correctly
- ✅ Student signup process functional
- ✅ Department-based organization working
- ✅ Class-based organization working
- ✅ Access control properly implemented

A fully functional system should have **100% test pass rate**.

## Integration with Main System

These tests validate the core requirements:

1. **Student signup asks for class and department** ✅
   - Verified through form field tests and integration tests

2. **All students split based on department** ✅
   - Verified through database queries and organization tests

3. **In department, all students divided based on class** ✅  
   - Verified through class ordering and filtering tests

4. **Teachers can only view students from their department** ✅
   - Verified through access control and security tests

## Next Steps

After running tests successfully:
1. Test actual user workflows through the web interface
2. Create sample students in different departments/classes
3. Login as teachers to verify department restrictions
4. Test the complete student activity and certificate workflows

For additional testing or if you encounter issues, check the main system files or create additional test cases as needed.