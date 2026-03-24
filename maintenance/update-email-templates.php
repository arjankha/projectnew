<?php
/**
 * Update Email Templates with Standardized Header/Footer
 * 
 * This script updates all email templates to have:
 * 1. Consistent header with white hospital logo (no text name)
 * 2. Consistent footer without "reschedule/cancel" text
 * 
 * Run from CLI: php maintenance/update-email-templates.php
 */

require_once __DIR__ . '/../config/config.php';

$pdo = getDatabaseConnection();

// Get system settings for hospital info
$stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN (
    'hospital_name', 'hospital_phone', 'hospital_email', 'hospital_address', 
    'hospital_logo_white', 'hospital_logo', 'primary_color'
)");
$settings = [];
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$hospitalName = $settings['hospital_name'] ?? 'Hospital';
$hospitalPhone = $settings['hospital_phone'] ?? '';
$hospitalEmail = $settings['hospital_email'] ?? '';
$primaryColor = $settings['primary_color'] ?? '#0f477c';

// Build base URL dynamically
$baseUrl = 'https://biratnursinghome.com';

// Logo URL - prefer white logo
$logoPath = $settings['hospital_logo_white'] ?? $settings['hospital_logo'] ?? '';
$logoUrl = !empty($logoPath) ? $baseUrl . '/' . ltrim($logoPath, '/') : '';

echo "=== Email Template Update Script ===\n\n";
echo "Settings:\n";
echo "- Hospital: $hospitalName\n";
echo "- Logo URL: $logoUrl\n";
echo "- Primary Color: $primaryColor\n\n";

/**
 * Standardized Email Header
 * - White logo only (no hospital name text if logo exists)
 * - Professional dark gradient background
 */
function getStandardHeader($primaryColor, $logoUrl, $hospitalName) {
    $logoHtml = !empty($logoUrl) 
        ? '<img src="' . $logoUrl . '" alt="' . $hospitalName . '" style="height: 45px; width: auto;">'
        : '<span style="color: #ffffff; font-size: 18px; font-weight: 700;">' . $hospitalName . '</span>';
    
    return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; background-color: #f5f7fa;">
    <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color: #f5f7fa; padding: 20px 10px;">
        <tr>
            <td align="center">
                <table cellpadding="0" cellspacing="0" border="0" width="600" style="max-width: 600px; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08);">
                    <!-- Header with Logo -->
                    <tr>
                        <td style="background: linear-gradient(135deg, ' . $primaryColor . ' 0%, #1a5a8a 100%); padding: 20px 25px; text-align: center;">
                            ' . $logoHtml . '
                        </td>
                    </tr>';
}

/**
 * Standardized Email Footer
 * - Thank you message with hospital name
 * - Phone number
 * - Generated timestamp
 * - Simple automated email notice (NO reschedule text)
 */
function getStandardFooter($hospitalName, $hospitalPhone, $primaryColor) {
    return '
                    <!-- Footer -->
                    <tr>
                        <td style="background: #f8f9fa; padding: 20px 25px; text-align: center; border-top: 1px solid #eee;">
                            <p style="margin: 0 0 10px 0; font-size: 13px; color: #666;">
                                <strong style="color: ' . $primaryColor . ';">Thank you for choosing ' . $hospitalName . '!</strong>
                            </p>
                            <p style="margin: 0 0 10px 0; font-size: 12px; color: #888;">
                                📞 ' . $hospitalPhone . '
                            </p>
                            <p style="margin: 0; font-size: 11px; color: #aaa;">
                                Generated: {{generated_date}}<br>
                                This is an automated email. Please do not reply directly.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
}

