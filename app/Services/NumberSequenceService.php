<?php

namespace App\Services;

use App\Models\NumberSequence;
use Illuminate\Support\Facades\DB;

class NumberSequenceService
{
    public function next(string $type, ?int $year = null): string
    {
        $year ??= (int) now()->year;

        $number = DB::transaction(function () use ($type, $year): int {
            $sequence = NumberSequence::query()
                ->where('type', $type)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = NumberSequence::query()->create([
                    'type' => $type,
                    'year' => $year,
                    'last_number' => 0,
                ]);
            }

            $sequence->increment('last_number');

            return $sequence->last_number;
        });

        return sprintf('%s-%d-%06d', $type, $year, $number);
    }
}
