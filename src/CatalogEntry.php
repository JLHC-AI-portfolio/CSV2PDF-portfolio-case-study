<?php

declare(strict_types=1);

namespace ClubCatalog;

final class CatalogEntry
{
    public function __construct(
        public string $title,
        public string $category,
        public string $playerCount,
        public string $ageGuidance,
        public string $playTime,
        public string $shortDescription,
        public ?string $imageReference,
        public string $shelfZone
    ) {
    }
}
