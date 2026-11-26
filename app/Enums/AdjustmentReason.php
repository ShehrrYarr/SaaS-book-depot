<?php

namespace App\Enums;

/**
 * Why stock was adjusted by hand. Damaged, lost and outdated stock are
 * write-offs: their cost shows as a loss in the reports (Phase 5).
 */
enum AdjustmentReason: string
{
    case Opening = 'opening';
    case Found = 'found';
    case Damaged = 'damaged';
    case Lost = 'lost';
    case Outdated = 'outdated';
    case InternalUse = 'internal_use';
    case Correction = 'correction';
    case Other = 'other';

    public const IN = 'in';

    public const OUT = 'out';

    public function label(): string
    {
        return match ($this) {
            self::Opening => 'Opening stock',
            self::Found => 'Found / recounted',
            self::Damaged => 'Damaged',
            self::Lost => 'Lost or stolen',
            self::Outdated => 'Outdated edition / expired',
            self::InternalUse => 'Used in the shop',
            self::Correction => 'Correction',
            self::Other => 'Other',
        };
    }

    public function allows(string $direction): bool
    {
        return match ($this) {
            self::Opening, self::Found => $direction === self::IN,
            self::Damaged, self::Lost, self::Outdated, self::InternalUse => $direction === self::OUT,
            self::Correction, self::Other => in_array($direction, [self::IN, self::OUT], true),
        };
    }

    /** @return list<self> */
    public static function for(string $direction): array
    {
        return array_values(array_filter(self::cases(), fn (self $reason) => $reason->allows($direction)));
    }

    public function isWriteOff(): bool
    {
        return in_array($this, [self::Damaged, self::Lost, self::Outdated], true);
    }

    public function movementType(): StockMovementType
    {
        return match (true) {
            $this === self::Opening => StockMovementType::Opening,
            $this->isWriteOff() => StockMovementType::WriteOff,
            default => StockMovementType::Adjustment,
        };
    }
}
