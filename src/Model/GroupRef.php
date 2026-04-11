<?php

declare(strict_types=1);

namespace ChemStrucML\Csml\Model;

final readonly class GroupRef
{
    /**
     * @param list<Attachment> $attachments
     */
    public function __construct(
        public string $ref,
        public string $id,
        public array $attachments = [],
    ) {
    }
}
