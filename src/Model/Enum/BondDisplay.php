<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model\Enum;

enum BondDisplay: string
{
    case Solid = 'solid';
    case Dashed = 'dashed';
    case Wedge = 'wedge';
    case Hatch = 'hatch';
}
