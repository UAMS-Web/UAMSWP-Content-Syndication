<?php

declare(strict_types=1);

// Temporary probe for the skip-baseline check; removed in the next commit.
test('skip-baseline probe', function (): void {
    expect(true)->toBeTrue();
})->skip('Probe for the skip-baseline check.');
