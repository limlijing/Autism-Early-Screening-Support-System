<?php

namespace App\Http\Controllers;

use App\Models\Administrator;
use App\Models\QuestionResponse;
use App\Models\ScreeningQuestion;
use App\Models\ScreeningRecord;
use App\Models\ScreeningResult;
use App\Models\SystemNotification;
use App\Services\ParentModeService;
use App\Services\ParentNotificationService;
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

        $latestRecord = ScreeningRecord::with('result')
            ->where('ChildID', $child->ChildID)
            ->where('Sstatus', 'Completed')
            ->orderByDesc('SscreeningDate')
            ->orderByDesc('ScreeningID')
            ->first();

        $totalQuestions = ScreeningQuestion::where('SQactiveStatus', 1)->count();

        return view('screening.start', compact('parent', 'child', 'latestRecord', 'totalQuestions'));
    }

    public function question(Request $request, int $step = 1): View|RedirectResponse
    {
        $parent = $request->user();
        $child = app(ParentModeService::class)->activeChild($parent);

        if (!$child) {
            return redirect()->route('parent.children');
        }

        $questions = ScreeningQuestion::where('SQactiveStatus', 1)
            ->orderBy('QuestionNumber')
            ->get()
            ->values();

        $totalQuestions = $questions->count();
        if ($totalQuestions === 0) {
            abort(500, 'No active questions found in Screening_Question table.');
        }

        $step = max(1, min($step, $totalQuestions));
        $currentQuestion = $questions[$step - 1];

        $answers = $request->session()->get('mchatr_answers', []);
        $notes = $request->session()->get('mchatr_notes', []);

        $selectedAnswer = $answers[$currentQuestion->QuestionNumber] ?? '';
        $savedNote = $notes[$currentQuestion->QuestionNumber] ?? '';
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
        $questions = ScreeningQuestion::where('SQactiveStatus', 1)
            ->orderBy('QuestionNumber')
            ->get()
            ->values();

        $totalQuestions = $questions->count();
        $step = max(1, min($step, $totalQuestions));
        $currentQuestion = $questions[$step - 1];
        $qNum = $currentQuestion->QuestionNumber;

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

        $questions = ScreeningQuestion::where('SQactiveStatus', 1)
            ->orderBy('QuestionNumber')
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
            $ans = $answers[$q->QuestionNumber] ?? 'Yes';
            if (in_array($q->QuestionNumber, $reverseQuestions, true)) {
                if ($ans === 'Yes') {
                    $score++;
                }
            } else {
                if ($ans === 'No') {
                    $score++;
                }
            }
        }

        // PDF Data Dictionary p. 67: SRriskLevel values are Low, Moderate, or High
        if ($score <= 2) {
            $riskLevel = 'Low';
            $riskLabel = 'Low Risk';
        } elseif ($score <= 7) {
            $riskLevel = 'Moderate';
            $riskLabel = 'Moderate Risk';
        } else {
            $riskLevel = 'High';
            $riskLabel = 'High Risk';
        }

        $record = DB::transaction(function () use ($parent, $child, $questions, $answers, $notes, $score, $riskLevel, $riskLabel) {
            $record = ScreeningRecord::create([
                'ChildID' => $child->ChildID,
                'SscreeningDate' => now(),
                'Sstatus' => 'Completed',
            ]);

            ScreeningResult::create([
                'ScreeningID' => $record->ScreeningID,
                'SRscore' => $score,
                'SRriskLevel' => $riskLevel,
            ]);

            foreach ($questions as $q) {
                $qNum = $q->QuestionNumber;
                $note = mb_substr((string) ($notes[$qNum] ?? ''), 0, 255);
                QuestionResponse::create([
                    'ScreeningID' => $record->ScreeningID,
                    'QuestionID' => $q->QuestionID,
                    'SAanswerValue' => $answers[$qNum],
                    'AnswerNote' => $note !== '' ? $note : null,
                ]);
            }

            $message = "M-CHAT-R Screening ({$riskLabel}, Score: {$score}/{$questions->count()}) completed for {$child->Cname}.";

            // Notify Administrators (in-app)
            $adminUserIds = Administrator::pluck('UserID');
            foreach ($adminUserIds as $adminId) {
                SystemNotification::create([
                    'UserID' => $adminId,
                    'NotificationMessage' => "[Parent: {$parent->name}] {$message}",
                    'NotificationDate' => now(),
                ]);
            }

            return $record;
        });

        // Notify Parent (in-app Notification + Email to Parent.Pemail)
        $parentMessage = "M-CHAT-R Screening ({$riskLabel}, Score: {$score}/{$questions->count()}) completed for {$child->Cname}.";
        app(ParentNotificationService::class)->notifyParent(
            recipient: $parent,
            message: $parentMessage,
            subject: "AESS Screening Result for {$child->Cname} ({$riskLabel})",
            actionUrl: route('parent.screening.result', ['record' => $record->ScreeningID]),
            actionLabel: 'View Screening Result',
        );

        $request->session()->put('mchatr_saved_id', $record->ScreeningID);

        return redirect()->route('parent.screening.result', ['record' => $record->ScreeningID]);
    }

    public function result(Request $request, ScreeningRecord $record): View
    {
        $parent = $request->user();
        $record->load(['child', 'result', 'responses.question']);

        abort_unless($record->child && $record->child->Pemail === $parent->parentProfile->Pemail, 403);

        $score = (int) ($record->result?->SRscore ?? 0);
        $riskDatabase = $record->result?->SRriskLevel ?? 'Low';
        $risk = str_ends_with($riskDatabase, 'Risk') ? $riskDatabase : ($riskDatabase . ' Risk');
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

        if ($riskDatabase === 'Low') {
            $explanation = 'The screening result indicates a low risk for Autism Spectrum Disorder (ASD). No immediate follow-up testing is needed at this time.';
            $recommendation = 'Low risk for Autism Spectrum Disorder (ASD). Continue routine monitoring of your child development.';
        } elseif ($riskDatabase === 'Moderate') {
            $explanation = 'The screening result indicates a moderate risk for Autism Spectrum Disorder (ASD). Additional information is needed to accurately assess your child\'s development profile.';
            $recommendation = 'Moderate risk. A follow-up M-CHAT-R/F interview is recommended, and you should discuss the results with a doctor or a child development specialist.';
        } else {
            $explanation = 'The screening result indicates a high risk for Autism Spectrum Disorder (ASD). Secondary follow-up questions are not required.';
            $recommendation = 'High risk. Please refer your child immediately to a paediatrician or a child development clinic for further diagnostic evaluation.';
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
