# Leave Type Statistics and Search Feature

This update modifies both admin_leave_approval.php and my_leaves.php to display leave statistics by type instead of by status, and adds search functionality.

## Changes Made

### 1. admin_leave_approval.php
- Replaced status-based statistics (Total, Pending, Approved, Rejected) with leave type-based statistics
- Added statistics for each leave type:
  - Annual Leave
  - Sick Leave
  - Casual Leave
  - Maternity/Paternity Leave
  - Emergency Leave
  - Unpaid Leave
- Added a search bar that allows searching across all columns (type, employee name, reason, status)
- Implemented JavaScript search functionality that filters table rows in real-time

### 2. my_leaves.php
- Replaced status-based statistics (Total, Approved, Pending, Rejected) with leave type-based statistics
- Added statistics for each leave type:
  - Annual Leave
  - Sick Leave
  - Casual Leave
  - Maternity/Paternity Leave
  - Emergency Leave
  - Unpaid Leave
- Added a search bar that allows searching across all columns (type, reason, status)
- Implemented JavaScript search functionality that filters table rows in real-time

## Technical Implementation

### PHP Logic
- Added new SQL query to group leaves by type instead of status
- Used associative array to store counts for each leave type
- Maintained existing data fetching logic while changing statistics display

### JavaScript Search
- Added event listener for search input keyup events
- Implemented case-insensitive search across all table cell contents
- Dynamically shows/hides table rows based on search results
- Filters occur in real-time as user types

## Benefits
- Better visibility of leave type distribution
- Enhanced search capability for finding specific leave applications
- Improved user experience with real-time filtering
- Consistent statistics display across admin and employee views