// ============================================================
// TEMPLATE 6: Appointment Confirmation
// ============================================================
$appointmentTemplate = getStandardHeader($primaryColor, '{{hospital_logo}}', $hospitalName) . '
                    <!-- Status Badge Row -->
                    <tr>
                        <td style="padding: 0;">
                            <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td style="background: #f8f9fa; padding: 10px 25px; border-bottom: 1px solid #eee;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                            <tr>
                                                <td>
                                                    <span style="font-size: 13px; color: #666;">Appt: <strong style="color: {{primary_color}};">{{appointment_number}}</strong></span>
                                                </td>
                                                <td align="right">
                                                    <span style="display: inline-block; background: {{status_badge_bg}}; color: {{status_badge_color}}; padding: 4px 12px; border-radius: 15px; font-size: 11px; font-weight: 700;">
                                                        {{status_badge_text}}
                                                    </span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <!-- Main Content -->
                    <tr>
                        <td style="padding: 25px;">
                            <!-- Greeting -->
                            <div style="font-size: 15px; font-weight: 600; color: {{primary_color}}; margin-bottom: 15px;">
                                Dear {{patient_name}},
                            </div>
                            <div style="font-size: 13px; color: #555; margin-bottom: 20px; line-height: 1.5;">
                                Your appointment has been confirmed. Please find the details below:
                            </div>
                            
                            <!-- Appointment Details Card -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: linear-gradient(135deg, rgba(15,71,124,0.05), rgba(15,71,124,0.02)); border-radius: 12px; margin-bottom: 20px;">
                                <tr>
                                    <td style="padding: 20px;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                            <!-- Date & Time Row -->
                                            <tr>
                                                <td>
                                                    <div style="font-size: 20px; font-weight: 700; color: {{primary_color}};">
                                                        📅 {{appointment_date}}
                                                    </div>
                                                    {{time_html}}
                                                </td>
                                                {{slot_html}}
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Patient & Doctor Info -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-bottom: 15px;">
                                <tr>
                                    <!-- Patient Info -->
                                    <td width="48%" style="vertical-align: top;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #f8f9fa; border-radius: 8px; padding: 12px;">
                                            <tr>
                                                <td style="padding: 12px;">
                                                    <div style="font-size: 10px; color: {{primary_color}}; font-weight: 600; text-transform: uppercase; margin-bottom: 6px;">
                                                        👤 Patient
                                                    </div>
                                                    <div style="font-size: 12px; color: #555; line-height: 1.5;">
                                                        <strong style="color: #333;">{{patient_name}}</strong><br>
                                                        {{patient_phone}}<br>
                                                        ID: {{patient_id}}
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td width="4%"></td>
                                    <!-- Doctor Info -->
                                    <td width="48%" style="vertical-align: top;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #f8f9fa; border-radius: 8px; padding: 12px;">
                                            <tr>
                                                <td style="padding: 12px;">
                                                    <div style="font-size: 10px; color: {{primary_color}}; font-weight: 600; text-transform: uppercase; margin-bottom: 6px;">
                                                        🩺 Doctor
                                                    </div>
                                                    <div style="font-size: 12px; color: #555; line-height: 1.5;">
                                                        <strong style="color: #333;">{{doctor_salutation}} {{doctor_name}}</strong><br>
                                                        {{department_name}}{{specialization_html}}
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Payment Info -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #f8f9fa; border-radius: 8px; margin-bottom: 15px;">
                                <tr>
                                    <td style="padding: 15px;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                            <tr>
                                                <td>
                                                    <div style="font-size: 10px; color: {{primary_color}}; font-weight: 600; text-transform: uppercase; margin-bottom: 6px;">
                                                        💳 Payment
                                                    </div>
                                                    {{payment_html}}
                                                </td>
                                                <td align="right" style="vertical-align: top;">
                                                    <table cellpadding="0" cellspacing="0" border="0" style="background: #fff; padding: 8px; border-radius: 8px; border: 1px solid #eee;">
                                                        <tr>
                                                            <td align="center">
                                                                <img src="{{qr_code_url}}" alt="QR" style="width: 70px; height: 70px;">
                                                                <div style="font-size: 9px; color: #888; margin-top: 4px;">Scan at counter</div>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            {{department_notes_html}}
                        </td>
                    </tr>
' . getStandardFooter('{{hospital_name}}', '{{hospital_phone}}', '{{primary_color}}');

// ============================================================
// TEMPLATE 3: Job Application Confirmation
// ============================================================
$jobApplicationTemplate = getStandardHeader($primaryColor, '{{hospital_logo}}', $hospitalName) . '
                    <!-- Main Content -->
                    <tr>
                        <td style="padding: 30px 25px;">
                            <!-- Greeting -->
                            <div style="font-size: 15px; font-weight: 600; color: ' . $primaryColor . '; margin-bottom: 15px;">
                                Dear {{applicant_name}},
                            </div>
                            
                            <!-- Thank You Message -->
                            <div style="font-size: 14px; color: #555; margin-bottom: 20px; line-height: 1.6;">
                                Thank you for your interest in joining <strong>{{hospital_name}}</strong>. We have received your application for the position of <strong style="color: ' . $primaryColor . ';">{{position}}</strong>.
                            </div>
                            
                            <!-- Application Details Card -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #f8f9fa; border-radius: 10px; margin-bottom: 20px;">
                                <tr>
                                    <td style="padding: 20px;">
                                        <div style="font-size: 11px; color: ' . $primaryColor . '; font-weight: 600; text-transform: uppercase; margin-bottom: 12px;">
                                            📋 Application Details
                                        </div>
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666; width: 120px;">Application ID:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333; font-weight: 600;">{{application_id}}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666;">Position:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333; font-weight: 600;">{{position}}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666;">Department:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333;">{{department}}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666;">Submitted:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333;">{{submitted_date}}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Status Badge -->
                            <div style="text-align: center; margin-bottom: 20px;">
                                <span style="display: inline-block; background: #e8f5e9; color: #2e7d32; padding: 8px 20px; border-radius: 20px; font-size: 12px; font-weight: 600;">
                                    ✓ Application Received
                                </span>
                            </div>
                            
                            <!-- What\'s Next -->
                            <div style="font-size: 14px; color: #555; line-height: 1.6;">
                                <strong style="color: #333;">What happens next?</strong><br>
                                Our HR team will review your application and contact you if your qualifications match our requirements. This process typically takes 5-7 business days.
                            </div>
                        </td>
                    </tr>
