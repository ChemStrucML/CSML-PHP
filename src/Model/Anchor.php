<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

final readonly class Anchor
{
    public function __construct(
        public string $atom,
        public ?string $role = null,
    ) {
    }
}
