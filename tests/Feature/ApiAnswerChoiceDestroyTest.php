<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

use App\Models\AnswerChoice;
use App\Models\Deck;
use App\Models\Question;
use App\Models\Session;
use App\Models\User;

class ApiAnswerChoiceDestroyTest extends TestCase
{
    use RefreshDatabase;

    protected $userA;
    protected $userB;

    protected $sessionA;
    protected $sessionB;

    protected $answerChoiceA;
    protected $answerChoiceB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userA = User::factory()->create();
        $this->userB = User::factory()->create();

        $deck = Deck::factory()->create(['user_id' => $this->userA->id, 'access' => 'public-rw']);
        $question = Question::factory()->create();

        $this->sessionA = Session::factory()->create(['user_id' => $this->userA->id, 'deck_id' => $deck->id, 'name' => 'Session A']);
        $this->sessionB = Session::factory()->create(['user_id' => $this->userB->id, 'deck_id' => $deck->id, 'name' => 'Session B']);

        $this->answerChoiceA = AnswerChoice::factory()->create([
            'session_id' => $this->sessionA->id,
            'question_id' => $question->id,
            'is_correct' => true,
            'help_used' => false,
        ]);
        $this->answerChoiceB = AnswerChoice::factory()->create([
            'session_id' => $this->sessionB->id,
            'question_id' => $question->id,
            'is_correct' => true,
            'help_used' => false,
        ]);
    }

    public function testCanDeleteAnswerChoiceOfOwnSession(): void
    {
        $this->actingAs($this->userA)
            ->deleteJson("/api/sessions/{$this->sessionA->id}/answerchoices/{$this->answerChoiceA->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('answer_choices', ['id' => $this->answerChoiceA->id]);
    }

    public function testCannotDeleteAnswerChoiceViaSessionNotOwned(): void
    {
        $this->actingAs($this->userA)
            ->deleteJson("/api/sessions/{$this->sessionB->id}/answerchoices/{$this->answerChoiceB->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('answer_choices', ['id' => $this->answerChoiceB->id]);
    }

    public function testCannotDeleteAnswerChoiceOfOtherSessionViaOwnSession(): void
    {
        // The answer choice ID belongs to user B's session, but the
        // session in the URL is user A's own session
        $this->actingAs($this->userA)
            ->deleteJson("/api/sessions/{$this->sessionA->id}/answerchoices/{$this->answerChoiceB->id}")
            ->assertNoContent();

        $this->assertDatabaseHas('answer_choices', ['id' => $this->answerChoiceB->id]);
        $this->assertDatabaseHas('answer_choices', ['id' => $this->answerChoiceA->id]);
    }
}
