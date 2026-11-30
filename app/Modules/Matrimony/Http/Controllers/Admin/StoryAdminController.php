<?php

namespace App\Modules\Matrimony\Http\Controllers\Admin;

use App\Core\Audit\Audit;
use App\Http\Controllers\Api\v1\Admin\AdminController;
use App\Modules\Matrimony\Models\SuccessStory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoryAdminController extends AdminController
{
    public function index(Request $request): JsonResponse
    {
        $status = $request->validate(['status' => ['nullable', 'in:pending,published,rejected']])['status'] ?? 'pending';
        $page = SuccessStory::where('status', $status)->with(['photo', 'profile:id,profile_code,display_name'])->latest()->paginate($this->perPage($request));

        return $this->ok($this->paginated($page, fn (SuccessStory $s) => [
            'id' => $s->id, 'title' => $s->title, 'story' => $s->story, 'photo' => $s->photo?->publicUrl(), 'consent_given' => $s->consent_given,
            'status' => $s->status, 'profile' => $s->profile?->profile_code, 'created_at' => $s->created_at?->toIso8601String(),
        ]));
    }

    public function decide(Request $request, int $id, string $action): JsonResponse
    {
        $story = SuccessStory::findOrFail($id);
        abort_if($action === 'publish' && ! $story->consent_given, 422, 'This story cannot be published without the member\'s consent.');

        $story->update($action === 'publish'
            ? ['status' => 'published', 'published_at' => now(), 'reviewed_by' => $request->user()->id]
            : ['status' => 'rejected', 'reviewed_by' => $request->user()->id]);
        Audit::record("matrimony.story.{$story->status}", $story);

        return $this->ok(null, $action === 'publish' ? 'Story published.' : 'Story rejected.');
    }
}
