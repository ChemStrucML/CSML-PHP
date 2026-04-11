<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model\Enum;

enum BondStereo: string
{
    case E = 'E';
    case Z = 'Z';
    case Cis = 'cis';
    case Trans = 'trans';
    case None = 'none';
}
