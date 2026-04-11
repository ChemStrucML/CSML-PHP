<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Parser;

use ChemStrucML\Csml\Exception\ParseException;
use ChemStrucML\Csml\Model\Anchor;
use ChemStrucML\Csml\Model\Attachment;
use ChemStrucML\Csml\Model\Atom;
use ChemStrucML\Csml\Model\Bond;
use ChemStrucML\Csml\Model\Branch;
use ChemStrucML\Csml\Model\Cap;
use ChemStrucML\Csml\Model\Connector;
use ChemStrucML\Csml\Model\Copolymer;
use ChemStrucML\Csml\Model\Document;
use ChemStrucML\Csml\Model\Enum\BondDisplay;
use ChemStrucML\Csml\Model\Enum\BondOrder;
use ChemStrucML\Csml\Model\Enum\BondStereo;
use ChemStrucML\Csml\Model\Enum\Chirality;
use ChemStrucML\Csml\Model\Enum\CopolymerPattern;
use ChemStrucML\Csml\Model\Enum\EndGroupType;
use ChemStrucML\Csml\Model\Enum\RadicalType;
use ChemStrucML\Csml\Model\FusedRing;
use ChemStrucML\Csml\Model\Group;
use ChemStrucML\Csml\Model\GroupRef;
use ChemStrucML\Csml\Model\Meta;
use ChemStrucML\Csml\Model\Molecule;
use ChemStrucML\Csml\Model\Point;
use ChemStrucML\Csml\Model\RepeatUnit;
use ChemStrucML\Csml\Model\Ring;

