<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Parser;

use ChemStrucML\Csml\Config\ElementData;
use ChemStrucML\Csml\Model\Enum\BondOrder;
use ChemStrucML\Csml\Model\Molecule;

final class ImplicitHydrogenCalculator
{
    public function calculate(Molecule $molecule): void
    {
        foreach ($molecule->atoms as $atom) {
            if ($atom->implicitH !== null) {
                continue;
            }

            $valence = ElementData::standardValence($atom->element);
            if ($valence === null) {
                continue;
            }

            $currentBonds = $molecule->bondCount($atom->id);

            // Connector bonds represent the linkage between repeat-unit copies.
            // They are not stored in molecule->bonds (to avoid drawing a closing
            // bond between head and tail), but they do consume a valence slot and
            // must be counted so that implicit-H is correct (e.g. NH not NH2).
            foreach ($molecule->repeatUnits as $repeatUnit) {
                foreach ($repeatUnit->connectors as $connector) {
                    if ($connector->head === $atom->id || $connector->tail === $atom->id) {
                        $currentBonds += match ($connector->bondOrder) {
                            BondOrder::Double => 2,
                            BondOrder::Triple => 3,
                            default => 1,
                        };
                    }
                }
            }

            $implicitH = max(0, $valence - $currentBonds - abs($atom->charge));
            $atom->implicitH = $implicitH;
        }
    }
}
