<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePotentialAreaRequest;
use App\Http\Requests\UpdatePotentialAreaRequest;
use App\Models\ExpectedMovePotentialArea;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Manages user-marked potential price areas shown on the dashboard.
 */
class ExpectedMovePotentialAreaController extends Controller
{
    public function store(StorePotentialAreaRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        $area = ExpectedMovePotentialArea::create([
            'user_id' => Auth::id(),
            'symbol' => $validated['symbol'],
            'title' => $validated['title'],
            'zone_type' => $validated['zone_type'],
            'status' => $validated['status'],
            'price_low' => $validated['price_low'],
            'price_high' => $validated['price_high'],
            'decimals' => (int) $validated['decimals'],
            'source_summary' => $this->nullableTrimmed($validated['source_summary'] ?? null),
            'notes' => $this->nullableTrimmed($validated['notes'] ?? null),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Area level potensial berhasil ditandai.',
                'area' => $area->toArrayPayload(),
            ], 201);
        }

        return redirect()
            ->route('dashboard')
            ->with('success', 'Area level potensial berhasil ditandai.');
    }

    public function update(
        UpdatePotentialAreaRequest $request,
        ExpectedMovePotentialArea $potentialArea
    ): JsonResponse|RedirectResponse {
        abort_if($potentialArea->user_id !== Auth::id(), 403);

        $validated = $request->validated();

        foreach (['source_summary', 'notes'] as $nullableField) {
            if (array_key_exists($nullableField, $validated)) {
                $validated[$nullableField] = $this->nullableTrimmed($validated[$nullableField]);
            }
        }

        $potentialArea->update($validated);
        $potentialArea->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Area potensial berhasil diperbarui.',
                'area' => $potentialArea->toArrayPayload(),
            ]);
        }

        return redirect()
            ->route('dashboard')
            ->with('success', 'Area potensial berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        ExpectedMovePotentialArea $potentialArea
    ): JsonResponse|RedirectResponse {
        abort_if($potentialArea->user_id !== Auth::id(), 403);

        $potentialArea->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Area potensial berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('dashboard')
            ->with('success', 'Area potensial berhasil dihapus.');
    }

    private function nullableTrimmed(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
