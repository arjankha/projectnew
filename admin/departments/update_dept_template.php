<?php
require_once '../../config/config.php';

$pdo = getDatabaseConnection();

$body = '<!DOCTYPE html>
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
                        <td style="background: linear-gradient(135deg, #0f477c 0%, #1a5a8a 100%); padding: 20px 25px; text-align: center;">
                            <img src="{{hospital_logo_white}}" alt="{{hospital_name}}" style="height: 45px; width: auto;">
                        </td>
                    </tr>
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
                                                    <span style="display: inline-block; background: #d4edda; color: #155724; padding: 4px 12px; border-radius: 15px; font-size: 11px; font-weight: 700;">
                                                        🔔 NEW BOOKING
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
                                New Appointment - {{department_name}} Department
                            </div>
                            <div style="font-size: 13px; color: #555; margin-bottom: 20px; line-height: 1.5;">
                                A new appointment has been booked. Please review the details below:
                            </div>
                            
                            <!-- Appointment Details Card -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: linear-gradient(135deg, rgba(15,71,124,0.05), rgba(15,71,124,0.02)); border-radius: 12px; margin-bottom: 20px;">
                                <tr>
                                    <td style="padding: 20px;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                            <tr>
                                                <td>
                                                    <div style="font-size: 20px; font-weight: 700; color: {{primary_color}};">
                                                        📅 {{appointment_date_formatted}}
                                                    </div>
                                                    <div style="font-size: 16px; color: #555; margin-top: 5px;">
                                                        🕐 {{appointment_time}}{{slot_info}}
                                                    </div>
                                                    <div style="font-size: 12px; color: #888; margin-top: 5px;">
                                                        Duration: {{duration_minutes}} minutes
                                                    </div>
                                                </td>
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
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #f8f9fa; border-radius: 8px;">
                                            <tr>
                                                <td style="padding: 12px;">
                                                    <div style="font-size: 10px; color: {{primary_color}}; font-weight: 600; text-transform: uppercase; margin-bottom: 6px;">
                                                        👤 Patient
                                                    </div>
                                                    <div style="font-size: 12px; color: #555; line-height: 1.6;">
                                                        <strong style="color: #333;">{{patient_name}}</strong><br>
                                                        📞 {{patient_phone}}<br>
                                                        ✉️ {{patient_email}}<br>
                                                        🆔 {{patient_id}}<br>
                                                        {{patient_details}}
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td width="4%"></td>
                                    <!-- Doctor Info -->
                                    <td width="48%" style="vertical-align: top;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #f8f9fa; border-radius: 8px;">
                                            <tr>
                                                <td style="padding: 12px;">
                                                    <div style="font-size: 10px; color: {{primary_color}}; font-weight: 600; text-transform: uppercase; margin-bottom: 6px;">
                                                        🩺 Doctor
                                                    </div>
                                                    <div style="font-size: 12px; color: #555; line-height: 1.6;">
                                                        <strong style="color: #333;">Dr. {{doctor_name}}</strong><br>
                                                        {{department_name}}<br>
                                                        {{specialization_name}}
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Payment Info -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #d4edda; border-radius: 8px; margin-bottom: 15px;">
                                <tr>
                                    <td style="padding: 15px;">
                                        <div style="font-size: 10px; color: #155724; font-weight: 600; text-transform: uppercase; margin-bottom: 6px;">
                                            💳 Payment Confirmed
                                        </div>
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                            <tr>
                                                <td style="font-size: 12px; color: #155724; line-height: 1.6;">
                                                    <strong>Amount:</strong> Rs. {{payment_amount}}<br>
                                                    <strong>Method:</strong> {{payment_method}}<br>
                                                    <strong>Transaction:</strong> {{transaction_id}}<br>
                                                    <strong>Time:</strong> {{payment_time}}
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            {{notes_section}}
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background: #f8f9fa; padding: 20px 25px; text-align: center; border-top: 1px solid #eee;">
                            <p style="margin: 0 0 10px 0; font-size: 13px; color: #666;">
                                <strong style="color: {{primary_color}};">{{hospital_name}}</strong>
                            </p>
                            <p style="margin: 0 0 10px 0; font-size: 12px; color: #888;">
                                📞 {{hospital_phone}} | {{hospital_address}}
                            </p>
                            <p style="margin: 0; font-size: 11px; color: #aaa;">
                                Generated: {{current_datetime}}<br>
                                This is an automated department notification.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';

$variables = 'patient_name,patient_phone,patient_email,patient_id,patient_details,doctor_name,department_name,specialization_name,appointment_number,appointment_date,appointment_date_formatted,appointment_time,slot_number,slot_info,duration_minutes,payment_amount,payment_method,transaction_id,payment_time,notes_section,hospital_name,hospital_address,primary_color';

$stmt = $pdo->prepare("UPDATE email_templates SET body = ?, variables = ? WHERE name = ?");
$result = $stmt->execute([$body, $variables, 'appointment_department_notification']);

if ($result) {
    echo "Template updated successfully!\n";
    echo "Rows affected: " . $stmt->rowCount();
} else {
    echo "Error updating template";
}