' . getStandardFooter('{{hospital_name}}', $hospitalPhone, $primaryColor);

// ============================================================
// TEMPLATE 4: Resume Submission Confirmation
// ============================================================
$resumeTemplate = getStandardHeader($primaryColor, '{{hospital_logo}}', $hospitalName) . '
                    <!-- Main Content -->
                    <tr>
                        <td style="padding: 30px 25px;">
                            <!-- Greeting -->
                            <div style="font-size: 15px; font-weight: 600; color: ' . $primaryColor . '; margin-bottom: 15px;">
                                Dear {{applicant_name}},
                            </div>
                            
                            <!-- Thank You Message -->
                            <div style="font-size: 14px; color: #555; margin-bottom: 20px; line-height: 1.6;">
                                Thank you for submitting your resume to <strong>{{hospital_name}}</strong>. We appreciate your interest in career opportunities with us.
                            </div>
                            
                            <!-- Submission Details Card -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #f8f9fa; border-radius: 10px; margin-bottom: 20px;">
                                <tr>
                                    <td style="padding: 20px;">
                                        <div style="font-size: 11px; color: ' . $primaryColor . '; font-weight: 600; text-transform: uppercase; margin-bottom: 12px;">
                                            📄 Submission Details
                                        </div>
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666; width: 120px;">Reference ID:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333; font-weight: 600;">{{reference_id}}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666;">Name:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333;">{{applicant_name}}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666;">Email:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333;">{{applicant_email}}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666;">Submitted:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333;">{{submitted_date}}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Status Badge -->
                            <div style="text-align: center; margin-bottom: 20px;">
                                <span style="display: inline-block; background: #e3f2fd; color: #1565c0; padding: 8px 20px; border-radius: 20px; font-size: 12px; font-weight: 600;">
                                    📬 Resume Received
                                </span>
                            </div>
                            
                            <!-- Next Steps -->
                            <div style="font-size: 14px; color: #555; line-height: 1.6;">
                                Your resume has been added to our talent pool. When a suitable position opens up that matches your qualifications, our HR team will reach out to you.
                            </div>
                        </td>
                    </tr>
' . getStandardFooter('{{hospital_name}}', $hospitalPhone, $primaryColor);

// ============================================================
// TEMPLATE 5: Application Status Update
// ============================================================
$statusUpdateTemplate = getStandardHeader($primaryColor, '{{hospital_logo}}', $hospitalName) . '
                    <!-- Main Content -->
                    <tr>
                        <td style="padding: 30px 25px;">
                            <!-- Greeting -->
                            <div style="font-size: 15px; font-weight: 600; color: ' . $primaryColor . '; margin-bottom: 15px;">
                                Dear {{applicant_name}},
                            </div>
                            
                            <!-- Update Message -->
                            <div style="font-size: 14px; color: #555; margin-bottom: 20px; line-height: 1.6;">
                                We have an update regarding your job application at <strong>{{hospital_name}}</strong>.
                            </div>
                            
                            <!-- Status Card -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: {{status_bg_color}}; border-radius: 10px; margin-bottom: 20px; border-left: 4px solid {{status_color}};">
                                <tr>
                                    <td style="padding: 20px;">
                                        <div style="font-size: 11px; color: {{status_color}}; font-weight: 600; text-transform: uppercase; margin-bottom: 8px;">
                                            Application Status
                                        </div>
                                        <div style="font-size: 18px; font-weight: 700; color: {{status_color}};">
                                            {{status}}
                                        </div>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Application Details -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #f8f9fa; border-radius: 10px; margin-bottom: 20px;">
                                <tr>
                                    <td style="padding: 20px;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666; width: 120px;">Application ID:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333; font-weight: 600;">{{application_id}}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666;">Position:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333;">{{position}}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Additional Message -->
                            {{additional_message}}
                        </td>
                    </tr>
' . getStandardFooter('{{hospital_name}}', $hospitalPhone, $primaryColor);

