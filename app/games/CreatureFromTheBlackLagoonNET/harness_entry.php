<?php

// Error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Simple Log class fallback
if (!class_exists('Illuminate\\Support\\Facades\\Log')) {
    class Log {
        public static function info($message) {
            error_log('[INFO] ' . $message);
        }
        public static function error($message) {
            error_log('[ERROR] ' . $message);
        }
    }
}

// Manually include BaseSlotSettings first since autoloader has issues with it
if (!class_exists('app\\games\\BaseSlotSettings')) {
    $baseSlotSettingsFile = __DIR__ . '/BaseSlotSettings.php';
    if (file_exists($baseSlotSettingsFile)) {
        require_once $baseSlotSettingsFile;
    } else {
        // Try alternative locations
        $baseSlotSettingsFile = __DIR__ . '/../BaseSlotSettings.php';
        if (file_exists($baseSlotSettingsFile)) {
            require_once $baseSlotSettingsFile;
        }
    }
}

// Set up basic autoloader and required includes
spl_autoload_register(function ($class) {
    // Handle namespace to path mapping
    $class = str_replace('\\', '/', $class);
    
    // Map to our game structure
    if (strpos($class, 'app/games/') === 0) {
        $gamePath = substr($class, 10); // Remove 'app/games/' prefix
        $parts = explode('/', $gamePath);
        
        if (count($parts) >= 2) {
            $gameName = $parts[0];
            $className = $parts[1];
            
            // Try different possible file locations
            $possibleFiles = [
                __DIR__ . '/' . $className . '.php',
                __DIR__ . '/../' . $className . '.php',
                getcwd() . '/' . $className . '.php',
                __DIR__ . '/games/' . $gameName . '/' . $className . '.php',
                __DIR__ . '/../games/' . $gameName . '/' . $className . '.php',
            ];
            
            foreach ($possibleFiles as $file) {
                if (file_exists($file)) {
                    require_once $file;
                    return;
                }
            }
        }
    }
    
    // Fallback: try including lib files
    $libFiles = [
        __DIR__ . '/lib/Log.php',
        __DIR__ . '/../lib/Log.php',
        getcwd() . '/lib/Log.php',
    ];
    
    foreach ($libFiles as $file) {
        if (file_exists($file) && strpos($class, 'Illuminate') !== false) {
            require_once $file;
            return;
        }
    }
});

// Read JSON input from stdin
$input = file_get_contents('php://stdin');
$requestData = json_decode($input, true);

if (!$requestData) {
    echo json_encode([
        'responseEvent' => 'error',
        'responseType' => 'invalid_input',
        'serverResponse' => 'Invalid JSON input'
    ]);
    exit;
}

try {
    // Extract request data
    $action = $requestData['action'] ?? 'init';
    $userId = $requestData['userId'] ?? 'test_player_123';
    $user = $requestData['user'] ?? [
        'id' => $userId,
        'balance' => 100.0,
        'email' => 'test@example.com'
    ];
    $game = $requestData['game'] ?? [
        'id' => 'CreatureFromTheBlackLagoonNET',
        'denominations' => [0.01, 0.1, 1.0],
        'bet' => '1,2,3,4,5',
        'slot_id' => 'CreatureFromTheBlackLagoonNET'
    ];
    $shop = $requestData['shop'] ?? [
        'id' => 'test_shop_123',
        'percent' => 95,
        'max_win' => 1000,
        'currency' => 'USD'
    ];
    $postData = $requestData['postData'] ?? [];
    $gameStateData = $requestData['gameStateData'] ?? [];
    
    // Determine game name from action or game data
    $gameName = $game['slot_id'] ?? $game['id'] ?? 'CreatureFromTheBlackLagoonNET';
    
    // Load the Server class
    $serverClass = 'app\\games\\' . $gameName . '\\Server';
    
    if (!class_exists($serverClass)) {
        // Try to find the Server.php file
        $serverFile = __DIR__ . '/Server.php';
        $serverFileAlt = __DIR__ . '/../Server.php';
        $serverFileGame = __DIR__ . '/games/' . $gameName . '/Server.php';
        
        if (file_exists($serverFileGame)) {
            require_once $serverFileGame;
        } elseif (file_exists($serverFile)) {
            require_once $serverFile;
        } elseif (file_exists($serverFileAlt)) {
            require_once $serverFileAlt;
        } else {
            echo json_encode([
                'responseEvent' => 'error',
                'responseType' => 'file_not_found',
                'serverResponse' => 'Server.php not found for game: ' . $gameName
            ]);
            exit;
        }
    }
    
    // Verify the class exists now
    if (!class_exists($serverClass)) {
        echo json_encode([
            'responseEvent' => 'error',
            'responseType' => 'class_not_found',
            'serverResponse' => 'Server class not found: ' . $serverClass
        ]);
        exit;
    }
    
    // Create and call the server
    $server = new $serverClass();
    
    // Call the handle method
    $response = $server->handle($action, $userId, $user, $game, $shop, $postData, $gameStateData);
    
    // The server should already echo the response
    // But if it returns a value, echo that instead
    
} catch (Exception $e) {
    $errorResponse = [
        'responseEvent' => 'error',
        'responseType' => $e->getMessage(),
        'serverResponse' => 'Internal Error',
        'errorDetails' => [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]
    ];
    
    echo json_encode($errorResponse);
}