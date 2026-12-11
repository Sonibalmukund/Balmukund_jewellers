<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

class DocumentNumberGenerator
{
    public function next(string $type, string $prefix, ?int $year = null): string
    {
        $year ??= (int) now()->format('Y');

        DB::table('document_sequences')->insertOrIgnore([
            'document_type' => $type,
            'year' => $year,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        /** @var DocumentSequence $sequence */
        $sequence = DocumentSequence::query()
            ->where('document_type', $type)
            ->where('year', $year)
            ->lockForUpdate()
            ->firstOrFail();

        $sequence->increment('last_number');
        $sequence->refresh();

        return sprintf('%s-%d-%06d', $prefix, $year, $sequence->last_number);
    }
}
