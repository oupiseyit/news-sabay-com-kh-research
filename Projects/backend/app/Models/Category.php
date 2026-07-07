<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'slug', 'parent_id', 'position'];

    protected static function booted(): void
    {
        static::saving(function (Category $category): void {
            if (blank($category->slug)) {
                $category->slug = $category->uniqueSlug(self::khmerSlug((string) $category->name));
            }
        });
    }

    /**
     * Build a readable Khmer/ASCII slug (FR6, NFR3). Str::slug() strips Khmer to
     * nothing, so keep the Khmer block (U+1780–U+17FF) plus ASCII alphanumerics.
     */
    public static function khmerSlug(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        // Whitespace and zero-width space (Khmer word break) become hyphens.
        $value = preg_replace('/[\s\x{200B}]+/u', '-', $value);
        // Drop anything that isn't Khmer, an ASCII alphanumeric, or a hyphen.
        $value = preg_replace('/[^\x{1780}-\x{17FF}a-z0-9-]+/u', '', $value);
        $value = preg_replace('/-+/', '-', $value);

        return trim($value, '-');
    }

    private function uniqueSlug(string $base): string
    {
        $base = $base !== '' ? $base : 'category';
        $slug = $base;
        $i = 1;

        while (static::withTrashed()
            ->where('slug', $slug)
            ->whereKeyNot($this->getKey())
            ->exists()) {
            $slug = $base.'-'.(++$i);
        }

        return $slug;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('position')
            ->orderBy('name');
    }
}
