<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

use App\Models\Deck;
use App\Models\DeckSubmission;
use App\Models\User;

class DeckSubmissionsTest extends TestCase
{
    use RefreshDatabase;

    protected $owner;
    protected $other;
    protected $moderator;
    protected $admin;

    protected $deck;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->other = User::factory()->create();
        $this->moderator = User::factory()->create(['is_moderator' => true]);
        $this->admin = User::factory()->create(['is_admin' => true]);

        $this->deck = Deck::factory()->create([
            'user_id' => $this->owner->id,
            'access' => 'private',
        ]);
    }

    protected function createSubmission(): DeckSubmission
    {
        $submission = new DeckSubmission();
        $submission->deck_id = $this->deck->id;
        $submission->user_id = $this->owner->id;
        $submission->save();

        return $submission;
    }

    public function testOwnerCanSubmitDeck(): void
    {
        $this->actingAs($this->owner)
            ->post('/submissions', ['deck_id' => $this->deck->id])
            ->assertRedirect();

        $this->assertDatabaseHas('deck_submissions', ['deck_id' => $this->deck->id]);
    }

    public function testAdminCanSubmitDeck(): void
    {
        $this->actingAs($this->admin)
            ->post('/submissions', ['deck_id' => $this->deck->id])
            ->assertRedirect();

        $this->assertDatabaseHas('deck_submissions', ['deck_id' => $this->deck->id]);
    }

    public function testCannotSubmitDeckNotOwned(): void
    {
        $this->actingAs($this->other)
            ->post('/submissions', ['deck_id' => $this->deck->id])
            ->assertForbidden();

        $this->assertDatabaseMissing('deck_submissions', ['deck_id' => $this->deck->id]);
    }

    public function testModeratorCannotSubmitDeckNotOwned(): void
    {
        $this->actingAs($this->moderator)
            ->post('/submissions', ['deck_id' => $this->deck->id])
            ->assertForbidden();

        $this->assertDatabaseMissing('deck_submissions', ['deck_id' => $this->deck->id]);
    }

    public function testOwnerCanDeleteSubmission(): void
    {
        $submission = $this->createSubmission();

        $this->actingAs($this->owner)
            ->delete("/submissions/{$submission->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('deck_submissions', ['id' => $submission->id]);
    }

    public function testModeratorCanDeleteSubmission(): void
    {
        $submission = $this->createSubmission();

        $this->actingAs($this->moderator)
            ->delete("/submissions/{$submission->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('deck_submissions', ['id' => $submission->id]);
    }

    public function testCannotDeleteSubmissionOfDeckNotOwned(): void
    {
        $submission = $this->createSubmission();

        $this->actingAs($this->other)
            ->delete("/submissions/{$submission->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('deck_submissions', ['id' => $submission->id]);
    }
}
