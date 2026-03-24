<?php
function getEmailTemplate($template_name, $variables = []) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT subject, body FROM email_templates WHERE name = ?");
        $stmt->execute([$template_name]);
        $template = $stmt->fetch();
        
        if (!$template) {
            return null;
        }
        
        $subject = $template['subject'];
        $body = $template['body'];
        
        // Replace variables in subject and body
        foreach ($variables as $key => $value) {
            $subject = str_replace('{{' . $key . '}}', $value, $subject);
            $body = str_replace('{{' . $key . '}}', $value, $body);
        }
        
        return [
            'subject' => $subject,
            'body' => $body
        ];
        
    } catch (Exception $e) {
        return null;
    }
}
?>