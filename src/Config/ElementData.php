<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Config;

final class ElementData
{
    /** CPK coloring scheme */
    private const array COLORS = [
        'H' => '#AAAAAA',
        'C' => '#000000',
        'N' => '#0000FF',
        'O' => '#FF0000',
        'F' => '#00CC00',
        'Cl' => '#00CC00',
        'Br' => '#8B0000',
        'I' => '#940094',
        'S' => '#CCCC00',
        'P' => '#FF8000',
        'B' => '#FFB5B5',
        'Si' => '#DAA520',
        'Fe' => '#E06633',
        'Cu' => '#C88033',
        'Zn' => '#7D80B0',
        'Na' => '#AB5CF2',
        'K' => '#8F40D4',
        'Ca' => '#3DFF00',
        'Mg' => '#8AFF00',
        'Al' => '#BFA6A6',
        'Li' => '#CC80FF',
        'Se' => '#FFA100',
        'Te' => '#D47A00',
        'As' => '#BD80E3',
        'Ge' => '#668F8F',
        'Sn' => '#668080',
        'Pb' => '#575961',
    ];

    /** Standard valences for common elements */
    private const array VALENCES = [
        'H' => 1,
        'B' => 3,
        'C' => 4,
        'N' => 3,
        'O' => 2,
        'F' => 1,
        'Si' => 4,
        'P' => 3,
        'S' => 2,
        'Cl' => 1,
        'Br' => 1,
        'I' => 1,
        'Se' => 2,
        'Te' => 2,
        'As' => 3,
        'Ge' => 4,
        'Sn' => 4,
        'Pb' => 4,
        'Al' => 3,
    ];

    /** All valid element symbols */
    private const array ELEMENTS = [
        'H', 'He', 'Li', 'Be', 'B', 'C', 'N', 'O', 'F', 'Ne',
        'Na', 'Mg', 'Al', 'Si', 'P', 'S', 'Cl', 'Ar',
        'K', 'Ca', 'Sc', 'Ti', 'V', 'Cr', 'Mn', 'Fe', 'Co', 'Ni', 'Cu', 'Zn',
        'Ga', 'Ge', 'As', 'Se', 'Br', 'Kr',
        'Rb', 'Sr', 'Y', 'Zr', 'Nb', 'Mo', 'Tc', 'Ru', 'Rh', 'Pd', 'Ag', 'Cd',
        'In', 'Sn', 'Sb', 'Te', 'I', 'Xe',
        'Cs', 'Ba', 'La', 'Ce', 'Pr', 'Nd', 'Pm', 'Sm', 'Eu', 'Gd', 'Tb', 'Dy',
        'Ho', 'Er', 'Tm', 'Yb', 'Lu', 'Hf', 'Ta', 'W', 'Re', 'Os', 'Ir', 'Pt',
        'Au', 'Hg', 'Tl', 'Pb', 'Bi', 'Po', 'At', 'Rn',
        'Fr', 'Ra', 'Ac', 'Th', 'Pa', 'U', 'Np', 'Pu', 'Am', 'Cm', 'Bk', 'Cf',
        'Es', 'Fm', 'Md', 'No', 'Lr', 'Rf', 'Db', 'Sg', 'Bh', 'Hs', 'Mt', 'Ds',
        'Rg', 'Cn', 'Nh', 'Fl', 'Mc', 'Lv', 'Ts', 'Og',
    ];

    public static function color(string $element): string
    {
        return self::COLORS[$element] ?? '#808080';
    }

    public static function standardValence(string $element): ?int
    {
        return self::VALENCES[$element] ?? null;
    }

    public static function isValid(string $element): bool
    {
        return in_array($element, self::ELEMENTS, true);
    }
}