// ============================================================
// TEMPLATE 1: Breakdown Critical
// ============================================================
$breakdownCriticalTemplate = getStandardHeader($primaryColor, '{{hospital_logo}}', $hospitalName) . '
                    <!-- Alert Banner -->
                    <tr>
                        <td style="background: #dc3545; padding: 15px 25px; text-align: center;">
                            <span style="color: #fff; font-size: 16px; font-weight: 700;">
                                🚨 CRITICAL EQUIPMENT ALERT
                            </span>
                        </td>
                    </tr>
                    
                    <!-- Main Content -->
                    <tr>
                        <td style="padding: 25px;">
                            <div style="font-size: 14px; color: #555; margin-bottom: 20px; line-height: 1.6;">
                                A critical equipment breakdown has been reported that requires immediate attention.
                            </div>
                            
                            <!-- Equipment Details -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #fff5f5; border-radius: 10px; border-left: 4px solid #dc3545; margin-bottom: 20px;">
                                <tr>
                                    <td style="padding: 20px;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666; width: 120px;">Equipment:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333; font-weight: 600;">{{equipment_name}}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666;">ID:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333;">{{equipment_id}}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666;">Location:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333;">{{location}}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666;">Reported:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333;">{{reported_date}}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Issue Description -->
                            <div style="background: #f8f9fa; border-radius: 8px; padding: 15px; margin-bottom: 15px;">
                                <div style="font-size: 11px; color: ' . $primaryColor . '; font-weight: 600; text-transform: uppercase; margin-bottom: 8px;">
                                    Issue Description
                                </div>
                                <div style="font-size: 13px; color: #333; line-height: 1.5;">
                                    {{issue_description}}
                                </div>
                            </div>
                        </td>
                    </tr>
' . getStandardFooter($hospitalName, $hospitalPhone, $primaryColor);

// ============================================================
// TEMPLATE 2: Breakdown Normal
// ============================================================
$breakdownNormalTemplate = getStandardHeader($primaryColor, '{{hospital_logo}}', $hospitalName) . '
                    <!-- Alert Banner -->
                    <tr>
                        <td style="background: #ffc107; padding: 15px 25px; text-align: center;">
                            <span style="color: #333; font-size: 16px; font-weight: 700;">
                                ⚠️ Equipment Maintenance Required
                            </span>
                        </td>
                    </tr>
                    
                    <!-- Main Content -->
                    <tr>
                        <td style="padding: 25px;">
                            <div style="font-size: 14px; color: #555; margin-bottom: 20px; line-height: 1.6;">
                                An equipment issue has been reported that requires maintenance attention.
                            </div>
                            
                            <!-- Equipment Details -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #fffbeb; border-radius: 10px; border-left: 4px solid #ffc107; margin-bottom: 20px;">
                                <tr>
                                    <td style="padding: 20px;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666; width: 120px;">Equipment:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333; font-weight: 600;">{{equipment_name}}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666;">ID:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333;">{{equipment_id}}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666;">Location:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333;">{{location}}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 13px; color: #666;">Reported:</td>
                                                <td style="padding: 5px 0; font-size: 13px; color: #333;">{{reported_date}}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Issue Description -->
                            <div style="background: #f8f9fa; border-radius: 8px; padding: 15px; margin-bottom: 15px;">
                                <div style="font-size: 11px; color: ' . $primaryColor . '; font-weight: 600; text-transform: uppercase; margin-bottom: 8px;">
                                    Issue Description
                                </div>
                                <div style="font-size: 13px; color: #333; line-height: 1.5;">
                                    {{issue_description}}
                                </div>
                            </div>
                        </td>
                    </tr>
' . getStandardFooter($hospitalName, $hospitalPhone, $primaryColor);

// Update templates in database
$templates = [
    1 => $breakdownCriticalTemplate,
    2 => $breakdownNormalTemplate,
    3 => $jobApplicationTemplate,
    4 => $resumeTemplate,
    5 => $statusUpdateTemplate,
    6 => $appointmentTemplate
];

echo "Updating templates...\n\n";

$stmt = $pdo->prepare("UPDATE email_templates SET body = ?, updated_at = NOW() WHERE id = ?");

foreach ($templates as $id => $body) {
    try {
        $stmt->execute([$body, $id]);
        echo "✅ Updated template ID $id\n";
    } catch (Exception $e) {
        echo "❌ Error updating template ID $id: " . $e->getMessage() . "\n";
    }
}

echo "\n=== Update Complete ===\n";
echo "All templates now have:\n";
echo "1. ✓ White hospital logo in header (no text name)\n";
echo "2. ✓ Consistent header/footer styling\n";
echo "3. ✓ Footer without reschedule/cancel text\n";
echo "4. ✓ Simple 'This is an automated email' notice\n";
