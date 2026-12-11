<?php

namespace App\Http\Controllers\Admin;

use App\Models\NoticePeriod;

class NoticePeriodController extends BaseSimpleMasterController
{
    protected function modelClass(): string
    {
        return NoticePeriod::class;
    }

    protected function meta(): array
    {
        return [
            'title' => 'Notice Periods Management',
            'singular' => 'Notice Period',
            'routePrefix' => 'admin.notice-periods',
            'extraField' => 'days',
            'extraLabel' => 'Days (e.g. 0, 15, 30, 60)',
            'extraType' => 'number',
        ];
    }
}
