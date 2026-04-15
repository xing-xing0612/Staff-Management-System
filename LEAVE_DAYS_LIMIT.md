# Leave Days Limit Feature

This update adds day limits for different leave types in the apply_leave.php file.

## Leave Day Limits

| Leave Type | Maximum Days |
|------------|--------------|
| Annual Leave | 16 days |
| Sick Leave | 15 days |
| Casual Leave | 60 days |
| Maternity/Paternity Leave | 98 days |
| Emergency Leave | 3 days |
| Unpaid Leave | 30 days (default) |

## Features Added

### Backend Validation
- Server-side validation prevents submission of leave requests that exceed the defined limits
- Calculates the number of days between start and end date (inclusive)
- Shows error message when requested days exceed the limit

### Frontend Validation
- JavaScript validation provides immediate feedback to users
- Warning alerts when days exceed the limit
- Calculation happens dynamically when date fields or leave type change

### Technical Implementation

#### PHP Logic
- Uses DateTime::diff() to calculate days between dates
- Defines $leave_limits array with max days for each type
- Validates before processing file uploads

#### JavaScript Logic
- Uses event listeners on date and type fields
- Calculates days using getTime() and mathematical operations
- Provides warning alerts to users

## Benefits
- Prevents over-subscription of leave days
- Maintains policy compliance
- Improves user experience with immediate feedback
- Ensures data integrity at both frontend and backend