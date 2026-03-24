<?php
/**
 * Fonepay Payment Gateway Configuration
 * Version: 2.0
 * Credentials are loaded from fonepay_config table
 */

// Get database connection for loading settings
// Only include config if getDatabaseConnection doesn't exist yet
if (!function_exists('getDatabaseConnection')) {
    require_once __DIR__ . '/config.php';
}
$pdo = getDatabaseConnection();

// Load Fonepay credentials from fonepay_config table
$config_stmt = $pdo->query("SELECT * FROM fonepay_config WHERE is_active = 1 LIMIT 1");
$fonepay_config = $config_stmt->fetch(PDO::FETCH_ASSOC);

// Fonepay Configuration
define('FONEPAY_MERCHANT_ID', $fonepay_config['merchant_code'] ?? '2222100019696018');
define('FONEPAY_SECRET_KEY', $fonepay_config['secret_key'] ?? '58cceb4f25a5472f9ca98ba22f6c3668');
define('FONEPAY_ENV', ($fonepay_config['is_sandbox'] ?? 0) ? 'sandbox' : 'live');

// Fonepay API Endpoints
if (FONEPAY_ENV === 'live') {
    define('FONEPAY_PAYMENT_URL', 'https://clientapi.fonepay.com/api/merchantRequest');
} else {
    define('FONEPAY_PAYMENT_URL', 'https://dev-clientapi.fonepay.com/api/merchantRequest');
}

// Return URLs - Dynamically constructed based on environment
if (php_sapi_name() === 'cli' || !isset($_SERVER['HTTP_HOST'])) {
    // CLI mode - use a placeholder that should be overridden
    define('FONEPAY_RETURN_URL', '/fonepay-callback');
} else {
    // Web mode - construct URL based on current request
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || 
                (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
    
    // Extract project base path dynamically
    $path_parts = explode('/', trim($script_name, '/'));
    $project_base = '';
    
    // Check if we're in a subfolder (not at document root)
    if (!empty($path_parts[0]) && $path_parts[0] !== 'public' && 
        !in_array($path_parts[0], ['admin', 'api', 'auth', 'appointments', 'config'])) {
        $project_base = '/' . $path_parts[0];
    }
    
    $base_url = $protocol . '://' . $host . $project_base;
    define('FONEPAY_RETURN_URL', $base_url . '/fonepay-callback');
}
define('FONEPAY_CURRENCY', 'NPR');
define('FONEPAY_MODE', 'P');

/**
 * Generate Fonepay Data Validation (DV) Hash
 * Order: PID,MD,PRN,AMT,CRN,DT,R1,R2,RU
 */
function generateFonepayHash($params) {
    $message = implode(',', [
        $params['PID'], 
        $params['MD'], 
        $params['PRN'], 
        $params['AMT'],
        $params['CRN'], 
        $params['DT'], 
        $params['R1'], 
        $params['R2'], 
        $params['RU']
    ]);
    return strtoupper(hash_hmac('sha512', $message, FONEPAY_SECRET_KEY));
}

/**
 * Verify Fonepay Response Hash
 * Order: PRN,PID,PS,RC,UID,BC,INI,P_AMT,R_AMT
 */
function verifyFonepayResponse($response) {
    $ps = isset($response['PS']) ? ($response['PS'] === 'true' || $response['PS'] === true ? 'true' : 'false') : 'false';
    
    $message = implode(',', [
        $response['PRN'], 
        $response['PID'], 
        $ps,
        $response['RC'],
        $response['UID'], 
        $response['BC'], 
        $response['INI'], 
        $response['P_AMT'], 
        $response['R_AMT']
    ]);
    return strtoupper(hash_hmac('sha512', $message, FONEPAY_SECRET_KEY));
}

/**
 * Build Fonepay Payment Request Parameters
 */
function buildFonepayRequest($prn, $amount, $description = '', $remarks = '') {
    $params = [
        'PID' => FONEPAY_MERCHANT_ID,
        'MD' => FONEPAY_MODE,
        'PRN' => $prn,
        'AMT' => number_format($amount, 2, '.', ''),
        'CRN' => FONEPAY_CURRENCY,
        'DT' => date('m/d/Y'),
        'R1' => substr($description, 0, 160),
        'R2' => !empty($remarks) ? substr($remarks, 0, 50) : 'N/A',
        'RU' => FONEPAY_RETURN_URL
    ];
    $params['DV'] = generateFonepayHash($params);
    return $params;
}
