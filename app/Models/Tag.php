<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Tag extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'type'];

    public static function normalizeName(string $value): string
    {
        return (string) Str::of($value)->squish()->lower();
    }

    protected function name(): Attribute
    {
        return Attribute::make(set: fn (string $value) => self::normalizeName($value));
    }

    public function assets(): BelongsToMany
    {
        return $this->belongsToMany(Asset::class, 'asset_tag');
    }
}
