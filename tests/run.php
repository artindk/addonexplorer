<?php
declare(strict_types=1);
require __DIR__ . '/../config.php';
require __DIR__ . '/../includes/functions.php';

$validItem = [
    'addonId' => 'sample', 'channel' => 'stable', 'displayName' => 'Voorbeeld',
    'minNVDAVersion' => ['major' => 2024, 'minor' => 1, 'patch' => 0],
    'lastTestedVersion' => ['major' => 2026, 'minor' => 2, 'patch' => 0],
];
$checks = [
    'accepts valid endpoint item' => validPayload(json_encode([$validItem]), 'stable') !== null,
    'rejects endpoint channel mismatch' => validPayload(json_encode([$validItem]), 'beta') === null,
    'rejects missing required channel' => validPayload(json_encode([array_diff_key($validItem, ['channel' => true])]), 'stable') === null,
    'rejects invalid structural field type' => validPayload(json_encode([array_merge($validItem, ['displayName' => 12])]), 'stable') === null,
    'allows missing optional metadata' => validPayload(json_encode([['addonId' => 'minimal', 'channel' => 'stable']]), 'stable') !== null,
    'rejects incomplete tested version in payload' => validPayload(json_encode([array_merge($validItem, ['lastTestedVersion' => ['major' => 2026, 'minor' => 2]])]), 'stable') === null,
    'requires complete valid tested version for compatibility' => compatibleThrough(['major' => 2026, 'minor' => 2]) === 'Onbekend',
    'shows annual compatibility boundary' => compatibleThrough(['major' => 2026, 'minor' => 2, 'patch' => 0]) === 'NVDA 2026.x',
    'omits trailing zero in minimum NVDA version' => versionString(['major' => 2024, 'minor' => 1, 'patch' => 0], true) === '2024.1',
    'preserves nonzero patch in minimum NVDA version' => versionString(['major' => 2024, 'minor' => 1, 'patch' => 2], true) === '2024.1.2',
    'preserves nonzero patch in last tested version' => versionString(['major' => 2026, 'minor' => 3, 'patch' => 1], true) === '2026.3.1',
];
$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' ' . $label . PHP_EOL;
    if (!$passed) $failed++;
}
exit($failed === 0 ? 0 : 1);
