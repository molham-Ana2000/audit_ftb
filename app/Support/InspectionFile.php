<?php
namespace App\Support;

final class InspectionFile
{
    public static function classify(string $filename): ?string
    {
        $f = strtolower($filename);
        return match (true) {
            str_starts_with($f, 'overall score')    => 'overall',
            str_starts_with($f, 'question results') => 'question',
            str_starts_with($f, 'report category')  => 'report',
            str_starts_with($f, 'audit category')   => 'audit',
            default => null,
        };
    }
}
