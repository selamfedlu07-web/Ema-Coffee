<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCoffeeGradingRequest;
use App\Models\ActivityLog;
use App\Models\CoffeeGrading;
use App\Models\CoffeeSample;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CoffeeGradingController extends Controller
{
    // ── GET /api/coffee-gradings ───────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $query = CoffeeGrading::with(['sample:id,sample_code,origin', 'grader:id,name'])
            ->latest();

        if ($request->filled('grade')) {
            $query->where('grade', strtoupper($request->grade));
        }

        if ($request->filled('sample_id')) {
            $query->where('coffee_sample_id', $request->sample_id);
        }

        if ($request->filled('graded_by')) {
            $query->where('graded_by', $request->graded_by);
        }

        return response()->json($query->paginate($request->integer('per_page', 15)));
    }

    // ── POST /api/coffee-gradings ──────────────────────────────

    public function store(StoreCoffeeGradingRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['graded_by'] = $request->user()->id;

        // Scores and grade are auto-computed in model boot
        $grading = CoffeeGrading::create($data);

        // Update sample status to 'graded'
        CoffeeSample::findOrFail($data['coffee_sample_id'])
            ->update(['status' => 'graded']);

        ActivityLog::logModel(
            'graded',
            $grading,
            "Sample #{$grading->coffee_sample_id} graded as {$grading->grade} (score: {$grading->final_score})"
        );

        return response()->json([
            'message' => 'Coffee grading recorded.',
            'grading' => $grading->load(['sample:id,sample_code,origin', 'grader:id,name']),
        ], 201);
    }

    // ── GET /api/coffee-gradings/{id} ─────────────────────────

    public function show(CoffeeGrading $coffeeGrading): JsonResponse
    {
        return response()->json(
            $coffeeGrading->load(['sample:id,sample_code,origin,variety,process', 'grader:id,name,email'])
        );
    }

    // ── DELETE /api/coffee-gradings/{id} ──────────────────────

    public function destroy(CoffeeGrading $coffeeGrading): JsonResponse
    {
        ActivityLog::logModel('grading_deleted', $coffeeGrading, "Grading #{$coffeeGrading->id} deleted");
        $coffeeGrading->delete();

        return response()->json(['message' => 'Grading deleted.']);
    }

    // ── GET /api/coffee-gradings/summary ──────────────────────

    public function summary(Request $request): JsonResponse
    {
        $summary = CoffeeGrading::selectRaw('grade, COUNT(*) as total, AVG(final_score) as avg_score')
            ->groupBy('grade')
            ->orderBy('grade')
            ->get()
            ->map(fn ($row) => [
                'grade'     => $row->grade,
                'total'     => $row->total,
                'avg_score' => round($row->avg_score, 2),
            ]);

        return response()->json([
            'summary'      => $summary,
            'total_graded' => CoffeeGrading::count(),
        ]);
    }
}
