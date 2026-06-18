<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNoteRequest;
use App\Http\Requests\UpdateNoteRequest;
use App\Models\Note;
use App\Services\NoteAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class NoteController extends Controller
{
    public function __construct(private readonly NoteAiService $noteAiService)
    {
    }

    #[OA\Get(
        path: '/notes',
        operationId: 'listNotes',
        tags: ['Notes'],
        summary: 'Get a paginated list of notes',
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'limit', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, example: 10)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Notes retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Notes retrieved successfully.'),
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Note')),
                        new OA\Property(property: 'meta', ref: '#/components/schemas/NotePaginationMeta'),
                    ]
                )
            ),
        ]
    )]

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $notes = Note::query()->latest()->paginate(
            perPage: $validated['limit'] ?? 10,
            columns: ['*'],
            pageName: 'page',
            page: $validated['page'] ?? null
        );

        return response()->json([
            'message' => 'Notes retrieved successfully.',
            'data' => collect($notes->items())->map(fn (Note $note) => $this->formatNote($note))->all(),
            'meta' => [
                'current_page' => $notes->currentPage(),
                'last_page' => $notes->lastPage(),
                'per_page' => $notes->perPage(),
                'total' => $notes->total(),
            ],
        ]);
    }

    #[OA\Post(
        path: '/notes',
        operationId: 'createNote',
        tags: ['Notes'],
        summary: 'Create a note',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'content'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Project plan'),
                    new OA\Property(property: 'content', type: 'string', example: 'Build an AI-powered notes app.'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Note created successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Note created successfully.'),
                        new OA\Property(property: 'data', ref: '#/components/schemas/Note'),
                    ]
                )
            ),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function store(StoreNoteRequest $request): JsonResponse
    {
        $note = Note::create($request->validated());

        $note->forceFill([
            'embedding' => $this->noteAiService->embedding($note->title . ' ' . $note->content),
        ])->save();

        return response()->json([
            'message' => 'Note created successfully.',
            'data' => $this->formatNote($note->fresh()),
        ], 201);
    }

    #[OA\Get(
        path: '/notes/{note}',
        operationId: 'showNote',
        tags: ['Notes'],
        summary: 'Get a single note',
        parameters: [
            new OA\Parameter(name: 'note', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Note retrieved successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Note retrieved successfully.'),
                        new OA\Property(property: 'data', ref: '#/components/schemas/Note'),
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Note not found'),
        ]
    )]
    public function show(Note $note): JsonResponse
    {
        return response()->json([
            'message' => 'Note retrieved successfully.',
            'data' => $this->formatNote($note),
        ]);
    }

    #[OA\Put(
        path: '/notes/{note}',
        operationId: 'updateNote',
        tags: ['Notes'],
        summary: 'Update a note',
        parameters: [
            new OA\Parameter(name: 'note', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Updated project plan'),
                    new OA\Property(property: 'content', type: 'string', example: 'Updated note content.'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Note updated successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Note updated successfully.'),
                        new OA\Property(property: 'data', ref: '#/components/schemas/Note'),
                    ]
                )
            ),
            new OA\Response(response: 422, description: 'Validation error'),
            new OA\Response(response: 404, description: 'Note not found'),
        ]
    )]
    public function update(UpdateNoteRequest $request, Note $note): JsonResponse
    {
        $data = $request->validated();

        if ($data === []) {
            return response()->json(['message' => 'At least one field is required for update.'], 422);
        }

        $contentChanged = array_key_exists('content', $data) && $data['content'] !== $note->content;

        $note->fill($data);

        if ($contentChanged) {
            $note->summary = null;
            $note->embedding = $this->noteAiService->embedding($note->title . ' ' . $note->content);
        }

        $note->save();

        return response()->json([
            'message' => 'Note updated successfully.',
            'data' => $this->formatNote($note->fresh()),
        ]);
    }

    #[OA\Delete(
        path: '/notes/{note}',
        operationId: 'deleteNote',
        tags: ['Notes'],
        summary: 'Delete a note',
        parameters: [
            new OA\Parameter(name: 'note', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Note deleted successfully'),
            new OA\Response(response: 404, description: 'Note not found'),
        ]
    )]
    public function destroy(Note $note): Response
    {
        $note->delete();

        return response()->noContent();
    }

    private function formatNote(Note $note): array
    {
        return [
            'id' => $note->id,
            'title' => $note->title,
            'content' => $note->content,
            'summary' => $note->summary,
            'created_at' => optional($note->created_at)->toISOString(),
            'updated_at' => optional($note->updated_at)->toISOString(),
        ];
    }
}
