<?php

namespace App\Services\ClassSets;

use App\Models\AcademicSession;
use App\Models\ClassSet;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Starts a new academic session from last year's booklists: copies every
 * active class set (with its items) into the target session, to be edited
 * there. Sets the target already has (same school, class and label) are
 * left alone, so running it twice copies nothing twice. Items that have
 * since been archived are left out.
 */
final class CopyClassSets
{
    /** @return array{copied: int, skipped: int, droppedItems: int} */
    public function handle(AcademicSession $from, AcademicSession $to): array
    {
        if ($from->is($to)) {
            throw new InvalidArgumentException('Choose two different sessions.');
        }

        return DB::transaction(function () use ($from, $to) {
            $existing = ClassSet::query()->where('academic_session_id', $to->id)->get()
                ->map(fn (ClassSet $set) => $this->signature($set))->flip();

            $copied = 0;
            $skipped = 0;
            $droppedItems = 0;

            $sets = ClassSet::query()->where('academic_session_id', $from->id)->where('is_active', true)
                ->with(['items.variant.product'])->get();

            foreach ($sets as $set) {
                if ($existing->has($this->signature($set))) {
                    $skipped++;

                    continue;
                }

                $copy = ClassSet::create([
                    'academic_session_id' => $to->id,
                    'school_id' => $set->school_id,
                    'grade_id' => $set->grade_id,
                    'label' => $set->label,
                    'notes' => $set->notes,
                    'is_active' => true,
                    'copied_from_id' => $set->id,
                ]);

                $order = 0;
                foreach ($set->items as $item) {
                    if (! $item->variant->is_active || ! $item->variant->product->is_active) {
                        $droppedItems++;

                        continue;
                    }

                    $copy->items()->create([
                        'variant_id' => $item->variant_id,
                        'quantity' => $item->quantity,
                        'is_optional' => $item->is_optional,
                        'sort_order' => $order++,
                    ]);
                }

                $copied++;
            }

            Audit::record('class_sets.copied', "Copied {$copied} class set(s) from {$from->name} to {$to->name}", $to, [
                'from' => $from->name, 'copied' => $copied, 'skipped' => $skipped, 'dropped_items' => $droppedItems,
            ]);

            return compact('copied', 'skipped', 'droppedItems');
        });
    }

    private function signature(ClassSet $set): string
    {
        return implode('|', [$set->school_id ?? 'any', $set->grade_id, mb_strtolower((string) $set->label)]);
    }
}
