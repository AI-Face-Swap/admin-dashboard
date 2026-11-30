<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TemplateGenerationRequest;
use App\Models\AIGeneration;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Server-to-Server (S2S) entrypoints allowing ecosystem backends (BalloneStar,
 * Nayla, Tatlan, StarChannel) to expose HTUT AI templates & generations while
 * HTUT AI remains the single source of truth for pricing, points, and jobs.
 */
class S2STemplateController extends Controller
{
    public function templates(Request $request, TemplateController $controller): JsonResponse
    {
        return $controller->index($request);
    }

    public function categories(TemplateCategoryController $controller): JsonResponse
    {
        return $controller->index();
    }

    public function showTemplate(Request $request, string $slug, TemplateController $controller): JsonResponse
    {
        return $controller->show($request, $slug);
    }

    public function generate(
        TemplateGenerationRequest $request,
        string $slug,
        AITemplateGenerationController $controller,
    ): JsonResponse {
        $response = $controller->store($request, $slug);

        $generationId = $response->getData(true)['generation']['id'] ?? null;
        $sourceProject = $request->attributes->get('s2s_project');

        if ($generationId && $sourceProject) {
            $generation = AIGeneration::find($generationId);
            if ($generation) {
                $meta = is_array($generation->input_metadata) ? $generation->input_metadata : [];
                $meta['source_project'] = $sourceProject;
                $generation->update(['input_metadata' => $meta]);
            }
        }

        return $response;
    }

    public function generations(Request $request, CustomerGenerationController $controller): JsonResponse
    {
        return $controller->index($request);
    }

    public function showGeneration(
        Request $request,
        AIGeneration $generation,
        AIGenerationStatusController $controller,
    ): JsonResponse {
        /** @var Customer|null $customer */
        $customer = $request->user();

        if (! $customer instanceof Customer || $generation->customer_id !== $customer->id) {
            abort(403, 'Unauthorized to access this generation.');
        }

        return $controller->show($generation);
    }

    public function destroyGeneration(
        Request $request,
        AIGeneration $generation,
        AIGenerationStatusController $controller,
    ): JsonResponse {
        /** @var Customer|null $customer */
        $customer = $request->user();

        if (! $customer instanceof Customer || $generation->customer_id !== $customer->id) {
            abort(403, 'Unauthorized to delete this generation.');
        }

        $result = $controller->destroy($generation, $request);

        return $result instanceof JsonResponse
            ? $result
            : response()->json(['message' => 'Generation deleted successfully.']);
    }
}
