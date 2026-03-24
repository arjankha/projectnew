<?php
require_once '../../config/config.php';

$pdo = getDatabaseConnection();

$footer = '<p style="margin: 0 0 10px 0; font-size: 13px; color: #666;">
    <strong style="color: #0f477c;">Thank you for choosing Birat Nursing Home!</strong><br>
    <span style="font-size:13px;color:#888;">Powered by MyMediQ</span>
</p>
<p style="margin: 0 0 10px 0; font-size: 12px; color: #888;">📞 021-571042</p>
<p style="margin: 0; font-size: 11px; color: #aaa;">
    Generated: {{generated_date}}<br>
    This is an automated email. Please do not reply directly.
</p>';

$template_names = ['appointment_department_notification', 'appointment_confirmation'];
foreach ($template_names as $name) {
    $template = $pdo->prepare("SELECT body FROM email_templates WHERE name = ? LIMIT 1");
    $template->execute([$name]);
    $body = $template->fetchColumn();
    if ($body) {
        // Replace old footer with new footer
        $body = preg_replace('/<p style="margin: 0 0 10px 0; font-size: 13px; color: #666;">.*?<\/p>\s*<p style="margin: 0 0 10px 0; font-size: 12px; color: #888;">.*?<\/p>\s*<p style="margin: 0; font-size: 11px; color: #aaa;">.*?<\/p>/s', $footer, $body);
        $stmt = $pdo->prepare("UPDATE email_templates SET body = ? WHERE name = ?");
        $stmt->execute([$body, $name]);
    }
}
echo "Footer updated for department and confirmation templates.\n";
