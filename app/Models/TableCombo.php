<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Two or more tables pushed together for a bigger group. */
class TableCombo extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['table_ids' => 'array', 'online' => 'boolean', 'min_covers' => 'integer', 'max_covers' => 'integer'];
    }

    /** @return int[] */
    public function ids(): array
    {
        return array_values(array_map('intval', $this->table_ids ?? []));
    }

    public function names(Collection $tables): string
    {
        $byId = $tables->keyBy('id');
        return collect($this->ids())->map(fn ($id) => $byId[$id]->name ?? '?')->implode(' + ');
    }

    public function label(Collection $tables): string
    {
        return $this->names($tables) . ' joined (' . $this->min_covers . '–' . $this->max_covers . ')';
    }
}
