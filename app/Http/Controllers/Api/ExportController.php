<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Locale;
use App\Services\ExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ExportController extends Controller
{
    public function __construct(
        protected ExportService $exportService
    ) {}

    #[OA\Get(
        path: "/export/{locale}",
        summary: "Export translations",
        description: "Export all translations for a specific locale. Optimized for 100k+ records with <500ms response time. Results are cached for performance.",
        tags: ["Export"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "locale",
                in: "path",
                required: true,
                description: "Locale code (e.g., 'en', 'fr', 'de')",
                schema: new OA\Schema(type: "string", example: "en")
            ),
            new OA\Parameter(
                name: "tag",
                in: "query",
                required: false,
                description: "Filter by tag name",
                schema: new OA\Schema(type: "string", example: "web")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Translations exported successfully",
                headers: [
                    new OA\Header(header: "Cache-Control", description: "CDN cache directives", schema: new OA\Schema(type: "string", example: "public, max-age=3600")),
                    new OA\Header(header: "ETag", description: "Entity tag for cache validation", schema: new OA\Schema(type: "string")),
                    new OA\Header(header: "Last-Modified", description: "Last modification timestamp", schema: new OA\Schema(type: "string"))
                ],
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "locale", type: "string", example: "en"),
                        new OA\Property(property: "count", type: "integer", example: 1000),
                        new OA\Property(
                            property: "data",
                            type: "object",
                            description: "Key-value pairs of translations",
                            example: ["welcome_message" => "Welcome!", "goodbye_message" => "Goodbye!"]
                        )
                    ]
                )
            ),
            new OA\Response(response: 404, description: "Locale not found"),
            new OA\Response(response: 401, description: "Unauthenticated")
        ]
    )]
    public function export(Request $request, string $locale): JsonResponse
    {
        $localeModel = Locale::where('code', $locale)->first();

        if (!$localeModel) {
            return response()->json([
                'message' => 'Locale not found',
            ], 404);
        }

        $tagName = $request->query('tag');
        $translations = $this->exportService->exportByLocale($locale, $tagName);
        $lastModified = $this->exportService->getLastModified($locale);

        $response = response()->json([
            'locale' => $locale,
            'count' => count($translations),
            'data' => $translations,
        ]);

        // Add CDN-friendly cache headers
        $response->header('Cache-Control', 'public, max-age=3600');
        $response->header('ETag', md5(json_encode($translations)));

        if ($lastModified) {
            $response->header('Last-Modified', $lastModified);
        }

        return $response;
    }
}
