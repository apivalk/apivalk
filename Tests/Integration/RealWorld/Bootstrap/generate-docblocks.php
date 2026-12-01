<?php

declare(strict_types=1);

// Regenerates the docblocks and shapes of the RealWorld fixtures. CI runs it and fails when the committed
// files differ, so the fixtures always show what the current DocBlockGenerator writes.

use apivalk\apivalk\Documentation\DocBlock\DocBlockGenerator;

require __DIR__ . '/../../../../vendor/autoload.php';

new DocBlockGenerator()->run(\dirname(__DIR__), 'Tests\\Integration\\RealWorld');
