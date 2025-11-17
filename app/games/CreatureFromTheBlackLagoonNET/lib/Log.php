<?php
// Check if the class already exists to avoid redeclaration errors
namespace support;

if (!class_exists('support\Log')) {

    // Define the namespace structure to match the 'use' statements in your game files.

    class Log
    {
        /**
         * Write an info message to the log.
         *
         * @param string $message
         * @param array $context
         * @return void
         */
        public static function info($message, array $context = [])
        {
            try {
                // This path is relative to this file (Log.php).
                // It will place 'php_debug.log' in your 'stripper' root folder.
                // Make sure this path is writable by your server!
                $logFile = __DIR__ . '/../../php_debug.log';

                $date = date('Y-m-d H:i:s');
                $logMessage = "[$date] INFO: " . (string)$message;

                if (!empty($context)) {
                    // Convert context array to a JSON string
                    $logMessage .= " " . json_encode($context);
                }

                $logMessage .= "\n";

                // Append the message to the log file, creating it if it doesn't exist.
                file_put_contents($logFile, $logMessage, FILE_APPEND);
            } catch (\Exception $e) {
                // Failsafe: Don't crash the game server if logging fails
                // (e.g., file permissions)
            }
        }

        /**
         * Write an error message to the log.
         *
         * @param string $message
         * @param array $context
         * @return void
         */
        public static function error($message, array $context = [])
        {
            try {
                $logFile = __DIR__ . '/../../php_debug.log'; // Same log file
                $date = date('Y-m-d H:i:s');
                $logMessage = "[$date] ERROR: " . (string)$message;

                if (!empty($context)) {
                    $logMessage .= " " . json_encode($context);
                }

                $logMessage .= "\n";

                file_put_contents($logFile, $logMessage, FILE_APPEND);
            } catch (\Exception $e) {
                // Failsafe
            }
        }

        // Add other methods like debug(), warning(), etc. if your code uses them.
    }
}
