<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Services\NoteAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class SearchController extends Controller
{
    public function __construct(private readonly NoteAiService $noteAiService)
    {
    }

    #[OA\Get(
        path: '/notes/search',
        operationId: 'searchNotes',
        tags: ['Notes'],
        summary: 'Semantic search for notes',
        parameters: [
            new OA\Parameter(name: 'query', in: 'query', required: true, schema: new OA\Schema(type: 'string', example: 'meeting action items')),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'limit', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, example: 10)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Search completed successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Semantic search completed successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(
                                type: 'object',
                                properties: [
                                    new OA\Property(property: 'score', type: 'number', format: 'float', example: 0.9182),
                                    new OA\Property(property: 'note', ref: '#/components/schemas/Note'),
                                ]
                            )
                        ),
                        new OA\Property(property: 'meta', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:2'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = trim($validated['query']);
        $notes = Note::query()->latest()->get();

        $ranked = $notes->map(function (Note $note) use ($query) {
            if ($note->embedding === null) {
                $note->forceFill([
                    'embedding' => $this->noteAiService->embedding($note->title . ' ' . $note->content),
                ])->saveQuietly();
            }

            return [
                'note' => $note,
                'score' => $this->noteAiService->semanticScore($query, $note),
            ];
        })->sortByDesc('score')->values();

        $perPage = $validated['limit'] ?? 10;
        $page = $validated['page'] ?? 1;
        $total = $ranked->count();
        $results = $ranked->slice(($page - 1) * $perPage, $perPage)->values();

        return response()->json([
            'message' => 'Semantic search completed successfully.',
            'data' => $results->map(function (array $item) {
                return [
                    'score' => round($item['score'], 4),
                    'note' => [
                        'id' => $item['note']->id,
                        'title' => $item['note']->title,
                        'content' => $item['note']->content,
                        'summary' => $item['note']->summary,
                        'created_at' => optional($item['note']->created_at)->toISOString(),
                        'updated_at' => optional($item['note']->updated_at)->toISOString(),
                    ],
                ];
            })->all(),
            'meta' => [
                'current_page' => $page,
                'last_page' => (int) max(1, (int) ceil($total / $perPage)),
                'per_page' => $perPage,
                'total' => $total,
                'query' => $query,
            ],
        ]);
    }
}
