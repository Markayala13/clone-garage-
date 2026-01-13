<?php
// Prevent direct access
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    die('No direct access allowed');
}

// Function to load environment variables from .env file
function loadEnv($path) {
    if (!file_exists($path)) {
        // In production, you might want to log this error
        return false;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            
            // Remove quotes if present
            if (preg_match('/^"(.*)"$/', $value, $matches)) {
                $value = $matches[1];
            } elseif (preg_match("/^'(.*)'$/", $value, $matches)) {
                $value = $matches[1];
            }

            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv(sprintf('%s=%s', $name, $value));
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
    return true;
}

// Load .env file
loadEnv(__DIR__ . '/.env');

// Function to get API key safely
function getApiKey() {
    $key = getenv('OPENAI_API_KEY');
    if (!$key && isset($_ENV['OPENAI_API_KEY'])) {
        $key = $_ENV['OPENAI_API_KEY'];
    }
    return $key;
}
?>