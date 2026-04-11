<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Parser;

use ChemStrucML\Csml\Exception\ParseException;
use ChemStrucML\Csml\Model\Atom;
use ChemStrucML\Csml\Model\Bond;
use ChemStrucML\Csml\Model\GroupRef;
use ChemStrucML\Csml\Model\Molecule;

final class GroupResolver
{
    public function resolve(GroupRef $groupRef, Molecule $molecule): void
    {
        $group = $molecule->groups[$groupRef->ref] ?? null;
        if ($group === null) {
            throw new ParseException(sprintf('Group "%s" not found', $groupRef->ref));
        }

        foreach ($group->atoms as $atom) {
            $scopedId = $groupRef->id . '.' . $atom->id;
            $molecule->addAtom(new Atom(
                id: $scopedId,
                element: $atom->element,
                isotope: $atom->isotope,
                charge: $atom->charge,
                radical: $atom->radical,
                chirality: $atom->chirality,
                label: $atom->label,
                implicitH: $atom->implicitH,
            ));
        }

        foreach ($group->bonds as $bond) {
            $molecule->addBond(new Bond(
                from: $groupRef->id . '.' . $bond->from,
                to: $groupRef->id . '.' . $bond->to,
                order: $bond->order,
                stereo: $bond->stereo,
                display: $bond->display,
            ));
        }

        foreach ($groupRef->attachments as $attachment) {
            $molecule->addBond(new Bond(
                from: $groupRef->id . '.' . $attachment->anchor,
                to: $attachment->to,
                order: $attachment->bondOrder,
            ));
        }
    }
}
