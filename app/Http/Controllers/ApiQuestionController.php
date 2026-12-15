<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use App\Models\Answer;
use App\Models\Deck;
use App\Models\Question;

class ApiQuestionController extends Controller
{
    public function index()
    {
        return Question::with('images')->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'text' => 'nullable|string|max:6000',
            'answers' => 'nullable|array',
            'answers.*' => 'integer',
        ]);

        $question = new Question();
        $question->text = $validated['text'] ?? null;

        $question->save();

        $answers = Answer::find($validated['answers'] ?? []);
        $question->answers()->saveMany($answers);

        return response()->json($question);
    }

    public function show($id)
    {
        $question = Question::with('answers', 'images', 'case')->find($id);

        // Get count of personal / bookmarked decks of the current user that include this question
        $question->add_to_deck_included_count = Question::getAddToDeckCountForUser(
            [$question->id],
            Auth::user()
        )[$question->id] ?? 0;

        return response()->json($question);
    }

    public function showByLegacyId(Request $request)
    {
        $legacy_question_id = $request->get('id');
        $question = Question::where('legacy_question_id', '=', $legacy_question_id)->first();

        abort_unless($question, 404);

        return response()->json($question);
    }

    public function indexAddToDeckCandidates(Question $question)
    {
        $user = Auth::user();

        $personalDeckIds = Deck::query()
            ->select('id')
            ->personalDecksBy($user);

        $bookmarkedWritableDeckIds = Deck::query()
            ->select('decks.id')
            ->join('deck_bookmark', 'decks.id', '=', 'deck_bookmark.deck_id')
            ->where('deck_bookmark.user_id', $user->id)
            ->where('decks.access', 'public-rw');

        $candidateDeckIds = $personalDeckIds->union($bookmarkedWritableDeckIds);

        $decks = Deck::query()
            ->select('decks.id', 'decks.name', 'decks.module_id')
            ->whereIn('decks.id', $candidateDeckIds)
            // Only check for the given question: loading all question IDs
            // of all decks would exhaust memory with many decks
            ->withExists(['questions as has_question' => function ($query) use ($question) {
                $query->where('questions.id', $question->id);
            }])
            ->get();

        return response()->json($decks);
    }

    public function update(Request $request, Question $question)
    {
        $validated = $request->validate([
            'text' => 'sometimes|nullable|string|max:6000',
            'hint' => 'sometimes|nullable|string|max:2000',
            'comment' => 'sometimes|nullable|string|max:2000',
            'type' => 'sometimes|nullable|string|in:mc,card',
            'correct_answer_id' => 'sometimes|nullable|integer|exists:answers,id',
            'is_invalid' => 'sometimes|boolean',
            'needs_review' => 'sometimes|boolean',
            'case_id' => 'sometimes|nullable|integer|exists:cases,id',
            'answers' => 'sometimes|nullable|array',
            'answers.*.id' => 'required|integer',
        ]);

        // Store the original correct_answer_id before filling the model with new data
        $originalCorrectAnswerId = $question->correct_answer_id;

        try {
            DB::transaction(function () use ($validated, $question, $originalCorrectAnswerId) {
                $question->fill($validated);

                if (!empty($validated['answers'])) {
                    $answerIds = array_map(function ($a) {
                        return $a['id'];
                    }, $validated['answers']);

                    $answers = Answer::findMany($answerIds);
                    $question->answers()->saveMany($answers);
                }

                $question->save();

                // Only update answer choices if the correct_answer_id has changed
                if ($originalCorrectAnswerId !== $question->correct_answer_id) {
                    // Update all answer choices for this question as the correct answer has been changed
                    DB::statement(
                        'UPDATE answer_choices SET is_correct = CASE WHEN answer_id = ? THEN TRUE ELSE FALSE END WHERE question_id = ?',
                        [$question->correct_answer_id, $question->id]
                    );
                }
            });
        } catch (\Throwable $t) {
            Log::error('Failed to update question: ' . $t->getMessage());
            abort(500, 'Failed to update question');
        }

        return response()->json($question);
    }
}
