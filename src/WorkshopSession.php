<?php

declare(strict_types=1);

namespace WorkshopPacket;

final class WorkshopSession
{
    public function __construct(
        public string $sessionCode,
        public string $title,
        public string $sessionDate,
        public string $startTime,
        public int $durationMinutes,
        public string $facilitator,
        public string $neighborhood,
        public string $venue,
        public string $materials,
        public string $setupNotes,
        public string $activityOutline,
        public ?string $accessibilityNotes
    ) {
    }
}
