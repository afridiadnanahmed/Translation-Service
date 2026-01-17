<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LocaleResource;
use App\Models\Locale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class LocaleController extends Controller
{
    #[OA\Get(
        path: "/locales",
        summary: "List all locales",
        description: "Get list of all available locales",
        tags: ["Locales"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: "List of locales",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "data",
                            type: "array",
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: "id", type: "integer", example: 1),
                                    new OA\Property(property: "code", type: "string", example: "en"),
                                    new OA\Property(property: "name", type: "string", example: "English"),
                                    new OA\Property(property: "is_active", type: "boolean", example: true)
                                ]
                            )
                        )
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function index(): AnonymousResourceCollection
    {
        $locales = Locale::orderBy('code')->get();

        return LocaleResource::collection($locales);
    }

    #[OA\Post(
        path: "/locales",
        summary: "Create a locale",
        description: "Create a new locale",
        tags: ["Locales"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["code", "name"],
                properties: [
                    new OA\Property(property: "code", type: "string", maxLength: 10, example: "en"),
                    new OA\Property(property: "name", type: "string", maxLength: 100, example: "English"),
                    new OA\Property(property: "is_active", type: "boolean", example: true)
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Locale created successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "Locale created successfully"),
                        new OA\Property(property: "data", type: "object")
                    ]
                )
            ),
            new OA\Response(response: 422, description: "Validation error"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:10|unique:locales,code',
            'name' => 'required|string|max:100',
            'is_active' => 'boolean',
        ]);

        $locale = Locale::create($validated);

        return response()->json([
            'message' => 'Locale created successfully',
            'data' => new LocaleResource($locale),
        ], 201);
    }

    #[OA\Get(
        path: "/locales/{id}",
        summary: "Get a locale",
        description: "Get a single locale by ID",
        tags: ["Locales"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, description: "Locale ID", schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Locale details",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "data", type: "object")
                    ]
                )
            ),
            new OA\Response(response: 404, description: "Locale not found"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $locale = Locale::find($id);

        if (!$locale) {
            return response()->json([
                'message' => 'Locale not found',
            ], 404);
        }

        return response()->json([
            'data' => new LocaleResource($locale),
        ]);
    }

    #[OA\Put(
        path: "/locales/{id}",
        summary: "Update a locale",
        description: "Update an existing locale",
        tags: ["Locales"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, description: "Locale ID", schema: new OA\Schema(type: "integer"))
        ],
        requestBody: new OA\RequestBody(
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "code", type: "string", maxLength: 10, example: "en"),
                    new OA\Property(property: "name", type: "string", maxLength: 100, example: "English"),
                    new OA\Property(property: "is_active", type: "boolean", example: true)
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Locale updated successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "Locale updated successfully"),
                        new OA\Property(property: "data", type: "object")
                    ]
                )
            ),
            new OA\Response(response: 404, description: "Locale not found"),
            new OA\Response(response: 422, description: "Validation error"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function update(Request $request, int $id): JsonResponse
    {
        $locale = Locale::find($id);

        if (!$locale) {
            return response()->json([
                'message' => 'Locale not found',
            ], 404);
        }

        $validated = $request->validate([
            'code' => 'sometimes|string|max:10|unique:locales,code,' . $id,
            'name' => 'sometimes|string|max:100',
            'is_active' => 'sometimes|boolean',
        ]);

        $locale->update($validated);

        return response()->json([
            'message' => 'Locale updated successfully',
            'data' => new LocaleResource($locale),
        ]);
    }

    #[OA\Delete(
        path: "/locales/{id}",
        summary: "Delete a locale",
        description: "Delete a locale by ID",
        tags: ["Locales"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, description: "Locale ID", schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Locale deleted successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "Locale deleted successfully")
                    ]
                )
            ),
            new OA\Response(response: 404, description: "Locale not found"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $locale = Locale::find($id);

        if (!$locale) {
            return response()->json([
                'message' => 'Locale not found',
            ], 404);
        }

        $locale->delete();

        return response()->json([
            'message' => 'Locale deleted successfully',
        ]);
    }
}
