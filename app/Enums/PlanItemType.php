<?php

namespace App\Enums;

enum PlanItemType: string
{
    case Theory = 'theory';
    case Practice = 'practice';
    case Test = 'test';
    case Interactive = 'interactive';

    public function label(): string
    {
        return match ($this) {
            self::Theory => 'Теорія',
            self::Practice => 'Практика',
            self::Test => 'Тест',
            self::Interactive => 'Інтерактивна вправа',
        };
    }
}
