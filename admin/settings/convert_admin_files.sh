#!/bin/bash

# List of remaining admin files to convert
declare -a admin_files=(
    "/Applications/XAMPP/xamppfiles/htdocs/mymediqbnh/admin/menu_items/index.php"
    "/Applications/XAMPP/xamppfiles/htdocs/mymediqbnh/admin/menu_items/edit.php" 
    "/Applications/XAMPP/xamppfiles/htdocs/mymediqbnh/admin/settings/general.php"
    "/Applications/XAMPP/xamppfiles/htdocs/mymediqbnh/admin/patient-types/add.php"
    "/Applications/XAMPP/xamppfiles/htdocs/mymediqbnh/admin/patient-types/edit.php"
    "/Applications/XAMPP/xamppfiles/htdocs/mymediqbnh/admin/roles/permissions.php"
    "/Applications/XAMPP/xamppfiles/htdocs/mymediqbnh/admin/permissions/add.php"
    "/Applications/XAMPP/xamppfiles/htdocs/mymediqbnh/admin/permissions/edit.php"
    "/Applications/XAMPP/xamppfiles/htdocs/mymediqbnh/admin/locations/districts.php"
    "/Applications/XAMPP/xamppfiles/htdocs/mymediqbnh/admin/locations/provinces.php"
    "/Applications/XAMPP/xamppfiles/htdocs/mymediqbnh/admin/locations/municipalities.php"
    "/Applications/XAMPP/xamppfiles/htdocs/mymediqbnh/admin/fonepay/index.php"
    "/Applications/XAMPP/xamppfiles/htdocs/mymediqbnh/admin/fonepay/transactions.php"
    "/Applications/XAMPP/xamppfiles/htdocs/mymediqbnh/admin/electricity/set-units.php"
    "/Applications/XAMPP/xamppfiles/htdocs/mymediqbnh/admin/performance/dashboard.php"
)

echo "Converting ${#admin_files[@]} admin files to centralized approach..."

for file in "${admin_files[@]}"; do
    if [ -f "$file" ]; then
        echo "Processing: $file"
        
        # Backup original
        cp "$file" "${file}.backup"
        
        # Determine include depth based on path
        if [[ "$file" == *"/admin/"*"/"* ]]; then
            include_path="'../../includes/initial.php'"
        else
            include_path="'../includes/initial.php'"
        fi
        
        # Replace the session_start and config includes with centralized include
        sed -i '' '1,10s|<?php[[:space:]]*session_start();[[:space:]]*require_once.*config.*|<?php\n// Load everything automatically - CSS, JS, layout, authentication, common includes\ninclude '"$include_path"';|g' "$file"
        
        echo "  ✓ Converted to centralized approach"
    else
        echo "  ✗ File not found: $file"
    fi
done

echo "Conversion complete!"
