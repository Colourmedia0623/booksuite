<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A printer (and the cash drawer plugged into it). Card machines are CardReader. */
class Device extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    public const KINDS = ['receipt' => 'Receipt printer', 'kitchen' => 'Kitchen printer', 'bar' => 'Bar printer'];

    public const CONNECTIONS = [
        'epson' => 'Epson network printer (ePOS)',
        'star' => 'Star network printer (WebPRNT)',
        'browser' => 'This device’s own printing',
    ];

    protected function casts(): array
    {
        return ['drawer' => 'boolean', 'width' => 'integer'];
    }

    public function till() { return $this->belongsTo(Till::class); }

    /** What the till's browser needs to print to it. (Not $this->connection: that is the model's database connection.) */
    public function forTill(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'kind' => $this->kind, 'connection' => $this->getAttribute('connection'), 'address' => $this->address, 'width' => $this->width, 'drawer' => $this->drawer];
    }
}
