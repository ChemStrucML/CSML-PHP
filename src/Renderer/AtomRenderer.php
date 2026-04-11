<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Renderer;

use ChemStrucML\Csml\Config\ElementData;
use ChemStrucML\Csml\Config\RenderConfig;
use ChemStrucML\Csml\Layout\GeometryUtil;
use ChemStrucML\Csml\Model\Atom;
use ChemStrucML\Csml\Model\Molecule;
use ChemStrucML\Csml\Model\Point;

final readonly class AtomRenderer
{
    public function __construct(
        private RenderConfig $config,
    ) {
    }

    public function shouldRender(Atom $atom, ?Molecule $molecule = null): bool
    {
        if ($this->config->showAllCarbons) {
            return true;
        }

        // Always render non-carbon atoms
        if ($atom->element !== 'C') {
            return true;
        }

        // Show terminal carbons (degree 1) that carry implicit H — e.g. CH3 / H3C at
        // the ends of chains — so the label is visible in skeletal formulas.
        if ($molecule instanceof \ChemStrucML\Csml\Model\Molecule
            && $this->config->showImplicitHydrogens
            && $atom->implicitH !== null && $atom->implicitH > 0
            && count($molecule->getNeighbors($atom->id)) === 1
        ) {
            return true;
        }

        // Render carbon if it has special properties
        return $atom->charge !== 0
            || $atom->isotope !== null
            || $atom->label !== null
            || $atom->radical instanceof \ChemStrucML\Csml\Model\Enum\RadicalType;
    }

    public function render(Atom $atom, Molecule $molecule, SvgDocument $svg): void
    {
        if (!$atom->position instanceof \ChemStrucML\Csml\Model\Point) {
            return;
        }

        if (! $this->shouldRender($atom, $molecule)) {
            return;
        }

        $pos = $atom->position;

        // Determine label text
        $label = $atom->label ?? $atom->element;
        $implicitH = $atom->implicitH ?? 0;

        // Determine H placement direction based on bond angles
        $hOnLeft = $this->shouldPlaceHOnLeft($atom, $molecule);

        // Calculate text width (used for bond shortening via shouldRender)
        $textWidth = $this->estimateTextWidth($label, $implicitH, $atom->charge);

        // Determine color
        $color = $this->config->useColoredAtoms
            ? ElementData::color($atom->element)
            : $this->config->defaultBondColor;

        // Build the atom label with implicit H and charge
        $textEl = $svg->text('', $pos->x, $pos->y, [
            'text-anchor' => 'middle',
            'dominant-baseline' => 'central',
            'font-family' => $this->config->fontFamily,
            'font-size' => sprintf('%.1f', $this->config->fontSize),
            'fill' => $color,
        ]);

        if ($hOnLeft && $implicitH > 0 && $this->config->showImplicitHydrogens) {
            $this->addHydrogenLabel($textEl, $implicitH, $svg);
        }

        $svg->tspan($label, $textEl);

        if (! $hOnLeft && $implicitH > 0 && $this->config->showImplicitHydrogens) {
            $this->addHydrogenLabel($textEl, $implicitH, $svg);
        }

        // Charge superscript
        if ($atom->charge !== 0) {
            $chargeStr = match (true) {
                $atom->charge === 1 => '+',
                $atom->charge === -1 => '-',
                $atom->charge > 0 => $atom->charge . '+',
                default => abs($atom->charge) . '-',
            };
            $svg->tspan($chargeStr, $textEl, [
                'dy' => sprintf('%.1f', -$this->config->fontSize * 0.3),
                'font-size' => sprintf('%.1f', $this->config->fontSize * 0.7),
            ]);
        }

        // Isotope (mass number) as superscript before element
        if ($atom->isotope !== null) {
            // Isotope is rendered as a separate text element positioned before the main label
            $svg->text((string) $atom->isotope, $pos->x - $textWidth / 2 - 4, $pos->y - $this->config->fontSize * 0.3, [
                'text-anchor' => 'end',
                'dominant-baseline' => 'central',
                'font-family' => $this->config->fontFamily,
                'font-size' => sprintf('%.1f', $this->config->fontSize * 0.7),
                'fill' => $color,
            ]);
        }
    }

    private function addHydrogenLabel(\DOMElement $textEl, int $count, SvgDocument $svg): void
    {
        $svg->tspan('H', $textEl);

        if ($count > 1) {
            $svg->tspan((string) $count, $textEl, [
                'dy' => sprintf('%.1f', $this->config->fontSize * 0.25),
                'font-size' => sprintf('%.1f', $this->config->fontSize * 0.7),
            ]);
            // Reset baseline
            $svg->tspan('', $textEl, [
                'dy' => sprintf('%.1f', -$this->config->fontSize * 0.25),
            ]);
        }
    }

    private function shouldPlaceHOnLeft(Atom $atom, Molecule $molecule): bool
    {
        if (!$atom->position instanceof \ChemStrucML\Csml\Model\Point) {
            return false;
        }

        $neighbors = $molecule->getNeighbors($atom->id);
        $rightCount = 0;
        $leftCount = 0;

        foreach ($neighbors as $neighborId) {
            $neighbor = $molecule->getAtom($neighborId);
            if (!$neighbor?->position instanceof \ChemStrucML\Csml\Model\Point) {
                continue;
            }

            $angle = GeometryUtil::angleBetween($atom->position, $neighbor->position);
            if (cos($angle) > 0) {
                $rightCount++;
            } else {
                $leftCount++;
            }
        }

        // Place H on the side with fewer bonds
        return $rightCount > $leftCount;
    }

    /**
     * Returns how many SVG pixels the bond should be shortened at this atom's end.
     * Zero if the atom is not labeled (carbon in skeletal mode).
     *
     * When $otherEnd is supplied the shortening is the distance along the bond
     * direction at which the bond line exits the label's axis-aligned bounding
     * box plus a small gap. This trims the bond cleanly at the label on every
     * bond angle without needing a background halo.
     */
    public function getShorteningAmount(
        Atom $atom,
        ?Molecule $molecule = null,
        ?Point $otherEnd = null,
    ): float {
        if (! $this->shouldRender($atom, $molecule)) {
            return 0.0;
        }

        $label    = $atom->label ?? $atom->element;
        $implicitH = $atom->implicitH ?? 0;
        $textWidth = $this->estimateTextWidth($label, $implicitH, $atom->charge);
        $gap       = 3.0;

        if (! $otherEnd instanceof Point || ! $atom->position instanceof Point) {
            return $textWidth / 2.0 + $gap;
        }

        $dx = $otherEnd->x - $atom->position->x;
        $dy = $otherEnd->y - $atom->position->y;
        $dist = sqrt($dx * $dx + $dy * $dy);
        if ($dist < 1e-10) {
            return 0.0;
        }

        $udx = abs($dx / $dist);
        $udy = abs($dy / $dist);

        $halfW = $textWidth / 2.0;
        $halfH = $this->config->fontSize / 2.0;

        $tExit = PHP_FLOAT_MAX;
        if ($udx > 1e-10) {
            $tExit = min($tExit, $halfW / $udx);
        }
        if ($udy > 1e-10) {
            $tExit = min($tExit, $halfH / $udy);
        }

        return $tExit + $gap;
    }

    private function estimateTextWidth(string $label, int $implicitH, int $charge): float
    {
        $charWidth = $this->config->fontSize * 0.6;
        $width = strlen($label) * $charWidth;

        if ($implicitH > 0 && $this->config->showImplicitHydrogens) {
            $width += $charWidth; // "H"
            if ($implicitH > 1) {
                $width += $charWidth * 0.5; // subscript number
            }
        }

        if ($charge !== 0) {
            $width += $charWidth * 0.5;
        }

        return $width;
    }
}
