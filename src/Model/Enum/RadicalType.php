<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model\Enum;

enum RadicalType: string
{
    case Singlet = 'singlet';
    case Doublet = 'doublet';
    case Triplet = 'triplet';
}
