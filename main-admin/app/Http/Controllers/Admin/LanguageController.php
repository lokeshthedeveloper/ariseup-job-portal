<?php

namespace App\Http\Controllers\Admin;

use App\Models\Language;

class LanguageController extends BaseSimpleMasterController
{
    protected function modelClass(): string
    {
        return Language::class;
    }

    protected function meta(): array
    {
        return [
            'title' => 'Languages Management',
            'singular' => 'Language',
            'routePrefix' => 'admin.languages',
            'extraField' => 'code',
            'extraLabel' => 'ISO Code (e.g. en, hi)',
            'extraType' => 'text',
        ];
    }
}
