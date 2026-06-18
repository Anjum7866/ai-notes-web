<?php

namespace App\Swagger;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'AI Notes API',
    description: 'Notes CRUD, semantic search, and AI summary endpoints.'
)]
#[OA\Server(
    url: '/api',
    description: 'Local API server'
)]
#[OA\Schema(
    schema: 'Note',
    type: 'object',
    required: ['id', 'title', 'content'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'title', type: 'string', example: 'Project plan'),
        new OA\Property(property: 'content', type: 'string', example: 'Build an AI-powered notes app.'),
        new OA\Property(property: 'summary', type: 'string', nullable: true, example: 'A short summary of the note.'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', nullable: true),
    ]
)]
#[OA\Schema(
    schema: 'NotePaginationMeta',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer', example: 1),
        new OA\Property(property: 'last_page', type: 'integer', example: 3),
        new OA\Property(property: 'per_page', type: 'integer', example: 10),
        new OA\Property(property: 'total', type: 'integer', example: 24),
    ]
)]
final class ApiDocumentation
{
}
