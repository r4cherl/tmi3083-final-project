<?php
// Error handling: details go to a private log file,
// visitors only see a generic message.

const LOG_DIR = __DIR__ . '/../logs';
const ERROR_LOG_FILE = LOG_DIR . '/error.log';
const GENERIC_ERROR_MESSAGE = 'Something went wrong. Please try again later.';

ini_set('display_errors', '0');

function write_log(string $message): void {
    if (!is_dir(LOG_DIR)) {
        @mkdir(LOG_DIR, 0755, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    @error_log($line, 3, ERROR_LOG_FILE);   // type 3 = append to a file
}

// Warnings, notices and other normal PHP errors
set_error_handler(function (int $level, string $message, string $file = '', int $line = 0): bool {
    if (!(error_reporting() & $level)) {
        return false;
    }
    write_log("PHP error [$level]: $message in $file on line $line");
    return true;
});

// Exceptions: try/catch
set_exception_handler(function (Throwable $e): void {
    write_log('Uncaught ' . get_class($e) . ': ' . $e->getMessage()
        . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    exit(GENERIC_ERROR_MESSAGE);
});

// Fatal errors
register_shutdown_function(function (): void {
    $err = error_get_last();
    $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];
    if ($err !== null && in_array($err['type'], $fatal, true)) {
        write_log("Fatal error: {$err['message']} in {$err['file']} on line {$err['line']}");
        if (!headers_sent()) {
            http_response_code(500);
        }
        echo GENERIC_ERROR_MESSAGE;
    }
});