final readonly class XmlParser
{
    private AtomListExpander $atomListExpander;

    private BondChainExpander $bondChainExpander;

    private RingBondInferrer $ringBondInferrer;

    private GroupResolver $groupResolver;

    private ImplicitHydrogenCalculator $implicitHCalculator;

    public function __construct()
    {
        $this->atomListExpander = new AtomListExpander();
        $this->bondChainExpander = new BondChainExpander();
        $this->ringBondInferrer = new RingBondInferrer();
        $this->groupResolver = new GroupResolver();
        $this->implicitHCalculator = new ImplicitHydrogenCalculator();
    }

    public function parseFile(string $path): Document
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new ParseException(sprintf('Cannot read file: %s', $path));
        }

        return $this->parseString($content);
    }

    public function parseString(string $xml): Document
    {
        libxml_use_internal_errors(true);
        $root = simplexml_load_string($xml, options: LIBXML_NONET);

        if ($root === false) {
            $errors = libxml_get_errors();
            libxml_clear_errors();
            $message = $errors !== [] ? $errors[0]->message : 'Invalid XML';
            throw new ParseException('XML parse error: ' . trim($message));
        }

        if ($root->getName() !== 'csml') {
            throw new ParseException('Root element must be <csml>');
        }

        $version = (string) ($root['version'] ?? '0.1');
        $meta = property_exists($root, 'meta') && $root->meta !== null ? $this->parseMeta($root->meta) : null;

        $molecules = [];
        foreach ($root->molecule as $molXml) {
            $molecules[] = $this->parseMolecule($molXml);
        }

        return new Document($version, $meta, $molecules);
    }

    private function parseMeta(\SimpleXMLElement $xml): Meta
    {
        return new Meta(
            author: property_exists($xml, 'author') && $xml->author !== null ? (string) $xml->author : null,
            created: property_exists($xml, 'created') && $xml->created !== null ? (string) $xml->created : null,
            description: property_exists($xml, 'description') && $xml->description !== null ? (string) $xml->description : null,
            source: property_exists($xml, 'source') && $xml->source !== null ? (string) $xml->source : null,
        );
    }

    private function parseMolecule(\SimpleXMLElement $xml): Molecule
    {
        $molecule = new Molecule(
            id: (string) $xml['id'],
            name: isset($xml['name']) ? (string) $xml['name'] : null,
        );

        $this->parseAtoms($xml, $molecule);
        $this->parseAtomLists($xml, $molecule);
        $this->parseBonds($xml, $molecule);
        $this->parseBondChains($xml, $molecule);
        $this->parseGroups($xml, $molecule);
        $this->parseRings($xml, $molecule);
        $this->parseFusedRings($xml, $molecule);
        $this->parseGroupRefs($xml, $molecule);
        $this->parseRepeatUnits($xml, $molecule);
        $this->parseBranches($xml, $molecule);
        $this->parseCopolymers($xml, $molecule);
        $this->parseCoordinates($xml, $molecule);
        $this->implicitHCalculator->calculate($molecule);

        return $molecule;
    }

    private function parseAtoms(\SimpleXMLElement $xml, Molecule $molecule): void
    {
        foreach ($xml->atom as $atomXml) {
            $molecule->addAtom($this->parseAtom($atomXml));
        }
    }

    private function parseAtom(\SimpleXMLElement $xml): Atom
    {
        $implicitH = isset($xml['implicit-h']) && (string) $xml['implicit-h'] !== 'auto'
            ? (int) (string) $xml['implicit-h']
            : null;

        return new Atom(
            id: (string) $xml['id'],
            element: (string) $xml['element'],
            isotope: isset($xml['isotope']) ? (int) (string) $xml['isotope'] : null,
            charge: isset($xml['charge']) ? (int) (string) $xml['charge'] : 0,
            radical: isset($xml['radical']) ? RadicalType::from((string) $xml['radical']) : null,
            chirality: isset($xml['chirality']) ? Chirality::from((string) $xml['chirality']) : null,
            label: isset($xml['label']) ? (string) $xml['label'] : null,
            implicitH: $implicitH,
        );
    }

    private function parseAtomLists(\SimpleXMLElement $xml, Molecule $molecule): void
    {
        foreach ($this->children($xml, 'atom-list') as $listXml) {
            foreach ($this->expandAtomList($listXml) as $atom) {
                $molecule->addAtom($atom);
            }
        }
    }

    /**
     * @return list<Atom>
     */
    private function expandAtomList(\SimpleXMLElement $listXml): array
    {
        foreach (['element', 'prefix', 'from', 'to'] as $required) {
            if (! isset($listXml[$required])) {
                throw new ParseException(sprintf('atom-list requires %s attribute', $required));
            }
        }

        return $this->atomListExpander->expand(
            element: (string) $listXml['element'],
            prefix: (string) $listXml['prefix'],
            from: (int) (string) $listXml['from'],
            to: (int) (string) $listXml['to'],
        );
    }

    private function parseBonds(\SimpleXMLElement $xml, Molecule $molecule): void
    {
        foreach ($xml->bond as $bondXml) {
            $molecule->addBond($this->parseBond($bondXml));
        }
    }

    private function parseBond(\SimpleXMLElement $xml): Bond
    {
        return new Bond(
            from: (string) $xml['from'],
            to: (string) $xml['to'],
            order: BondOrder::from((string) $xml['order']),
            stereo: isset($xml['stereo']) ? BondStereo::from((string) $xml['stereo']) : null,
            display: isset($xml['display']) ? BondDisplay::from((string) $xml['display']) : null,
            id: isset($xml['id']) ? (string) $xml['id'] : null,
        );
    }

    private function parseBondChains(\SimpleXMLElement $xml, Molecule $molecule): void
    {
        foreach ($this->children($xml, 'bond-chain') as $chainXml) {
            $bonds = $this->bondChainExpander->expand(
                atomList: (string) $chainXml['atoms'],
                order: BondOrder::from((string) $chainXml['order']),
            );
            foreach ($bonds as $bond) {
                $molecule->addBond($bond);
            }
        }
    }

    private function parseRings(\SimpleXMLElement $xml, Molecule $molecule): void
    {
        foreach ($xml->ring as $ringXml) {
            $ring = $this->parseRing($ringXml);
            $molecule->addRing($ring);

            $inferredBonds = $this->ringBondInferrer->inferBonds($ring, $molecule->bonds);
            foreach ($inferredBonds as $bond) {
                $molecule->addBond($bond);
            }
        }
    }

    private function parseRing(\SimpleXMLElement $xml): Ring
    {
        $members = [];
        foreach ($xml->member as $memberXml) {
            $members[] = (string) $memberXml['atom'];
        }

        $size = count($members);
        if (isset($xml['size'])) {
            $declared = (int) (string) $xml['size'];
            if ($declared !== $size) {
                throw new ParseException(sprintf(
                    'ring %s size attribute (%d) does not match member count (%d)',
                    (string) $xml['id'],
                    $declared,
                    $size,
                ));
            }
        }

        return new Ring(
            id: (string) $xml['id'],
            size: $size,
            aromatic: ((string) ($xml['aromatic'] ?? 'false')) === 'true',
            members: $members,
            name: isset($xml['name']) ? (string) $xml['name'] : null,
        );
    }

    private function parseFusedRings(\SimpleXMLElement $xml, Molecule $molecule): void
    {
        foreach ($this->children($xml, 'fused-ring') as $fusedXml) {
            $molecule->addFusedRing(new FusedRing(
                ringIds: preg_split('/\s+/', trim((string) $fusedXml['rings'])) ?: [],
                sharedAtoms: preg_split('/\s+/', trim((string) $fusedXml['shared-atoms'])) ?: [],
            ));
        }
    }

    private function parseGroups(\SimpleXMLElement $xml, Molecule $molecule): void
    {
        foreach ($xml->group as $groupXml) {
            $graph = $this->parseAtomGraph($groupXml);
            $atoms = $graph['atoms'];
            $bonds = $graph['bonds'];

            $anchors = [];
            foreach ($groupXml->anchor as $anchorXml) {
                $anchors[] = new Anchor(
                    atom: (string) $anchorXml['atom'],
                    role: isset($anchorXml['role']) ? (string) $anchorXml['role'] : null,
                );
            }

            $molecule->addGroup(new Group(
                id: (string) $groupXml['id'],
                atoms: $atoms,
                bonds: $bonds,
                anchors: $anchors,
                name: isset($groupXml['name']) ? (string) $groupXml['name'] : null,
            ));
        }
    }

    private function parseGroupRefs(\SimpleXMLElement $xml, Molecule $molecule): void
    {
        foreach ($this->children($xml, 'group-ref') as $refXml) {
            $groupRef = $this->parseGroupRef($refXml);
            $molecule->addGroupRef($groupRef);
            $this->groupResolver->resolve($groupRef, $molecule);
        }
    }

    private function parseGroupRef(\SimpleXMLElement $xml): GroupRef
    {
        $attachments = [];
        foreach ($xml->attach as $attachXml) {
            $attachments[] = new Attachment(
                anchor: (string) $attachXml['anchor'],
                to: (string) $attachXml['to'],
                bondOrder: isset($attachXml['bond-order'])
                    ? BondOrder::from((string) $attachXml['bond-order'])
                    : BondOrder::Single,
            );
        }

        return new GroupRef(
            ref: (string) $xml['ref'],
            id: (string) ($xml['id'] ?? (string) $xml['ref']),
            attachments: $attachments,
        );
    }

    private function parseRepeatUnits(\SimpleXMLElement $xml, Molecule $molecule): void
    {
        foreach ($xml->repeat as $repeatXml) {
            $graph = $this->parseAtomGraph($repeatXml);
            $atoms = $graph['atoms'];
            $bonds = $graph['bonds'];

            $rings = [];
            foreach ($repeatXml->ring as $ringXml) {
                $ring = $this->parseRing($ringXml);
                $rings[] = $ring;
                $inferredBonds = $this->ringBondInferrer->inferBonds($ring, $bonds);
                $bonds = [...$bonds, ...$inferredBonds];
            }

            $connectors = [];
            foreach ($repeatXml->connector as $connXml) {
                $connectors[] = new Connector(
                    head: (string) $connXml['head'],
                    tail: (string) $connXml['tail'],
                    bondOrder: isset($connXml['bond-order'])
                        ? BondOrder::from((string) $connXml['bond-order'])
                        : BondOrder::Single,
                );
            }

            $caps = [];
            foreach ($repeatXml->cap as $capXml) {
                $capAtoms = [];
                foreach ($capXml->atom as $atomXml) {
                    $capAtoms[] = $this->parseAtom($atomXml);
                }
                $capBonds = [];
                foreach ($capXml->bond as $bondXml) {
                    $capBonds[] = $this->parseBond($bondXml);
                }
                $caps[] = new Cap(
                    position: (string) $capXml['position'],
                    atoms: $capAtoms,
                    bonds: $capBonds,
                );
            }

            // Add repeat unit atoms and bonds to molecule for layout
            foreach ($atoms as $atom) {
                $molecule->addAtom($atom);
            }
            foreach ($bonds as $bond) {
                $molecule->addBond($bond);
            }

            $molecule->addRepeatUnit(new RepeatUnit(
                id: (string) $repeatXml['id'],
                n: (string) $repeatXml['n'],
                endGroups: isset($repeatXml['end-groups'])
                    ? EndGroupType::from((string) $repeatXml['end-groups'])
                    : EndGroupType::Open,
                atoms: $atoms,
                bonds: $bonds,
                rings: $rings,
                connectors: $connectors,
                caps: $caps,
                label: isset($repeatXml['label']) ? (string) $repeatXml['label'] : null,
            ));
        }
    }

    private function parseBranches(\SimpleXMLElement $xml, Molecule $molecule): void
    {
        foreach ($xml->branch as $branchXml) {
            $atoms = [];
            foreach ($branchXml->atom as $atomXml) {
                $atom = $this->parseAtom($atomXml);
                $atoms[$atom->id] = $atom;
                $molecule->addAtom($atom);
            }

            $bonds = [];
            foreach ($branchXml->bond as $bondXml) {
                $bond = $this->parseBond($bondXml);
                $bonds[] = $bond;
                $molecule->addBond($bond);
            }

            $molecule->addBranch(new Branch(
                from: (string) $branchXml['from'],
                atoms: $atoms,
                bonds: $bonds,
            ));
        }
    }

    private function parseCopolymers(\SimpleXMLElement $xml, Molecule $molecule): void
    {
        foreach ($xml->copolymer as $coXml) {
            $unitRefs = [];
            foreach ($coXml->unit as $unitXml) {
                $unitRefs[] = (string) $unitXml['ref'];
            }

            $molecule->addCopolymer(new Copolymer(
                pattern: CopolymerPattern::from((string) $coXml['pattern']),
                unitRefs: $unitRefs,
                ratio: isset($coXml['ratio']) ? (string) $coXml['ratio'] : null,
            ));
        }
    }

    private function parseCoordinates(\SimpleXMLElement $xml, Molecule $molecule): void
    {
        foreach ($xml->coordinates as $coordsXml) {
            foreach ($coordsXml->point as $pointXml) {
                $atomId = (string) $pointXml['atom'];
                $atom = $molecule->getAtom($atomId);
                if ($atom instanceof \ChemStrucML\Csml\Model\Atom) {
                    $atom->position = new Point(
                        x: (float) (string) $pointXml['x'],
                        y: (float) (string) $pointXml['y'],
                    );
                }
            }
        }
    }

    /**
     * Typed accessor for hyphenated child element names. PHPStan's
     * SimpleXMLElement stubs (on older 2.x releases pinned by
     * --prefer-lowest) widen `$xml->{$name}` to `mixed`, so go through
     * this helper whenever the element name can't be written as a
     * PHP identifier.
     */
    private function children(\SimpleXMLElement $xml, string $name): \SimpleXMLElement
    {
        /** @var \SimpleXMLElement $children */
        $children = $xml->{$name};

        return $children;
    }

    /**
     * @return array{atoms: array<string, Atom>, bonds: list<Bond>}
     */
    private function parseAtomGraph(\SimpleXMLElement $xml): array
    {
        $atoms = [];
        foreach ($xml->atom as $atomXml) {
            $atom = $this->parseAtom($atomXml);
            $atoms[$atom->id] = $atom;
        }

        foreach ($this->children($xml, 'atom-list') as $listXml) {
            foreach ($this->expandAtomList($listXml) as $atom) {
                $atoms[$atom->id] = $atom;
            }
        }

        $bonds = [];
        foreach ($xml->bond as $bondXml) {
            $bonds[] = $this->parseBond($bondXml);
        }

        foreach ($this->children($xml, 'bond-chain') as $chainXml) {
            $chainBonds = $this->bondChainExpander->expand(
                atomList: (string) $chainXml['atoms'],
                order: BondOrder::from((string) $chainXml['order']),
            );
            $bonds = [...$bonds, ...$chainBonds];
        }

        return ['atoms' => $atoms, 'bonds' => $bonds];
    }
}
