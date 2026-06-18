<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Services\NoteAiService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class SummaryController extends Controller
{
    public function __construct(private readonly NoteAiService $noteAiService)
    {
    }

    #[OA\Post(
        path: '/notes/{note}/summary',
        operationId: 'generateNoteSummary',
        tags: ['Notes'],
        summary: 'Generate an AI summary for a note',
        parameters: [
            new OA\Parameter(name: 'note', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Summary generated successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Summary generated successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'id', type: 'integer', example: 1),
                                new OA\Property(property: 'summary', type: 'string', example: 'A concise AI-generated summary.'),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Note not found'),
        ]
    )]
    public function store(Note $note): JsonResponse
    {
        $summary = $this->noteAiService->summarize($note->content);

        $note->forceFill([
            'summary' => $summary,
        ])->save();

        return response()->json([
            'message' => 'Summary generated successfully.',
            'data' => [
                'id' => $note->id,
                'summary' => $summary,
            ],
        ]);
    }
}
