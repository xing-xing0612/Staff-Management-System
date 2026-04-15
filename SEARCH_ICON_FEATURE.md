# Search Icon Feature

This update adds magnifying glass icons to the search bars in both admin_leave_approval.php and my_leaves.php.

## Changes Made

### 1. admin_leave_approval.php
- Added a magnifying glass SVG icon inside the search container
- Positioned the icon to the left of the search input field
- Adjusted the input field's padding to accommodate the icon
- Used Bootstrap's search icon SVG for consistency

### 2. my_leaves.php
- Added a magnifying glass SVG icon inside the search container
- Positioned the icon to the left of the search input field
- Adjusted the input field's padding to accommodate the icon
- Used the same SVG icon for consistency

## Technical Implementation

### HTML/CSS
- Used absolute positioning for the icon to place it inside the search field
- Added left padding to the input field to prevent text overlap with the icon
- Used inline SVG for the magnifying glass icon to avoid external dependencies
- Positioned the icon vertically centered using transform: translateY(-50%)

### SVG Icon Properties
- Width: 16px
- Height: 16px
- Fill color: #999 (gray)
- ViewBox: 0 0 16 16
- Bootstrap's search icon path

## Benefits
- Visual indicator that the field is a search input
- Improved user experience with familiar search icon
- Consistent with common UI patterns (like Windows search)
- No external dependencies (pure SVG)