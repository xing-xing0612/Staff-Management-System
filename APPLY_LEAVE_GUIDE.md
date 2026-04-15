# Apply for Leave Functionality Guide

## Overview
This document explains the complete workflow for the leave application feature, including file upload paths and system configuration.

## Directory Structure
- `uploads/` - Main directory for storing all leave-related documents (photos/documents)

## Features Implemented

### 1. Apply for Leave Form (`apply_leave.php`)
- Employees can submit leave requests with optional document/photo attachment
- Supports file types: JPG, JPEG, PNG, PDF
- File naming convention: `leave_doc_{user_id}_{timestamp}.{extension}`

### 2. File Upload Configuration
- New uploads are directed to `uploads/`
- Automatic directory creation if it doesn't exist
- Proper file validation and security checks

### 3. Display Features
- `my_leaves.php` - Shows employee's own leave applications with documents
- `admin_leave_approval.php` - Shows all leave applications for admin approval
- Both pages handle both old and new upload paths for backward compatibility

### 4. Database Integration
- Updates to `leave_applications` table to store document paths
- Maintains all existing functionality while adding new upload path

## Technical Implementation

### Key Changes Made:
1. Updated `apply_leave.php` to save files to `uploads/`
2. Modified `my_leaves.php` to display documents from both old and new locations
3. Modified `admin_leave_approval.php` to display documents from both old and new locations
4. Created new directory structure for organized file storage
5. Updated database migration script to handle both directories

### Backward Compatibility:
- New documents are saved to `uploads/`
- System displays documents from the uploads directory

## Security Considerations
- File type validation (JPG, JPEG, PNG, PDF only)
- Secure file naming to prevent conflicts
- Path validation to prevent directory traversal attacks
- Session-based user authentication required

## Troubleshooting
- If documents don't appear, verify that the `uploads/` directory exists and has proper permissions
- Check that the `leave_document` column exists in the `leave_applications` table
- Ensure PHP has write permissions to the upload directories