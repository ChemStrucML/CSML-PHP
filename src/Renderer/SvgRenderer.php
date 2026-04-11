<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Renderer;

use ChemStrucML\Csml\Config\RenderConfig;
use ChemStrucML\Csml\Model\Document;
use ChemStrucML\Csml\Model\Molecule;
use ChemStrucML\Csml\Model\Point;

final readonly class SvgRenderer
{
    private BondRenderer $bondRenderer;

    private AtomRenderer $atomRenderer;

    private RingRenderer $ringRenderer;

    private RepeatUnitRenderer $repeatUnitRenderer;

    public function __construct(
        private RenderConfig $config = new RenderConfig(),
    ) {
        $this->bondRenderer = new BondRenderer($config);
        $this->atomRenderer = new AtomRenderer($config);
        $this->ringRenderer = new RingRenderer($config);
        $this->repeatUnitRenderer = new RepeatUnitRenderer($config, $this->atomRenderer, $this->bondRenderer);
    }

    public function render(Document $document): string
    {
        if (count($document->molecules) === 1) {
            return $this->renderMolecule($document->molecules[0]);
        }

        // Multiple molecules: render each and stack them
        $svgParts = [];
        foreach ($document->molecules as $molecule) {
            $svgParts[] = $this->renderMolecule($molecule);
        }

        return implode("\n", $svgParts);
    }

    public function renderMolecule(Molecule $molecule): string
    {
        $svg = new SvgDocument();

        // Calculate bounding box from atom positions (already in SVG pixels).
        $minX = PHP_FLOAT_MAX;
        $minY = PHP_FLOAT_MAX;
        $maxX = -PHP_FLOAT_MAX;
        $maxY = -PHP_FLOAT_MAX;

        foreach ($molecule->atoms as $atom) {
            if ($atom->position === null) {
                continue;
            }
            $minX = min($minX, $atom->position->x);
            $minY = min($minY, $atom->position->y);
            $maxX = max($maxX, $atom->position->x);
            $maxY = max($maxY, $atom->position->y);
        }

        if ($minX === PHP_FLOAT_MAX) {
            // No positioned atoms
            $svg->setViewBox(0, 0, 100, 100);

            return $svg->toString();
        }

        // Add extra padding for repeat-unit brackets, chain-continuation
        // bonds and the "n" subscript, all of which extend beyond the
        // atom bounding box.
        $extraHPad      = 0.0;
        $extraBottomPad = 0.0;
        $extraTopPad    = 0.0;
        if ($molecule->repeatUnits !== []) {
            $bracketPad = $this->config->fontSize * 1.2;
            $hookWidth  = $this->config->fontSize * 0.5;
            // Continuation bonds extend up to one full bondLength from the
            // chain-end C atoms; that's larger than bracketPad alone.
            $extraHPad   = $this->config->bondLength + $hookWidth;
            $extraTopPad    = $bracketPad;
            $extraBottomPad = $bracketPad + $this->config->fontSize * 0.9;
        }

        $padding = $this->config->padding;
        $width  = max(($maxX - $minX) + ($padding + $extraHPad) * 2, 100.0);
        $height = max(
            ($maxY - $minY) + $padding * 2 + $extraTopPad + $extraBottomPad,
            100.0,
        );

        $svg->setViewBox(0, 0, $width, $height);
        $svg->setBackground($this->config->backgroundColor);

        $offsetX = $padding + $extraHPad - $minX;
        $offsetY = $padding + $extraTopPad - $minY;
        $offset = new Point($offsetX, $offsetY);

        // Translate all atom positions once into a deep-cloned molecule so
        // every renderer sees the same SVG-pixel coordinates.
        $translated = $this->createTranslatedMolecule($molecule, $offset);

        // Render bonds first (behind atoms)
        $this->renderBonds($translated, $svg);

        // Render aromatic ring circles
        $this->renderRings($translated, $svg);

        // Render atom labels
        $this->renderAtoms($translated, $svg);

        // Render repeat-unit brackets.
        foreach ($molecule->repeatUnits as $repeatUnit) {
            $this->repeatUnitRenderer->render($repeatUnit, $translated, $svg);
        }

        return $svg->toString();
    }

    /**
     * Deep-clone the molecule's atoms with positions translated into SVG
     * coordinate space. All other molecule data (bonds, rings, …) is
     * shallow-copied, which is safe because those objects never carry
     * position state.
     */
    private function createTranslatedMolecule(Molecule $molecule, Point $offset): Molecule
    {
        $translated = clone $molecule;
        $translated->atoms = [];
        foreach ($molecule->atoms as $id => $atom) {
            $cloned = clone $atom;
            if ($cloned->position !== null) {
                $cloned->position = new Point(
                    $cloned->position->x + $offset->x,
                    $cloned->position->y + $offset->y,
                );
            }
            $translated->atoms[$id] = $cloned;
        }

        return $translated;
    }

    private function renderBonds(Molecule $molecule, SvgDocument $svg): void
    {
        foreach ($molecule->bonds as $bond) {
            $fromAtom = $molecule->getAtom($bond->from);
            $toAtom = $molecule->getAtom($bond->to);
            if (!$fromAtom?->position instanceof \ChemStrucML\Csml\Model\Point) {
                continue;
            }
            if (!$toAtom?->position instanceof \ChemStrucML\Csml\Model\Point) {
                continue;
            }

            $this->bondRenderer->render(
                $bond,
                $fromAtom->position,
                $toAtom->position,
                $svg,
                $this->atomRenderer->getShorteningAmount($fromAtom, $molecule, $toAtom->position),
                $this->atomRenderer->getShorteningAmount($toAtom, $molecule, $fromAtom->position),
            );
        }
    }

    private function renderRings(Molecule $molecule, SvgDocument $svg): void
    {
        foreach ($molecule->rings as $ring) {
            $this->ringRenderer->render($ring, $molecule, $svg);
        }
    }

    private function renderAtoms(Molecule $molecule, SvgDocument $svg): void
    {
        foreach ($molecule->atoms as $atom) {
            $this->atomRenderer->render($atom, $molecule, $svg);
        }
    }
}
