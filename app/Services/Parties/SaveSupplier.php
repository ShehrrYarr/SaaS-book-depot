<?php

namespace App\Services\Parties;

use App\Models\Supplier;
use App\Services\Money\OpeningBalance;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

/**
 * Creates or edits a supplier. An opening balance (what the shop already
 * owed them) goes on their account as its first row; changing it later
 * posts the difference.
 */
final class SaveSupplier
{
    public function __construct(private readonly OpeningBalance $openingBalance) {}

    /**
     * @param  array{name: string, contact_person?: ?string, phone?: ?string, email?: ?string, city?: ?string,
     *     address?: ?string, ntn?: ?string, notes?: ?string, opening_balance?: ?string, is_active?: bool}  $data
     */
    public function handle(?Supplier $supplier, array $data): Supplier
    {
        return DB::transaction(function () use ($supplier, $data) {
            $text = fn (string $key) => filled($data[$key] ?? null) ? trim((string) $data[$key]) : null;
            $values = [
                'name' => trim($data['name']),
                'contact_person' => $text('contact_person'),
                'phone' => $text('phone'),
                'email' => $text('email'),
                'city' => $text('city'),
                'address' => $text('address'),
                'ntn' => $text('ntn'),
                'notes' => $text('notes'),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ];

            $creating = $supplier === null;
            if ($creating) {
                $supplier = Supplier::create($values);
            } else {
                $supplier->update($values);
            }

            if (array_key_exists('opening_balance', $data)) {
                $this->openingBalance->set($supplier, $data['opening_balance']);
            }

            Audit::record('supplier.'.($creating ? 'created' : 'updated'), ($creating ? 'Added' : 'Updated')." supplier {$supplier->name}", $supplier);

            return $supplier;
        });
    }
}
