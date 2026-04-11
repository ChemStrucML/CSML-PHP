<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use ChemStrucML\Csml\CsmlRenderer;

$fixturesDir = __DIR__ . '/../tests/Fixtures';
$renderer = new CsmlRenderer();

$updated = 0;
$unchanged = 0;

foreach (glob($fixturesDir . '/*.csml') ?: [] as $csmlPath) {
    $svgPath = preg_replace('/\.csml$/', '.svg', $csmlPath);
    if ($svgPath === null) {
        continue;
    }

    $rendered = $renderer->renderFile($csmlPath);
    $existing = file_exists($svgPath) ? (string) file_get_contents($svgPath) : '';

    if ($rendered === $existing) {
        printf("  unchanged  %s\n", basename($csmlPath));
        $unchanged++;
        continue;
    }

    file_put_contents($svgPath, $rendered);
    printf("  updated    %s\n", basename($csmlPath));
    $updated++;
}

printf("\n%d updated, %d unchanged\n", $updated, $unchanged);
exit($updated > 0 ? 0 : 0);
