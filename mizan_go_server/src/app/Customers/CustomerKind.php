<?php

namespace App\Customers;

enum CustomerKind: string
{
    case Individual = 'individual';
    case NonIndividual = 'non_individual';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Perorangan',
            self::NonIndividual => 'Non-perorangan',
        };
    }

    /** From the customer file: "Perorangan", "Individual", "P", "Non Perorangan", "Corporate", ... */
    public static function fromText(string $text): ?self
    {
        $t = preg_replace('/[^a-z]/', '', mb_strtolower($text));

        return match (true) {
            $t === '' => null,
            in_array($t, ['perorangan', 'individual', 'individu', 'personal', 'retail', 'p', 'i'], true) => self::Individual,
            str_starts_with($t, 'non') || in_array($t, ['badan', 'badanusaha', 'corporate', 'company', 'perusahaan', 'institusi', 'np', 'c'], true) => self::NonIndividual,
            default => null,
        };
    }
}
