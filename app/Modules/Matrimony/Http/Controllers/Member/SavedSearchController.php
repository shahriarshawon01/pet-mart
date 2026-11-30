<?php

namespace App\Modules\Matrimony\Http\Controllers\Member;

use App\Modules\Matrimony\Http\Controllers\MatrimonyController;
use App\Modules\Matrimony\Models\SavedSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SavedSearchController extends MatrimonyController
{
    public function index(Request $request): JsonResponse
    {
        return $this->ok(SavedSearch::where('profile_id', $this->me($request)->id)->latest()->get(['id', 'name', 'filters', 'alert_enabled', 'created_at']));
    }

    public function store(Request $request): JsonResponse
    {
        $me = $this->me($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'filters' => ['required', 'array'],
            'alert_enabled' => ['nullable', 'boolean'],
        ]);
        validator($data['filters'], BrowseController::filterRules())->validate();
        abort_if(SavedSearch::where('profile_id', $me->id)->count() >= 10, 422, 'You can save up to 10 searches.');

        $saved = SavedSearch::create(['profile_id' => $me->id, 'name' => $data['name'], 'filters' => $data['filters'], 'alert_enabled' => (bool) ($data['alert_enabled'] ?? false)]);

        return $this->ok($saved->only(['id', 'name', 'filters', 'alert_enabled']), 'Search saved.', status: 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        SavedSearch::where('profile_id', $this->me($request)->id)->findOrFail($id)->delete();

        return $this->ok(null, 'Saved search deleted.');
    }
}
