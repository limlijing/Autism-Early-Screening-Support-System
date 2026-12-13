<?php

namespace App\Http\Controllers;

use App\Models\Administrator;
use App\Models\QuestionResponse;
use App\Models\RiskCategory;
use App\Models\ScreeningQuestion;
use App\Models\ScreeningRecord;
use App\Models\SystemNotification;
use App\Services\ParentModeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ScreeningController extends Controller
{
    public function start(Request $request): View|RedirectResponse
    {
        $parent = $request->user();
        $child = app(ParentModeService::class)->activeChild($parent);

        if (!$child) {
            return redirect()->route('parent.children')
                ->with('message', 'Please add or select a child before starting an M-CHAT-R screening.')
                ->with('messageType', 'error');
        }

        // Clear any unfinished session answers
        $request->session()->forget(['mchatr_answers', 'mchatr_notes', 'mchatr_saved_id']);

        $latestRecord = ScreeningRecord::where('child_id', $child->child_id)
            ->where('status', 'Completed')
            ->orderByDesc('date_completed')
            ->orderByDesc('screening_id')
            ->first();

        $totalQuestions = ScreeningQuestion::where('is_active', 1)->count();

        return view('screening.start', compact('parent', 'child', 'latestRecord', 'totalQuestions'));
    }

    public function question(Request $request, int $step = 1): View|RedirectResponse
    {
        $parent = $request->user();
        $child = app(ParentModeService::class)->activeChild($parent);

        if (!$child) {
            return redirect()->route('parent.children');
        }

        $questions = ScreeningQuestion::where('is_active', 1)
            ->orderBy('question_number')
            ->get()
            ->values();

        $totalQuestions = $questions->count();
        if ($totalQuestions === 0) {
            abort(500, 'No active questions found in screening_questions table.');
        }

        $step = max(1, min($step, $totalQuestions));
        $currentQuestion = $questions[$step - 1];

        $answers = $request->session()->get('mchatr_answers', []);
        $notes = $request->session()->get('mchatr_notes', []);

        $selectedAnswer = $answers[$currentQuestion->question_number] ?? '';
        $savedNote = $notes[$currentQuestion->question_number] ?? '';
        $answeredCount = count($answers);
        $progressPct = (int) round(($answeredCount / $totalQuestions) * 100);

        return view('screening.mchatr', compact(
            'child',
            'questions',
            'currentQuestion',
            'step',
            'totalQuestions',
            'answers',
            'selectedAnswer',
            'savedNote',
            'progressPct'
        ));
    }

    public function answer(Request $request, int $step): RedirectResponse
    {
        $questions = ScreeningQuestion::where('is_active', 1)
            ->orderBy('question_number')
            ->get()
            ->values();

        $totalQuestions = $questions->count();
        $step = max(1, min($step, $totalQuestions));
        $currentQuestion = $questions[$step - 1];
        $qNum = $currentQuestion->question_number;

        $answers = $request->session()->get('mchatr_answers', []);
        $notes = $request->session()->get('mchatr_notes', []);

        $notes[$qNum] = trim((string) $request->input('note', ''));
        $request->session()->put('mchatr_notes', $notes);

        $answerInput = $request->input('answer');
        if (in_array($answerInput, ['Yes', 'No'], true)) {
            $answers[$qNum] = $answerInput;
            $request->session()->put('mchatr_answers', $answers);
        }

        if ($request->input('action') === 'back') {
            return redirect()->route('parent.screening.question', ['step' => max(1, $step - 1)]);
        }

        if (!isset($answers[$qNum])) {
            return back()->withErrors(['answer' => 'Please select Yes or No before continuing.']);
        }

        if ($step < $totalQuestions) {
            return redirect()->route('parent.screening.question', ['step' => $step + 1]);
        }

        return $this->finalizeScreening($request);
    }

    private function finalizeScreening(Request $request): RedirectResponse
    {
        $parent = $request->user();
        $child = app(ParentModeService::class)->activeChild($parent);

        $questions = ScreeningQuestion::where('is_active', 1)
            ->orderBy('question_number')
            ->get();

        $answers = $request->session()->get('mchatr_answers', []);
        $notes = $request->session()->get('mchatr_notes', []);

        if (count($answers) < $questions->count()) {
            return redirect()->route('parent.screening.question', ['step' => 1]);
        }

        // Prevent duplicate insert on refresh
        if ($request->session()->has('mchatr_saved_id')) {
            return redirect()->route('parent.screening.result', ['record' => $request->session()->get('mchatr_saved_id')]);
        }

        // M-CHAT-R scoring: Yes=1 for items 2, 5, 12; No=1 for all other items
        $reverseQuestions = [2, 5, 12];
        $score = 0;

        foreach ($questions as $q) {
            $ans = $answers[$q->question_number] ?? 'Yes';
            if (in_array($q->question_number, $reverseQuestions, true)) {
                if ($ans === 'Yes') {
                    $score++;
                }
            } else {
                if ($ans === 'No') {
                    $score++;
                }
            }
        }

        if ($score <= 2) {
            $riskLabel = 'Low Risk';
        } elseif ($score <= 7) {
            $riskLabel = 'Moderate Risk';
        } else {
            $riskLabel = 'High Risk';
        }

        $record = DB::transaction(function () use ($parent, $child, $questions, $answers, $notes, $score, $riskLabel) {
            $record = ScreeningRecord::create([
                'child_id' => $child->child_id,
                'parent_user_id' => $parent->user_id,
                'date_completed' => now(),
                'total_score' => $score,
                'risk_level' => $riskLabel,
                'status' => 'Completed',
            ]);

            foreach ($questions as $q) {
                $qNum = $q->question_number;
                QuestionResponse::create([
                    'screening_id' => $record->screening_id,
                    'question_id' => $q->question_id,
                    'answer_value' => $answers[$qNum],
                    'is_active' => 1,
                    'observation_note' => ($notes[$qNum] ?? '') !== '' ? $notes[$qNum] : null,
                ]);
            }

            $message = "M-CHAT-R Screening ({$riskLabel}, Score: {$score}/{$questions->count()}) completed for {$child->child_name}.";

            // Notify Parent
            SystemNotification::create([
                'user_id' => $parent->user_id,
                'message' => $message,
                'notification_type' => 'ScreeningResult',
                'data' => [
                    'screening_id' => $record->screening_id,
                    'child_id' => $child->child_id,
                    'risk_level' => $riskLabel,
                    'score' => $score,
                ],
            ]);

            // Notify Administrators (especially for High Risk / Screening monitoring)
            $adminUserIds = Administrator::pluck('user_id');
            foreach ($adminUserIds as $adminId) {
                SystemNotification::create([
                    'user_id' => $adminId,
                    'message' => "[Parent: {$parent->name}] {$message}",
                    'notification_type' => $riskLabel === 'High Risk' ? 'HighRiskAlert' : 'ScreeningResult',
                    'data' => [
                        'screening_id' => $record->screening_id,
                        'child_id' => $child->child_id,
                        'risk_level' => $riskLabel,
                        'score' => $score,
                    ],
                ]);
            }

            return $record;
        });

        $request->session()->put('mchatr_saved_id', $record->screening_id);

        return redirect()->route('parent.screening.result', ['record' => $record->screening_id]);
    }

    public function result(Request $request, ScreeningRecord $record): View
    {
        $parent = $request->user();
        abort_unless((int) $record->parent_user_id === (int) $parent->user_id, 403);

        $record->load(['child', 'responses.question']);

        $score = (int) $record->total_score;
        $risk = $record->risk_level;
        $riskDatabase = str_replace(' Risk', '', $risk);
        $totalQuestions = max(1, $record->responses->count());

        if ($score <= 2) {
            $pillClass = 'risk-low';
            $nextStepClass = 'next-steps-low';
            $needleAngle = -80 + ($score * 25);
        } elseif ($score <= 7) {
            $pillClass = 'risk-moderate';
            $nextStepClass = 'next-steps-moderate';
            $needleAngle = -18 + (($score - 3) * 9);
        } else {
            $pillClass = 'risk-high';
            $nextStepClass = 'next-steps-high';
            $needleAngle = 30 + ((($score - 8) / 12) * 55);
        }

        $category = RiskCategory::where('risk_label', $risk)->first();

        if ($risk === 'Low Risk') {
            $explanation = 'The screening result indicates a low risk for Autism Spectrum Disorder (ASD). No immediate follow-up testing is needed at this time.';
            $recommendation = $category?->recommendations ?? 'Continue standard developmental monitoring and repeat screening at the recommended age.';
        } elseif ($risk === 'Moderate Risk') {
            $explanation = 'The screening result indicates a moderate risk for Autism Spectrum Disorder (ASD). Additional information is needed to accurately assess your child\'s development profile.';
            $recommendation = $category?->recommendations ?? 'Additional follow-up screening is recommended before further assessment.';
        } else {
            $explanation = 'The screening result indicates a high risk for Autism Spectrum Disorder (ASD). Secondary follow-up questions are not required.';
            $recommendation = $category?->recommendations ?? 'Direct referral for formal diagnostic evaluation is recommended.';
        }

        return view('screening.result', compact(
            'record',
            'score',
            'totalQuestions',
            'risk',
            'riskDatabase',
            'pillClass',
            'nextStepClass',
            'needleAngle',
            'explanation',
            'recommendation'
        ));
    }
}
