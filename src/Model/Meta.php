<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

final readonly class Meta
{
    public function __construct(
        public ?string $author = null,
        public ?string $created = null,
        public ?string $description = null,
        public ?string $source = null,
    ) {
    }
}
