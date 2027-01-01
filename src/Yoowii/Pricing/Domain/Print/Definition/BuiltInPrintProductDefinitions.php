<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Domain\Print\Definition;

final class BuiltInPrintProductDefinitions
{
    public static function flyer(): PrintProductDefinition
    {
        return new PrintProductDefinition(
            'PRINT_FLYER',
            '1',
            'matrix_exact',
            [
                'format' => new PrintOptionDefinition('format', PrintOptionType::Code),
                'sides' => new PrintOptionDefinition(
                    'sides',
                    PrintOptionType::Code,
                    allowedValues: ['one_sided', 'two_sided'],
                ),
                'paper' => new PrintOptionDefinition('paper', PrintOptionType::Code),
                'grammage' => new PrintOptionDefinition('grammage', PrintOptionType::Integer, minimum: 1),
                'quantity' => new PrintOptionDefinition('quantity', PrintOptionType::Integer, minimum: 1),
                'finishing' => new PrintOptionDefinition('finishing', PrintOptionType::Code),
            ],
            ['format', 'sides', 'paper', 'grammage', 'quantity', 'finishing'],
        );
    }

    public static function businessCard(): PrintProductDefinition
    {
        return new PrintProductDefinition(
            'PRINT_BUSINESS_CARD',
            '1',
            'matrix_exact',
            [
                'format' => new PrintOptionDefinition('format', PrintOptionType::Code),
                'sides' => new PrintOptionDefinition(
                    'sides',
                    PrintOptionType::Code,
                    allowedValues: ['one_sided', 'two_sided'],
                ),
                'paper' => new PrintOptionDefinition('paper', PrintOptionType::Code),
                'grammage' => new PrintOptionDefinition('grammage', PrintOptionType::Integer, minimum: 1),
                'quantity' => new PrintOptionDefinition('quantity', PrintOptionType::Integer, minimum: 1),
                'finishing' => new PrintOptionDefinition('finishing', PrintOptionType::Code),
                'corners' => new PrintOptionDefinition(
                    'corners',
                    PrintOptionType::Code,
                    allowedValues: ['square', 'rounded'],
                ),
            ],
            ['format', 'sides', 'paper', 'grammage', 'quantity', 'finishing', 'corners'],
        );
    }

    /** The Label Express driver validates supplier compatibility independently. */
    public static function labels(): PrintProductDefinition
    {
        return new PrintProductDefinition(
            'PRINT_LABELS',
            '1',
            'matrix_exact',
            [
                'width' => new PrintOptionDefinition('width', PrintOptionType::Integer, minimum: 20, maximum: 1000),
                'height' => new PrintOptionDefinition('height', PrintOptionType::Integer, minimum: 20, maximum: 1000),
                'quantity' => new PrintOptionDefinition('quantity', PrintOptionType::Integer, minimum: 500, maximum: 1000000),
                'material_type' => new PrintOptionDefinition('material_type', PrintOptionType::Text),
                'type_of_printing' => new PrintOptionDefinition('type_of_printing', PrintOptionType::Text),
                'shape' => new PrintOptionDefinition('shape', PrintOptionType::Text),
                'corner_type' => new PrintOptionDefinition('corner_type', PrintOptionType::Text, required: false),
            ],
            ['width', 'height', 'quantity', 'material_type', 'type_of_printing', 'shape', 'corner_type'],
        );
    }

    private function __construct()
    {
    }
}
