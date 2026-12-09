<?php

require_once __DIR__ . '/Setting.php';

class TableBookingPricing {
    private const SHIFT_MULTIPLIERS = ['morning' => 1, 'afternoon' => 1.5, 'night' => 2];
    private const DEFAULT_RATES = ['normal' => 5, 'weekend' => 6, 'holiday' => 8];
    private const TABLE_NUMBERS = [
        'small' => '1,2,3,4,5,6,7,8,9,10',
        'big_back' => '11,12,13,14,15',
        'big_front' => '16,17,18,19,20',
    ];

    private $setting;
    private $rates = [];
    private $tableNumbers = [];
    private $currencyMultiplier;

    public function __construct(?Setting $setting = null) {
        $this->setting = $setting ?? new Setting();
        $this->currencyMultiplier = $this->setting->getValue('table_booking_currency') === 'riel'
            ? (float) ($this->setting->getValue('exchange_rate') ?? 4000) : 1;
        foreach (self::TABLE_NUMBERS as $type => $defaults) {
            $numbers = $this->setting->getValue('table_type_' . $type . '_numbers') ?: $defaults;
            $this->tableNumbers[$type] = array_map('intval', explode(',', $numbers));
        }
    }

    public function tableType($number, $name) {
        if (strpos($name, 'ធំ') !== false) {
            return strpos($name, 'ក្រោយ') === false && strpos($name, 'មុខ') !== false
                ? 'big_front' : 'big_back';
        }
        if (!$number && preg_match('/Table\s+(\d+)/i', $name, $matches)) {
            $number = $matches[1];
        }
        foreach ($this->tableNumbers as $type => $numbers) {
            if (in_array((int) $number, $numbers, true)) {
                return $type;
            }
        }
        return 'small';
    }

    public static function shiftAt($timestamp) {
        $hour = (int) date('G', $timestamp);
        if ($hour >= 6 && $hour < 16) {
            return 'morning';
        }
        return $hour >= 16 && $hour < 18 ? 'afternoon' : 'night';
    }

    public function ratesFor($tableType, $dayType) {
        if (!isset($this->rates[$tableType][$dayType])) {
            $rateDay = $dayType === 'holiday' ? 'weekend' : $dayType;
            $prefix = 'table_price_' . $tableType . '_' . $rateDay . '_';
            $baseRate = $this->setting->getValue($prefix . 'morning')
                ?: ($this->setting->getValue('table_booking_price_' . $dayType . '_per_hour')
                    ?: (self::DEFAULT_RATES[$dayType] ?? self::DEFAULT_RATES['normal']));
            foreach (self::SHIFT_MULTIPLIERS as $shift => $multiplier) {
                $rate = $this->setting->getValue($prefix . $shift) ?: ($baseRate * $multiplier);
                $this->rates[$tableType][$dayType][$shift] = $rate * $this->currencyMultiplier;
            }
        }
        return $this->rates[$tableType][$dayType];
    }

    public function calculate(array $table, array $tableTimes = []) {
        $tableType = $this->tableType($table['table_number'] ?? 0, $table['name'] ?? '');
        $dayType = $table['day_type'] ?? 'normal';
        $rates = $this->ratesFor($tableType, $dayType);
        $start = strtotime($table['start_time'] ?? '');
        $minutes = (int) ($table['minutes'] ?? 0);
        $bookedMinutes = (int) round((float) ($table['duration_hours'] ?? 0) * 60);
        if ($bookedMinutes > 0 && (!empty($table['booking_date']) || $minutes <= 0)) {
            $minutes = $bookedMinutes;
        }
        $minutes = max(0, $minutes);
        $originalPrice = $this->intervalPrice($rates, $start, $minutes);

        $addedMinutes = 0;
        $addedPrice = 0;
        $addedTimes = [];
        foreach ($tableTimes as $time) {
            $addedStart = strtotime($time['start_time']);
            $addedEnd = strtotime($time['end_time']);
            if ($addedStart !== false && $addedEnd !== false && $addedEnd < $addedStart) {
                $addedEnd += 86400;
            }
            $duration = $addedStart !== false && $addedEnd !== false
                ? max(0, (int) round(($addedEnd - $addedStart) / 60)) : 0;
            $price = $this->intervalPrice($rates, $addedStart, $duration);
            $addedTimes[] = $time + ['minutes' => $duration, 'price' => $price];
            $addedMinutes += $duration;
            $addedPrice += $price;
        }
        $addedPrice = round($addedPrice, 2);
        $subtotal = round($originalPrice + $addedPrice, 2);
        $discount = min($subtotal, self::normalizeDiscount($table['discount'] ?? 0));

        return [
            'originalMinutes' => $minutes,
            'addedMinutes' => $addedMinutes,
            'originalPrice' => $originalPrice,
            'addedPrice' => $addedPrice,
            'discount' => $discount,
            'totalPrice' => round($subtotal - $discount, 2),
            'addedTimes' => $addedTimes,
        ];
    }

    public static function normalizeDiscount($discount) {
        return max(0, round((float) $discount, 2));
    }

    private function intervalPrice(array $rates, $start, $minutes) {
        if ($start === false) {
            return 0.0;
        }
        $hourlyRateSum = 0;
        for ($minute = 0; $minute < $minutes; $minute++) {
            $hourlyRateSum += $rates[self::shiftAt($start + $minute * 60)];
        }
        return round($hourlyRateSum / 60, 2);
    }
}
