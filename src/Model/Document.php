<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

final readonly class Document
{
    /**
     * @param list<Molecule> $molecules
     */
    public function __construct(
        public string $version,
        public ?Meta $meta,
        public array $molecules,
    ) {
    }
}
