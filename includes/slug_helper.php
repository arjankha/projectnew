<?php
/**
 * Slug Helper Functions
 * Generate and manage SEO-friendly URL slugs
 */

/**
 * Generate a URL-friendly slug from text
 * 
 * @param string $text The text to convert to slug
 * @param string $prefix Optional prefix (e.g., 'dr-')
 * @return string The generated slug
 */
function generateSlug($text, $prefix = '') {
    // Convert to lowercase
    $slug = strtolower($text);
    
    // Remove titles like Dr., Prof., etc.
    $slug = preg_replace('/\b(dr|prof|mr|mrs|ms|miss)\.?\s+/i', '', $slug);
    
    // Replace special characters with spaces
    $slug = preg_replace('/[^\w\s-]/', ' ', $slug);
    
    // Replace multiple spaces with single space
    $slug = preg_replace('/\s+/', ' ', $slug);
    
    // Trim
    $slug = trim($slug);
    
    // Replace spaces with hyphens
    $slug = str_replace(' ', '-', $slug);
    
    // Remove multiple consecutive hyphens
    $slug = preg_replace('/-+/', '-', $slug);
    
    // Add prefix if provided
    if (!empty($prefix)) {
        $slug = $prefix . $slug;
    }
    
    return $slug;
}

/**
 * Generate unique slug for a doctor
 * 
 * @param PDO $pdo Database connection
 * @param string $fullName Doctor's full name
 * @param int $employeeId Employee ID (to ensure uniqueness)
 * @param string $specialization Optional specialization to include
 * @return string Unique slug
 */
function generateDoctorSlug($pdo, $fullName, $employeeId, $specialization = null) {
    // Generate base slug
    $baseSlug = generateSlug($fullName, 'dr-');
    
    // Optionally add specialization
    if (!empty($specialization)) {
        $specSlug = generateSlug($specialization);
        $baseSlug .= '-' . $specSlug;
    }
    
    // Check if slug exists
    $slug = $baseSlug;
    $counter = 1;
    
    while (true) {
        $stmt = $pdo->prepare("SELECT id FROM employees WHERE slug = ? AND id != ?");
        $stmt->execute([$slug, $employeeId]);
        
        if ($stmt->rowCount() == 0) {
            break; // Slug is unique
        }
        
        // Slug exists, add counter
        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }
    
    return $slug;
}

/**
 * Update slug for an employee
 * 
 * @param PDO $pdo Database connection
 * @param int $employeeId Employee ID
 * @param string $slug New slug
 * @return bool Success status
 */
function updateEmployeeSlug($pdo, $employeeId, $slug) {
    try {
        $stmt = $pdo->prepare("UPDATE employees SET slug = ? WHERE id = ?");
        return $stmt->execute([$slug, $employeeId]);
    } catch (PDOException $e) {
        error_log("Error updating slug: " . $e->getMessage());
        return false;
    }
}

/**
 * Get doctor profile URL
 * 
 * @param array $doctor Doctor data (must have 'slug' or 'id')
 * @param bool $absolute Return absolute URL
 * @return string Doctor profile URL
 */
function getDoctorProfileUrl($doctor, $absolute = false) {
    $baseUrl = $absolute ? getBaseUrl() : '';
    
    if (!empty($doctor['slug'])) {
        return $baseUrl . '/doctor/' . $doctor['slug'];
    }
    
    // Fallback to ID-based URL
    return $baseUrl . '/public/doctor-profile.php?id=' . $doctor['id'];
}

/**
 * Get base URL of the application
 * 
 * @return string Base URL
 */
function getBaseUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script = dirname($_SERVER['SCRIPT_NAME']);
    
    return $protocol . '://' . $host . rtrim($script, '/');
}
