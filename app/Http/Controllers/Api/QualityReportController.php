<?php

namespace App\Http\Controllers\Api;

use App\Evaluation\QualityReport;
use Illuminate\Http\JsonResponse;

class QualityReportController
{
    /** The latest evaluation, or null when none has been run yet. */
    public function show(): JsonResponse
    {
        return response()->json(['data' => QualityReport::latest()]);
    }
}
