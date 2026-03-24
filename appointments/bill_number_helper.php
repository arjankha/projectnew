<?php
function generateBillNumber($pdo) {
    try {
        // Fetch settings for bill number generation
        $settings_stmt = $pdo->query("
            SELECT setting_key, setting_value 
            FROM system_settings 
            WHERE setting_key IN ('bill_prefix', 'bill_include_date', 'bill_date_format', 'bill_number_length', 'bill_separator')
        ");
        $settings = $settings_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $prefix = $settings['bill_prefix'] ?? 'BILL';
        $include_date = isset($settings['bill_include_date']) && $settings['bill_include_date'] == '1';
        $date_format = $settings['bill_date_format'] ?? 'Ymd';
        $length = (int)($settings['bill_number_length'] ?? 6);
        $separator = $settings['bill_separator'] ?? '';

        // Get the last bill ID to determine the next number
        $id_stmt = $pdo->query("SELECT MAX(id) FROM bills");
        $max_id = $id_stmt->fetchColumn() ?: 0;
        $next_id = $max_id + 1;

        // Format the sequential number
        $sequential_part = str_pad($next_id, $length, '0', STR_PAD_LEFT);

        // Assemble the bill number
        $bill_number_parts = [];
        if (!empty($prefix)) {
            $bill_number_parts[] = $prefix;
        }
        if ($include_date) {
            $bill_number_parts[] = date($date_format);
        }
        $bill_number_parts[] = $sequential_part;

        return implode($separator, $bill_number_parts);

    } catch (Exception $e) {
        // Fallback to a simple format in case of error
        error_log("Error generating bill number: " . $e->getMessage());
        $max_id = 0;
        try {
            $id_stmt = $pdo->query("SELECT MAX(id) FROM bills");
            $max_id = $id_stmt->fetchColumn() ?: 0;
        } catch (Exception $ex) { /* ignore fallback error */ }
        return 'BILL-' . ($max_id + 1);
    }
}
