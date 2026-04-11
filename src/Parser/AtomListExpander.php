<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Parser;

use ChemStrucML\Csml\Exception\ParseException;
use ChemStrucML\Csml\Model\Atom;

final class AtomListExpander
{
    /**
     * @return list<Atom>
     */
    public function expand(string $element, string $prefix, int $from, int $to): array
    {
        if ($element === '') {
            throw new ParseException('atom-list element must not be empty');
        }
        if ($prefix === '') {
            throw new ParseException('atom-list prefix must not be empty');
        }
        if ($from < 0) {
            throw new ParseException('atom-list from must be >= 0');
        }
        if ($from > $to) {
            throw new ParseException('atom-list from must be <= to');
        }

        $atoms = [];
        for ($i = $from; $i <= $to; $i++) {
            $atoms[] = new Atom(
                id: $prefix . $i,
                element: $element,
            );
        }

        return $atoms;
    }
}
