<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;

class CategoryController extends BaseSimpleMasterController
{
    protected function modelClass(): string
    {
        return Category::class;
    }

    protected function meta(): array
    {
        return [
            'title' => 'Categories Management',
            'singular' => 'Category',
            'routePrefix' => 'admin.categories',
            'extraField' => 'code',
            'extraLabel' => 'Code (optional)',
            'extraType' => 'text',
        ];
    }
}
