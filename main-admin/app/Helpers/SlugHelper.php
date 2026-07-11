<?php

namespace App\Helpers;

use Illuminate\Support\Str;

class SlugHelper
{
    /**
     * Generate a unique slug for a given model.
     *
     * @param string|object $model  The model class name or instance (e.g., Company::class or $company)
     * @param string $value         The string to generate a slug from (e.g., 'Company Name')
     * @param string $field         The database column name to check against (default: 'slug')
     * @param int|null $ignoreId    The ID of the record to ignore (useful when updating)
     * @return string
     */
    public static function generateUniqueSlug($model, string $value, string $field = 'slug', ?int $ignoreId = null): string
    {
        $slug = Str::slug($value);
        $originalSlug = $slug;
        $count = 1;

        // Ensure we are using the model class string
        $modelClass = is_object($model) ? get_class($model) : $model;

        $query = $modelClass::where($field, $slug);
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        while ($query->exists()) {
            $slug = $originalSlug . '-' . $count;
            $count++;

            $query = $modelClass::where($field, $slug);
            if ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            }
        }

        return $slug;
    }
}
