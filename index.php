<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use TelcoDetect\Detector;
use TelcoDetect\UnknownNetworkException;

$detector = new Detector();

// ── Basic detection ───────────────────────────────────────────────────────────

$numbers = [
    '08031234567',       // MTN  (local format)
    '+2348051234567',    // Glo  (international format)
    '2348021234567',     // Airtel (234 prefix, no +)
    '08091234567',       // 9mobile
    '08041234567',       // Ntel
    '00000000000',       // Unknown — will be caught
];

foreach ($numbers as $number) {
    $result = $detector->tryDetect($number);

    if ($result) {
        echo "✓ {$result->original} → {$result->network->name} (prefix: {$result->prefix})" . PHP_EOL;
    } else {
        echo "✗ {$number} → Unknown network" . PHP_EOL;
    }
}

echo PHP_EOL;

// ── detect() throws on unknown numbers ───────────────────────────────────────

try {
    $result = $detector->detect('07001234567');
    echo "Network: {$result->network->name}" . PHP_EOL;
} catch (UnknownNetworkException $e) {
    echo "Caught: " . $e->getMessage() . PHP_EOL;
}


