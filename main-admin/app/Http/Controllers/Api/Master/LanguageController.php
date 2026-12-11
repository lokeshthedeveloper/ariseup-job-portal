<?php

namespace App\Http\Controllers\Api\Master;

use App\Models\Language;

class LanguageController extends BaseSimpleMasterController
{
    protected function modelClass(): string
    {
        return Language::class;
    }

    protected function resourceLabel(): string
    {
        return 'Language';
    }

    protected function extraField(): ?string
    {
        return 'code';
    }
}
