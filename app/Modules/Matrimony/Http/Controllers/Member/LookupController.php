<?php

namespace App\Modules\Matrimony\Http\Controllers\Member;

use App\Core\Locations\Country;
use App\Models\Location;
use App\Modules\Matrimony\Enums\MaritalStatus;
use App\Modules\Matrimony\Http\Controllers\MatrimonyController;
use App\Modules\Matrimony\Models\Caste;
use App\Modules\Matrimony\Models\EducationLevel;
use App\Modules\Matrimony\Models\IncomeRange;
use App\Modules\Matrimony\Models\Occupation;
use App\Modules\Matrimony\Models\Question;
use App\Modules\Matrimony\Models\Religion;
use App\Modules\Matrimony\Models\ReportReason;
use Illuminate\Http\JsonResponse;

/** Everything the app needs to build forms and filters, in one cached call. */
class LookupController extends MatrimonyController
{
    public function index(): JsonResponse
    {
        $list = fn (string $model) => $model::active()->get(['id', 'name', 'bn_name']);

        return $this->ok([
            'religions' => $list(Religion::class),
            'castes' => $list(Caste::class),
            'education_levels' => $list(EducationLevel::class),
            'occupations' => $list(Occupation::class),
            'income_ranges' => $list(IncomeRange::class),
            'report_reasons' => $list(ReportReason::class),
            'countries' => Country::where('status', true)->orderBy('sort_order')->get(['id', 'iso2', 'name', 'bn_name']),
            'locations' => Location::publicTree(),
            'questions' => Question::where('is_active', true)->orderBy('sort_order')->get(['key', 'section', 'label', 'label_bn', 'type', 'options', 'is_required']),
            'marital_statuses' => MaritalStatus::values(),
            'created_for' => ['self', 'son', 'daughter', 'brother', 'sister', 'relative', 'friend'],
            'blood_groups' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'],
            'max_photos' => config('matrimony.max_photos'),
        ]);
    }
}
