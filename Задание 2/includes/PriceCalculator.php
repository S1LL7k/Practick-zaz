<?php
class PriceCalculator {
    const WEEKEND_RATE = 1.2;
    const EVENING_RATE = 1.15;

    public static function calc(array $hall, string $date, int $duration, array $options, ?array $promo): array {
        $base = (float)$hall['price_hour'];
        $dt = new DateTime($date);
        $dow = (int)$dt->format('N');

        $mult = 1.0;
        if ($dow >= 6) $mult *= self::WEEKEND_RATE;
        if ((int)$dt->format('G') >= 18) $mult *= self::EVENING_RATE;

        $hallCost = $base * $duration * $mult;
        $optsCost = 0;
        foreach ($options as $o) $optsCost += (float)$o['price'] * $duration;

        $subtotal = $hallCost + $optsCost;
        $discount = 0;
        if ($promo) {
            $discount = $promo['discount_type'] === 'percent'
                ? $subtotal * ($promo['discount_value'] / 100)
                : min((float)$promo['discount_value'], $subtotal);
        }
        return [
            'base' => round($hallCost, 2),
            'options' => round($optsCost, 2),
            'discount' => round($discount, 2),
            'total' => round($subtotal - $discount, 2),
        ];
    }
}