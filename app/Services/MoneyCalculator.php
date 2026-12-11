<?php

namespace App\Services;

use App\Exceptions\BillingException;

class MoneyCalculator
{
    public function money(string|int|float $value): string
    {
        $this->assertNumeric($value);

        return bcadd((string) $value, '0', 2);
    }

    public function quantity(string|int|float $value, int $scale = 3): string
    {
        $this->assertNumeric($value);

        return bcadd((string) $value, '0', $scale);
    }

    public function add(string ...$values): string
    {
        $total = '0.00';
        foreach ($values as $value) {
            $total = bcadd($total, $value, 2);
        }

        return $total;
    }

    public function lineTotal(array $item): string
    {
        $type = $item['pricing_type'] ?? '';
        $quantity = (int) ($item['quantity'] ?? 1);

        if ($quantity < 1) {
            throw new BillingException('Item quantity must be at least one.');
        }

        if ($type === 'weight') {
            $weight = $this->quantity($item['weight_grams'] ?? 0);
            $rate = $this->money($item['rate_per_gram'] ?? 0);
            if (bccomp($weight, '0', 3) <= 0 || bccomp($rate, '0', 2) <= 0) {
                throw new BillingException('Weight-priced items require positive weight and rate.');
            }

            return $this->roundPositive(bcmul($weight, $rate, 5));
        }

        if (! in_array($type, ['fixed', 'tag', 'piece'], true)) {
            throw new BillingException('Pricing type must be weight, fixed, tag, or piece.');
        }

        $price = $this->money($item['tag_price'] ?? 0);
        if (bccomp($price, '0', 2) <= 0) {
            throw new BillingException('Fixed, tag, and piece items require a positive tag price.');
        }

        return $type === 'piece' ? bcmul($price, (string) $quantity, 2) : $price;
    }

    public function assertPositive(string $value, string $field = 'Amount'): void
    {
        if (bccomp($value, '0', 2) <= 0) {
            throw new BillingException("{$field} must be greater than zero.");
        }
    }

    private function roundPositive(string $value): string
    {
        return bcadd($value, '0.005', 2);
    }

    private function assertNumeric(string|int|float $value): void
    {
        if (! is_numeric($value)) {
            throw new BillingException('A numeric decimal value was expected.');
        }
    }
}
