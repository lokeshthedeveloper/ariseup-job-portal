<?php

namespace App\Http\Controllers\Api\Master;

use App\Models\Category;

class CategoryController extends BaseSimpleMasterController
{
    protected function modelClass(): string
    {
        return Category::class;
    }

    protected function resourceLabel(): string
    {
        return 'Category';
    }

    protected function extraField(): ?string
    {
        return 'code';
    }
}
