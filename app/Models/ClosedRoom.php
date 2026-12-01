<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ClosedRoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $room
 * @property string $reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['room', 'reason'])]
class ClosedRoom extends Model
{
    /** @use HasFactory<ClosedRoomFactory> */
    use HasFactory;

    /**
     * Indique si la salle donnée est actuellement fermée.
     */
    public static function isClosed(string $room): bool
    {
        return self::query()->where('room', $room)->exists();
    }
}
