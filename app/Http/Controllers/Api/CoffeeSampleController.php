<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCoffeeSampleRequest;
use App\Http\Requests\UpdateCoffeeSampleRequest;
use App\Models\ActivityLog;
use App\Models\CoffeeSample;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CoffeeSampleController extends Controller
{
    // ── GET /api/coffee-samples ────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $query = CoffeeSample::with(['creator:id,name,email', 'latestGrading'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('origin')) {
            $query->where('origin', 'like', '%' . $request->origin . '%');
        }

        if ($request->filled('grade')) {
            $query->whereHas('gradings', fn ($q) => $q->where('grade', $request->grade));
        }

        $samples = $query->paginate($request->integer('per_page', 15));

        return response()->json($samples);
    }

    // ── POST /api/coffee-samples ───────────────────────────────

    public function store(StoreCoffeeSampleRequest $request): JsonResponse
    {
        $sample = CoffeeSample::create(array_merge(
            $request->validated(),
            ['created_by' => $request->user()->id]
        ));

        ActivityLog::logModel('created', $sample, "Coffee sample {$sample->sample_code} created");

        return response()->json([
            'message' => 'Coffee sample created.',
            'sample'  => $sample->load('creator:id,name,email'),
        ], 201);
    }

    // ── GET /api/coffee-samples/{id} ───────────────────────────

    public function show(CoffeeSample $coffeeSample): JsonResponse
    {
        return response()->json(
            $coffeeSample->load(['creator:id,name,email', 'gradings.grader:id,name'])
        );
    }

    // ── PUT /api/coffee-samples/{id} ───────────────────────────

    public function update(UpdateCoffeeSampleRequest $request, CoffeeSample $coffeeSample): JsonResponse
    {
        $old = $coffeeSample->toArray();
        $coffeeSample->update($request->validated());

        ActivityLog::logModel('updated', $coffeeSample, "Coffee sample {$coffeeSample->sample_code} updated", [
            'old' => $old,
            'new' => $coffeeSample->fresh()->toArray(),
        ]);

        return response()->json([
            'message' => 'Coffee sample updated.',
            'sample'  => $coffeeSample->fresh()->load('creator:id,name,email'),
        ]);
    }

    // ── DELETE /api/coffee-samples/{id} ───────────────────────

    public function destroy(CoffeeSample $coffeeSample): JsonResponse
    {
        ActivityLog::logModel('deleted', $coffeeSample, "Coffee sample {$coffeeSample->sample_code} deleted");
        $coffeeSample->delete();

        return response()->json(['message' => 'Coffee sample archived.']);
    }

    // ── GET /api/coffee-samples/archived ──────────────────────

    public function archived(): JsonResponse
    {
        $samples = CoffeeSample::onlyTrashed()
            ->with(['creator:id,name,email'])
            ->latest('deleted_at')
            ->paginate(15);

        return response()->json($samples);
    }

    // ── POST /api/coffee-samples/{id}/restore ─────────────────

    public function restore(int $id): JsonResponse
    {
        $sample = CoffeeSample::onlyTrashed()->findOrFail($id);
        $sample->restore();

        ActivityLog::logModel('restored', $sample, "Coffee sample {$sample->sample_code} restored");

        return response()->json(['message' => 'Coffee sample restored.', 'sample' => $sample]);
    }

    // ── DELETE /api/coffee-samples/{id}/force ─────────────────

    public function forceDelete(int $id): JsonResponse
    {
        $sample = CoffeeSample::onlyTrashed()->findOrFail($id);
        ActivityLog::logModel('force_deleted', $sample, "Coffee sample {$sample->sample_code} permanently deleted");
        $sample->forceDelete();

        return response()->json(['message' => 'Coffee sample permanently deleted.']);
    }
}
