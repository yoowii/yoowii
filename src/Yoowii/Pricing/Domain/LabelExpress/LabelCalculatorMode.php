<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Domain\LabelExpress;

/** Modes offered by the Label Express label calculator. */
enum LabelCalculatorMode: string
{
    case Basic = 'basic';
    case Advanced = 'advanced';
    case Premium = 'premium';
    case Sheets = 'sheets';
}
