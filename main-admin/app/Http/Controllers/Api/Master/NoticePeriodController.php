<?php

namespace App\Http\Controllers\Api\Master;

use App\Models\NoticePeriod;

class NoticePeriodController extends BaseSimpleMasterController
{
    protected function modelClass(): string
    {
        return NoticePeriod::class;
    }

    protected function resourceLabel(): string
    {
        return 'Notice Period';
    }

    protected function extraField(): ?string
    {
        return 'days';
    }
}
