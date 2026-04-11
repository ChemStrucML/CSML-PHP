<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

final readonly class Ring
{
    /**
     * @param list<string> $members Atom IDs in ring order
     */
    public function __construct(
        public string $id,
        public int $size,
        public bool $aromatic,
        public array $members,
        public ?string $name = null,
    ) {
    }
}
