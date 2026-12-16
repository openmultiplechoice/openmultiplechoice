<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use App\Models\AnswerChoice;
use App\Models\Session;

class ApiAnswerChoiceController extends Controller
{
    /**
     * For the given questions, return the current user's latest answer
     * per question and the IDs of all questions the user has ever
     * answered incorrectly (in any of their sessions).
     */
    public function indexByQuestionId(Request $request)
    {
        $validated = $request->validate([
            'question_ids' => 'present|array',
            'question_ids.*' => 'integer',
        ]);

        $questionIds = $validated['question_ids'];

        if (empty($questionIds)) {
            return response()->json(['answer_choices' => [], 'ever_incorrect_question_ids' => []]);
        }

        // For all given question IDs, collect the latest answer by ID and
        // add two meta attributes `max_id` (ID of the latest answer) and
        // `ever_incorrect` (1 if any answer was incorrect, else 0; mapped
        // to integers as PostgreSQL has no MAX() for booleans)
        $answerHistory = DB::table('answer_choices')
            ->join('sessions', 'sessions.id', '=', 'answer_choices.session_id')
            ->where('sessions.user_id', Auth::id())
            ->whereIn('answer_choices.question_id', $questionIds)
            ->selectRaw('MAX(answer_choices.id) as max_id')
            ->selectRaw('MAX(CASE WHEN answer_choices.is_correct = FALSE THEN 1 ELSE 0 END) as ever_incorrect')
            ->groupBy('answer_choices.question_id');

        // Join the answer rows back in to get the details of each latest
        // answer, and carry `ever_incorrect` along so that one query
        // answers both questions
        $latestAnswers = DB::table('answer_choices')
            ->joinSub($answerHistory, 'history', 'answer_choices.id', '=', 'history.max_id')
            ->select('answer_choices.question_id', 'answer_choices.is_correct', 'answer_choices.help_used', 'history.ever_incorrect')
            ->get();

        // Every question ever answered incorrectly has a latest answer, so
        // looping over the latest answers finds all of them. Drop the
        // helper column afterwards to keep `answer_choices` unchanged for
        // existing clients.
        $everIncorrectQuestionIds = [];
        foreach ($latestAnswers as $answer) {
            if ($answer->ever_incorrect) {
                $everIncorrectQuestionIds[] = $answer->question_id;
            }
            unset($answer->ever_incorrect);
        }
        // Return the IDs in a stable order, independent of the database's
        // join order
        sort($everIncorrectQuestionIds, SORT_NUMERIC);

        return response()->json([
            'answer_choices' => $latestAnswers,
            'ever_incorrect_question_ids' => $everIncorrectQuestionIds,
        ]);
    }

    public function store(Request $request, Session $session)
    {
        if (Auth::id() != $session->user_id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'question_id' => 'required|integer',
            'answer_id' => 'nullable|integer',
            'help_used' => 'required|boolean',
            'is_correct' => 'required|boolean',
        ]);

        try {
            $answerChoice = DB::transaction(function () use ($validated, $session) {
                return AnswerChoice::updateOrCreate(
                    [
                        'session_id' => $session->id,
                        'question_id' => $validated['question_id'],
                    ],
                    [
                        'answer_id' => $validated['answer_id'] ?? null,
                        'help_used' => $validated['help_used'],
                        'is_correct' => $validated['is_correct'],
                    ]
                );
            }, 3);
        } catch (Throwable $t) {
            abort(500, 'Failed to save answer');
        }

        return response()->json($answerChoice);
    }

    public function destroy(Request $request, Session $session, $answerChoiceId)
    {
        if (Auth::id() != $session->user_id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        // Only delete the answer choice if it belongs to the session
        // checked above, not any answer choice of any user
        $session->answerChoices()->where('id', $answerChoiceId)->delete();

        return response()->noContent();
    }
}
