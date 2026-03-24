<?php
/**
 * Build APK
 * Triggers Android APK build (debug or release)
 */
session_start();
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/permissions.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

try {
    $buildType = $_POST['build_type'] ?? 'debug';
    
    if (!in_array($buildType, ['debug', 'release'])) {
        throw new Exception('Invalid build type');
    }
    
    $appDir = realpath(__DIR__ . '/../../../app');
    $androidDir = $appDir . '/android';
    
    if (!is_dir($androidDir)) {
        throw new Exception('Android project not found. Run "npx cap add android" first.');
    }
    
    // Check for JDK - try multiple possible locations
    // Get home directory with multiple fallbacks
    $home = getenv('HOME');
    if (empty($home) || !is_dir($home)) {
        // Try posix functions
        if (function_exists('posix_getpwuid') && function_exists('posix_getuid')) {
            $userInfo = posix_getpwuid(posix_getuid());
            $home = $userInfo['dir'] ?? null;
        }
    }
    if (empty($home) || !is_dir($home)) {
        // Try ~ expansion
        $home = realpath('~') ?: null;
    }
    if (empty($home) || !is_dir($home)) {
        // Hardcoded fallback for common macOS user
        $possibleUsers = ['ashimbasnet', get_current_user(), 'admin'];
        foreach ($possibleUsers as $user) {
            if (is_dir('/Users/' . $user)) {
                $home = '/Users/' . $user;
                break;
            }
        }
    }
    // Ensure home path is clean
    $home = rtrim($home, '/');
    
    $jdkPaths = [
        $home . '/.bubblewrap/jdk21/Contents/Home',  // macOS JDK 21 structure
        $home . '/.bubblewrap/jdk21',                 // Linux JDK 21 structure
        $home . '/.bubblewrap/jdk/jdk-17.0.11+9',    // JDK 17
        '/Users/ashimbasnet/.bubblewrap/jdk21/Contents/Home',  // Hardcoded fallback
        '/Library/Java/JavaVirtualMachines/temurin-21.jdk/Contents/Home',
        '/Library/Java/JavaVirtualMachines/temurin-17.jdk/Contents/Home',
        '/usr/lib/jvm/java-21-openjdk',
        '/usr/lib/jvm/java-17-openjdk'
    ];
    
    $javaHome = null;
    foreach ($jdkPaths as $path) {
        if (is_dir($path) && is_file($path . '/bin/java')) {
            $javaHome = $path;
            break;
        }
    }
    
    if (!$javaHome) {
        throw new Exception('JDK not found. Checked: ' . implode(', ', array_slice($jdkPaths, 0, 3)));
    }
    
    // Check for Android SDK
    $androidSdk = '/Users/ashimbasnet/.bubblewrap/android_sdk';
    if (!is_dir($androidSdk)) {
        $androidSdk = $home . '/.bubblewrap/android_sdk';
    }
    if (!is_dir($androidSdk)) {
        throw new Exception('Android SDK not found at ' . $androidSdk);
    }
    
    // Set up Gradle home directory (must be writable by Apache)
    $gradleHome = $appDir . '/.gradle';
    if (!is_dir($gradleHome)) {
        mkdir($gradleHome, 0777, true);
    }
    
    // Set environment variables
    $envVars = "export JAVA_HOME=" . escapeshellarg($javaHome) . " && ";
    $envVars .= "export ANDROID_HOME=" . escapeshellarg($androidSdk) . " && ";
    $envVars .= "export ANDROID_SDK_ROOT=" . escapeshellarg($androidSdk) . " && ";
    $envVars .= "export GRADLE_USER_HOME=" . escapeshellarg($gradleHome) . " && ";
    $envVars .= "export PATH=\"\$JAVA_HOME/bin:\$ANDROID_HOME/cmdline-tools/latest/bin:\$ANDROID_HOME/platform-tools:\$PATH\" && ";
    
    // Build command
    $gradleTask = ($buildType === 'release') ? 'assembleRelease' : 'assembleDebug';
    $command = $envVars . "cd " . escapeshellarg($androidDir) . " && ./gradlew " . $gradleTask . " 2>&1";
    
    // Execute build (this may take a while)
    $output = [];
    $returnCode = 0;
    exec($command, $output, $returnCode);
    
    $outputText = implode("\n", $output);
    
    // Log the build
    $logDir = __DIR__ . '/../../../logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logEntry = date('Y-m-d H:i:s') . " - Build {$buildType} - Return code: {$returnCode}\n" . $outputText . "\n\n";
    file_put_contents($logDir . '/app-build.log', $logEntry, FILE_APPEND);
    
    if ($returnCode !== 0) {
        // Check for common errors
        if (strpos($outputText, 'Could not determine java version') !== false) {
            throw new Exception('Java version mismatch. Please use JDK 17 or 21.');
        }
        if (strpos($outputText, 'SDK location not found') !== false) {
            throw new Exception('Android SDK not found. Check ANDROID_HOME path.');
        }
        // Show last 500 chars of output for debugging
        $errorSnippet = substr($outputText, -500);
        throw new Exception('Build failed: ' . $errorSnippet);
    }
    
    // Get APK info
    $apkPath = ($buildType === 'release') 
        ? $androidDir . '/app/build/outputs/apk/release/app-release-unsigned.apk'
        : $androidDir . '/app/build/outputs/apk/debug/app-debug.apk';
    
    $apkInfo = null;
    if (file_exists($apkPath)) {
        $apkInfo = [
            'path' => $apkPath,
            'size' => round(filesize($apkPath) / 1024 / 1024, 2) . ' MB',
            'date' => date('Y-m-d H:i:s', filemtime($apkPath))
        ];
    }
    
    echo json_encode([
        'success' => true, 
        'message' => ucfirst($buildType) . ' build completed successfully',
        'apk' => $apkInfo,
        'output' => $outputText
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
