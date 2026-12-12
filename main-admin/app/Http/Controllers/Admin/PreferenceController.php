<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PreferenceController extends Controller
{
    public function updateLayout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'layout_preference' => 'sometimes|in:vertical,horizontal',
            'sidebar_collapsed' => 'sometimes|boolean',
        ]);

        $admin = auth('admin')->user();
        abort_if(! $admin, 401);

        $updates = [];
        if (array_key_exists('layout_preference', $validated)) {
            $updates['layout_preference'] = $validated['layout_preference'];
        }
        if (array_key_exists('sidebar_collapsed', $validated)) {
            $updates['sidebar_collapsed'] = (bool) $validated['sidebar_collapsed'];
        }

        if ($updates !== []) {
            $admin->update($updates);
        }

        return response()->json([
            'success' => true,
            'layout_preference' => $admin->layout_preference ?? 'vertical',
            'sidebar_collapsed' => (bool) $admin->sidebar_collapsed,
        ]);
    }
}
