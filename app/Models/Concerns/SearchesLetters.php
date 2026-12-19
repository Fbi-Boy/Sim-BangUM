<?php

namespace App\Models\Concerns;

/** Pencarian surat di seluruh data, termasuk nomor agenda seperti "2026/0012". */
trait SearchesLetters
{
    public function scopeSearch($query, ?string $term, array $columns)
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(function ($q) use ($term, $columns) {
            foreach ($columns as $column) {
                $q->orWhere($column, 'like', '%'.$term.'%');
            }
            if (preg_match('/^(\d{4})\/(\d+)$/', $term, $agenda)) {
                $q->orWhere(fn ($a) => $a->where('register_year', $agenda[1])->where('agenda_sequence', (int) $agenda[2]));
            }
        });
    }
}
