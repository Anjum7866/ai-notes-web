<?php

namespace Tests\Feature;

use App\Models\Note;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoteApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_note(): void
    {
        $response = $this->postJson('/api/notes', [
            'title' => 'Project plan',
            'content' => 'Build a note app with AI search and summaries.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Project plan');

        $this->assertDatabaseHas('notes', [
            'title' => 'Project plan',
        ]);
    }

    public function test_it_updates_a_note(): void
    {
        $note = Note::create([
            'title' => 'Draft',
            'content' => 'First version',
        ]);

        $response = $this->putJson('/api/notes/' . $note->id, [
            'content' => 'Updated version',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.content', 'Updated version');
    }

    public function test_it_lists_notes_with_pagination_metadata(): void
    {
        Note::create(['title' => 'One', 'content' => 'First note']);
        Note::create(['title' => 'Two', 'content' => 'Second note']);
        Note::create(['title' => 'Three', 'content' => 'Third note']);

        $response = $this->getJson('/api/notes?limit=2&page=1');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'last_page', 'per_page', 'total']]);
    }

    public function test_it_returns_validation_errors_for_empty_note_payload(): void
    {
        $response = $this->postJson('/api/notes', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'content']);
    }

    public function test_it_deletes_a_note(): void
    {
        $note = Note::create([
            'title' => 'Remove me',
            'content' => 'This note should be deleted',
        ]);

        $response = $this->deleteJson('/api/notes/' . $note->id);

        $response->assertNoContent();

        $this->assertDatabaseMissing('notes', [
            'id' => $note->id,
        ]);
    }
}
