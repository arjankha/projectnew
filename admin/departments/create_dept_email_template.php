<?php
/**
 * One-time script to create department notification email template
 * Run this once to create the template in the database
 */

require_once '../../config/config.php';

try {
    $pdo = getDatabaseConnection();
    
    $template_html = <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background-color: #f5f7fa;">
    <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color: #f5f7fa; padding: 20px 10px;">
        <tr>
            <td align="center">
                <table cellpadding="0" cellspacing="0" border="0" width="650" style="max-width: 650px; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #0f477c 0%, #1a5a8a 100%); padding: 25px; text-align: center;">
                            <img src="{{hospital_logo}}" alt="{{hospital_name}}" style="height: 50px; width: auto; margin-bottom: 10px;">
                            <h2 style="margin: 10px 0 5px 0; color: #ffffff; font-size: 18px; font-weight: 600;">New Appointment Notification</h2>
                            <p style="margin: 0; color: rgba(255,255,255,0.9); font-size: 13px;">Department: {{department_name}}</p>
                        </td>
                    </tr>
                    
                    <!-- Alert Badge -->
                    <tr>
                        <td style="padding: 0;">
                            <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td style="background: #e8f5e9; padding: 12px 25px; border-bottom: 3px solid #4caf50;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                            <tr>
                                                <td>
                                                    <span style="font-size: 13px; color: #2e7d32;">📋 Appointment ID: <strong>{{appointment_number}}</strong></span>
                                                </td>
                                                <td align="right">
                                                    <span style="display: inline-block; background: #4caf50; color: white; padding: 5px 15px; border-radius: 15px; font-size: 11px; font-weight: 700;">
                                                        ✓ CONFIRMED & PAID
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
                        <td style="padding: 30px 25px;">
                            <!-- Appointment Date/Time Card -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: linear-gradient(135deg, rgba(15,71,124,0.08), rgba(15,71,124,0.03)); border-left: 4px solid {{primary_color}}; border-radius: 8px; margin-bottom: 25px;">
                                <tr>
                                    <td style="padding: 20px;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                            <tr>
                                                <td width="65%">
                                                    <div style="font-size: 11px; color: #666; text-transform: uppercase; font-weight: 600; margin-bottom: 5px;">📅 Appointment Schedule</div>
                                                    <div style="font-size: 22px; font-weight: 700; color: {{primary_color}}; margin-bottom: 5px;">
                                                        {{appointment_date_formatted}}
                                                    </div>
                                                    <div style="font-size: 15px; color: #555; font-weight: 600;">
                                                        🕐 {{appointment_time}} {{slot_info}}
                                                    </div>
                                                </td>
                                                <td width="35%" align="right" style="vertical-align: top;">
                                                    <div style="background: white; padding: 12px; border-radius: 8px; border: 2px solid {{primary_color}}; text-align: center;">
                                                        <div style="font-size: 10px; color: #666; margin-bottom: 3px;">DURATION</div>
                                                        <div style="font-size: 18px; font-weight: 700; color: {{primary_color}};">{{duration_minutes}} min</div>
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Patient & Doctor Info Grid -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-bottom: 25px;">
                                <tr>
                                    <!-- Patient Column -->
                                    <td width="48%" style="vertical-align: top;">
                                        <div style="background: #f8f9fa; border-radius: 10px; padding: 18px; border: 1px solid #e9ecef;">
                                            <div style="font-size: 11px; color: {{primary_color}}; font-weight: 700; text-transform: uppercase; margin-bottom: 12px; letter-spacing: 0.5px;">
                                                👤 PATIENT DETAILS
                                            </div>
                                            <div style="margin-bottom: 10px;">
                                                <div style="font-size: 16px; font-weight: 700; color: #333; margin-bottom: 5px;">{{patient_name}}</div>
                                                <div style="font-size: 12px; color: #666; line-height: 1.6;">
                                                    <div style="margin-bottom: 3px;">📱 {{patient_phone}}</div>
                                                    <div style="margin-bottom: 3px;">✉️ {{patient_email}}</div>
                                                    <div style="margin-bottom: 3px;">🆔 <strong>{{patient_id}}</strong></div>
                                                    {{patient_details}}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td width="4%"></td>
                                    <!-- Doctor Column -->
                                    <td width="48%" style="vertical-align: top;">
                                        <div style="background: #f8f9fa; border-radius: 10px; padding: 18px; border: 1px solid #e9ecef;">
                                            <div style="font-size: 11px; color: {{primary_color}}; font-weight: 700; text-transform: uppercase; margin-bottom: 12px; letter-spacing: 0.5px;">
                                                🩺 ASSIGNED DOCTOR
                                            </div>
                                            <div style="margin-bottom: 10px;">
                                                <div style="font-size: 16px; font-weight: 700; color: #333; margin-bottom: 5px;">{{doctor_salutation}} {{doctor_name}}</div>
                                                <div style="font-size: 12px; color: #666; line-height: 1.6;">
                                                    <div style="margin-bottom: 3px;">{{doctor_position}}</div>
                                                    {{specialization_info}}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Appointment Notes -->
                            {{notes_section}}
                            
                            <!-- Payment Details -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #fff8e1; border-left: 4px solid #ffc107; border-radius: 8px; margin-bottom: 20px;">
                                <tr>
                                    <td style="padding: 18px;">
                                        <div style="font-size: 11px; color: #f57c00; font-weight: 700; text-transform: uppercase; margin-bottom: 10px; letter-spacing: 0.5px;">
                                            💳 PAYMENT INFORMATION
                                        </div>
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                            <tr>
                                                <td width="70%">
                                                    <div style="font-size: 13px; color: #555; line-height: 1.7;">
                                                        <div><strong>Amount Paid:</strong> <span style="color: #2e7d32; font-weight: 700; font-size: 16px;">Rs. {{payment_amount}}</span></div>
                                                        <div><strong>Payment Method:</strong> {{payment_method}}</div>
                                                        <div><strong>Transaction ID:</strong> <code style="background: #fff; padding: 2px 6px; border-radius: 3px; font-size: 11px;">{{transaction_id}}</code></div>
                                                        <div><strong>Payment Time:</strong> {{payment_time}}</div>
                                                    </div>
                                                </td>
                                                <td width="30%" align="right">
                                                    <div style="background: #4caf50; color: white; padding: 8px 15px; border-radius: 8px; text-align: center;">
                                                        <div style="font-size: 10px; opacity: 0.9;">STATUS</div>
                                                        <div style="font-size: 14px; font-weight: 700;">PAID ✓</div>
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Action Required Box -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #e3f2fd; border-left: 4px solid #2196f3; border-radius: 8px; margin-top: 20px;">
                                <tr>
                                    <td style="padding: 18px;">
                                        <div style="font-size: 12px; color: #1565c0; font-weight: 600; margin-bottom: 8px;">
                                            ⚡ ACTION REQUIRED
                                        </div>
                                        <ul style="margin: 5px 0; padding-left: 20px; font-size: 13px; color: #555; line-height: 1.7;">
                                            <li>Update department schedule/calendar</li>
                                            <li>Prepare necessary equipment/materials</li>
                                            <li>Review patient file (if existing)</li>
                                            <li>Confirm doctor availability</li>
                                        </ul>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background: #f8f9fa; padding: 20px 25px; border-top: 1px solid #eee;">
                            <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td>
                                        <p style="margin: 0 0 8px 0; font-size: 12px; color: #666;">
                                            <strong style="color: {{primary_color}};">{{hospital_name}}</strong>
                                        </p>
                                        <p style="margin: 0; font-size: 11px; color: #888; line-height: 1.5;">
                                            📞 {{hospital_phone}}<br>
                                            📧 {{hospital_email}}<br>
                                            📍 {{hospital_address}}
                                        </p>
                                    </td>
                                    <td align="right" style="vertical-align: top;">
                                        <div style="font-size: 10px; color: #aaa; text-align: right;">
                                            Generated: {{current_datetime}}<br>
                                            System: Automated Notification
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;

    // Insert or update template
    $stmt = $pdo->prepare("
        INSERT INTO email_templates (name, subject, body, variables, created_at, updated_at)
        VALUES (?, ?, ?, ?, NOW(), NOW())
        ON DUPLICATE KEY UPDATE
            subject = VALUES(subject),
            body = VALUES(body),
            variables = VALUES(variables),
            updated_at = NOW()
    ");
    
    $stmt->execute([
        'appointment_department_notification',
        'New Appointment Confirmed - {{appointment_number}} | {{department_name}}',
        $template_html,
        'patient_name,patient_phone,patient_email,patient_id,patient_details,doctor_name,doctor_position,department_name,specialization_info,appointment_number,appointment_date,appointment_date_formatted,appointment_time,slot_number,slot_info,duration_minutes,notes_section,payment_amount,payment_method,transaction_id,payment_time,hospital_name,hospital_logo,hospital_phone,hospital_email,hospital_address,primary_color,current_datetime'
    ]);
    
    echo "✓ Department notification email template created successfully!<br>";
    echo "Template name: appointment_department_notification<br>";
    echo "<br><a href='../email-templates.php'>View Email Templates</a>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
