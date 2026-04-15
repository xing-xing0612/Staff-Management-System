# Uploads Directory Structure

## Overview
This document describes the file upload directory structure for the attendance system.

## Directories

### `uploads/` (Legacy)
- Contains legacy uploaded files
- Includes user avatars, punch photos, etc.
- Maintained for backward compatibility



## File Upload Paths by Feature

| Feature | Current Directory | Legacy Directory |
|---------|-------------------|------------------|
| Leave Documents | `uploads/` | - |

## Migration Notes
- Existing files in `uploads/` remain accessible
- New uploads go to `uploads2/` directories
- System handles both paths transparently
- Files are named with format: `leave_doc_{user_id}_{timestamp}.{extension}`

## Security
- Directories have appropriate permissions (0777)
- File extensions are validated before upload
- Files are stored outside of web root when possible