<?php

namespace App\Services\Parties;

use App\Enums\CustomerType;
use App\Enums\PriceLevel;
use App\Models\Customer;
use App\Services\Money\OpeningBalance;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Creates or edits a customer or school. An opening balance (what they
 * already owed when the shop started using the system) goes on their
 * account as its first row; changing it later posts the difference.
 */
final class SaveCustomer
{
    public function __construct(private readonly OpeningBalance $openingBalance) {}

    /**
     * @param  array{type: CustomerType|string, name: string, contact_person?: ?string, phone?: ?string, email?: ?string,
     *     city?: ?string, address?: ?string, notes?: ?string, price_level: PriceLevel|string, credit_limit?: ?string,
     *     opening_balance?: ?string, is_active?: bool}  $data
     */
    public function handle(?Customer $customer, array $data): Customer
    {
        if ($customer?->is_walk_in) {
            throw new LogicException('The Walk-in Customer can’t be edited.');
        }

        return DB::transaction(function () use ($customer, $data) {
            $text = fn (string $key) => filled($data[$key] ?? null) ? trim((string) $data[$key]) : null;
            $values = [
                'type' => $data['type'],
                'name' => trim($data['name']),
                'contact_person' => $text('contact_person'),
                'phone' => $text('phone'),
                'email' => $text('email'),
                'city' => $text('city'),
                'address' => $text('address'),
                'notes' => $text('notes'),
                'price_level' => $data['price_level'],
                'credit_limit' => $text('credit_limit'),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ];

            $creating = $customer === null;
            if ($creating) {
                $customer = Customer::create($values);
            } else {
                $customer->update($values);
            }

            if (array_key_exists('opening_balance', $data)) {
                $this->openingBalance->set($customer, $data['opening_balance']);
            }

            $kind = $customer->kindLabel();
            Audit::record("{$kind}.".($creating ? 'created' : 'updated'), ($creating ? 'Added ' : 'Updated ')."{$kind} {$customer->name}", $customer);

            return $customer;
        });
    }
}
