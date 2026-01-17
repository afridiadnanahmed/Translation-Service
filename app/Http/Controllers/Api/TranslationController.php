<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchTranslationRequest;
use App\Http\Requests\StoreTranslationRequest;
use App\Http\Requests\UpdateTranslationRequest;
use App\Http\Resources\TranslationCollection;
use App\Http\Resources\TranslationResource;
use App\Services\ExportService;
use App\Services\TranslationService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class TranslationController extends Controller
{
    public function __construct(
        protected TranslationService $translationService,
        protected ExportService $exportService
    ) {}

    #[OA\Get(
        path: "/translations",
        summary: "List all translations",
        description: "Get paginated list of all translations",
        tags: ["Translations"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "per_page", in: "query", description: "Items per page", schema: new OA\Schema(type: "integer", default: 15))
        ],
        responses: [
            new OA\Response(response: 200, description: "List of translations"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function index(): TranslationCollection
    {
        $translations = $this->translationService->getAllPaginated(
            request()->get('per_page', 15)
        );

        return new TranslationCollection($translations);
    }

    #[OA\Post(
        path: "/translations",
        summary: "Create a translation",
        description: "Create a new translation entry",
        tags: ["Translations"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["key", "locale_id", "value"],
                properties: [
                    new OA\Property(property: "key", type: "string", example: "welcome_message"),
                    new OA\Property(property: "locale_id", type: "integer", example: 1),
                    new OA\Property(property: "value", type: "string", example: "Welcome!"),
                    new OA\Property(property: "tags", type: "array", items: new OA\Items(type: "integer"))
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Translation created"),
            new OA\Response(response: 422, description: "Validation error"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function store(StoreTranslationRequest $request): JsonResponse
    {
        $translation = $this->translationService->create($request->validated());

        $this->exportService->invalidateCache($translation->locale->code);

        return response()->json([
            'message' => 'Translation created successfully',
            'data' => new TranslationResource($translation),
        ], 201);
    }

    #[OA\Get(
        path: "/translations/{id}",
        summary: "Get a translation",
        description: "Get a single translation by ID",
        tags: ["Translations"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(response: 200, description: "Translation details"),
            new OA\Response(response: 404, description: "Translation not found"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $translation = $this->translationService->find($id);

        if (!$translation) {
            return response()->json([
                'message' => 'Translation not found',
            ], 404);
        }

        return response()->json([
            'data' => new TranslationResource($translation),
        ]);
    }

    #[OA\Put(
        path: "/translations/{id}",
        summary: "Update a translation",
        description: "Update an existing translation",
        tags: ["Translations"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))
        ],
        requestBody: new OA\RequestBody(
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "key", type: "string"),
                    new OA\Property(property: "locale_id", type: "integer"),
                    new OA\Property(property: "value", type: "string"),
                    new OA\Property(property: "tags", type: "array", items: new OA\Items(type: "integer"))
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Translation updated"),
            new OA\Response(response: 404, description: "Translation not found"),
            new OA\Response(response: 422, description: "Validation error"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function update(UpdateTranslationRequest $request, int $id): JsonResponse
    {
        $translation = $this->translationService->find($id);

        if (!$translation) {
            return response()->json([
                'message' => 'Translation not found',
            ], 404);
        }

        $oldLocaleCode = $translation->locale->code;
        $updatedTranslation = $this->translationService->update($id, $request->validated());

        $this->exportService->invalidateCache($oldLocaleCode);
        if ($updatedTranslation->locale->code !== $oldLocaleCode) {
            $this->exportService->invalidateCache($updatedTranslation->locale->code);
        }

        return response()->json([
            'message' => 'Translation updated successfully',
            'data' => new TranslationResource($updatedTranslation),
        ]);
    }

    #[OA\Delete(
        path: "/translations/{id}",
        summary: "Delete a translation",
        description: "Delete a translation by ID",
        tags: ["Translations"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(response: 200, description: "Translation deleted"),
            new OA\Response(response: 404, description: "Translation not found"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $translation = $this->translationService->find($id);

        if (!$translation) {
            return response()->json([
                'message' => 'Translation not found',
            ], 404);
        }

        $localeCode = $translation->locale->code;
        $this->translationService->delete($id);

        $this->exportService->invalidateCache($localeCode);

        return response()->json([
            'message' => 'Translation deleted successfully',
        ]);
    }

    #[OA\Get(
        path: "/translations/search",
        summary: "Search translations",
        description: "Search translations by key, value, locale, or tag",
        tags: ["Translations"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "key", in: "query", schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "value", in: "query", schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "locale_id", in: "query", schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "locale_code", in: "query", schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "tag_id", in: "query", schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "tag", in: "query", schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "per_page", in: "query", schema: new OA\Schema(type: "integer", default: 15))
        ],
        responses: [
            new OA\Response(response: 200, description: "Search results"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function search(SearchTranslationRequest $request): TranslationCollection
    {
        $validated = $request->validated();
        $perPage = isset($validated['per_page']) ? (int) $validated['per_page'] : 15;
        unset($validated['per_page']);

        $translations = $this->translationService->search($validated, $perPage);

        return new TranslationCollection($translations);
    }
}
