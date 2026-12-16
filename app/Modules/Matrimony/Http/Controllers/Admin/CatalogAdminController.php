<?php

namespace App\Modules\Matrimony\Http\Controllers\Admin;

use App\Core\Audit\Audit;
use App\Http\Controllers\Api\v1\Admin\AdminController;
use App\Modules\Matrimony\Models\Caste;
use App\Modules\Matrimony\Models\EducationLevel;
use App\Modules\Matrimony\Models\IncomeRange;
use App\Modules\Matrimony\Models\Occupation;
use App\Modules\Matrimony\Models\Question;
use App\Modules\Matrimony\Models\Religion;
use App\Modules\Matrimony\Models\ReportReason;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin-editable lists and the profile question builder. Lists are deactivated, never deleted (profiles refer to them). */
class CatalogAdminController extends AdminController
{
    private const LISTS = [
        'religions' => Religion::class, 'castes' => Caste::class, 'education_levels' => EducationLevel::class,
        'occupations' => Occupation::class, 'income_ranges' => IncomeRange::class, 'report_reasons' => ReportReason::class,
    ];

    public function index(): JsonResponse
    {
        $out = [];
        foreach (self::LISTS as $key => $model) {
            $out[$key] = $model::orderBy('sort_order')->orderBy('name')->get();
        }
        $out['questions'] = Question::orderBy('section')->orderBy('sort_order')->get();

        return $this->ok($out);
    }

    public function saveItem(Request $request, string $list, ?int $id = null): JsonResponse
    {
        $model = self::LISTS[$list] ?? abort(404);
        $table = (new $model)->getTable();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique($table, 'name')->ignore($id)],
            'bn_name' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'between:0,9999'],
            'is_active' => ['required', 'boolean'],
        ]);
        $item = $id ? tap($model::findOrFail($id))->update($data) : $model::create($data);
        Audit::record("matrimony.catalog.{$list}.saved", $item);

        return $this->ok(['id' => $item->id], 'Saved.', $id ? 200 : 201);
    }

    public function saveQuestion(Request $request, ?int $id = null): JsonResponse
    {
        $data = $request->validate([
            'section' => ['required', 'string', 'max:30', 'regex:/^[a-z_]+$/'],
            'key' => [$id ? 'prohibited' : 'required', 'string', 'max:60', 'regex:/^[a-z_]+$/', 'unique:mat_questions,key'],
            'label' => ['required', 'string', 'max:200'],
            'label_bn' => ['nullable', 'string', 'max:200'],
            'type' => ['required', 'in:text,textarea,select,multiselect,boolean,number'],
            'options' => ['required_if:type,select,multiselect', 'nullable', 'array', 'max:50'],
            'options.*' => ['string', 'max:100', 'distinct'],
            'is_required' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'between:0,9999'],
        ]);
        if (! in_array($data['type'], ['select', 'multiselect'], true)) {
            $data['options'] = null;
        }
        $question = $id ? tap(Question::findOrFail($id))->update($data) : Question::create($data);
        Audit::record('matrimony.catalog.question.saved', $question);

        return $this->ok(['id' => $question->id], 'Question saved.', $id ? 200 : 201);
    }
}
