<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

use ChemStrucML\Csml\Model\Enum\Chirality;
use ChemStrucML\Csml\Model\Enum\RadicalType;

final class Atom
{
    public ?Point $position = null;

    /**
     * @param ?int $implicitH Null means "auto" (to be resolved by ImplicitHydrogenCalculator),
     *                        integer is the explicit/resolved count.
     */
    public function __construct(public readonly string $id, public readonly string $element, public readonly ?int $isotope = null, public readonly int $charge = 0, public readonly ?RadicalType $radical = null, public readonly ?Chirality $chirality = null, public readonly ?string $label = null, public ?int $implicitH = null)
    {
    }
}
