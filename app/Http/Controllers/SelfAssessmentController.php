<?php

namespace App\Http\Controllers;

use App\Data\Exercises\RubricCriterion;
use App\Data\Exercises\SpeakingContent;
use App\Data\Exercises\WritingContent;
use App\Enums\AttemptStatus;
use App\Grading\AttemptPayload;
use App\Models\ExerciseAttempt;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

/**
 * Step two of writing and speaking: the learner, who has now seen the rubric
 * and the model answer, scores themselves one criterion at a time.
 *
 * Only the owner can read or score an attempt (anyone else gets a 404, so
 * the attempt's existence is not leaked) and an attempt is scored once.
 */
class SelfAssessmentController extends Controller
{
    /**
     * Resume step two: the same rubric, model answer, feedback and
     * explanation step one returned, for the learner's own attempt that is
     * still waiting for its points. Reading it changes nothing.
     */
    public function show(#[CurrentUser] User $user, int $attempt): JsonResponse
    {
        $row = ExerciseAttempt::query()
            ->whereBelongsTo($user)
            ->whereKey($attempt)
            ->with('exercise')
            ->firstOrFail();

        // A revoked level stops serving the rubric and the model answer.
        $this->authorize('study', $row->exercise->lesson->unit->level);

        abort_unless($row->status === AttemptStatus::AwaitingSelfAssessment, 409, trans('validation.exercise.already_assessed'));

        return response()->json(AttemptPayload::selfAssessment($row, $row->exercise, $user));
    }

    public function store(Request $request, #[CurrentUser] User $user, int $attempt): JsonResponse
    {
        return DB::transaction(function () use ($request, $user, $attempt): JsonResponse {
            $row = ExerciseAttempt::query()
                ->whereBelongsTo($user)
                ->whereKey($attempt)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($row->status === AttemptStatus::AwaitingSelfAssessment, 409, trans('validation.exercise.already_assessed'));

            $rubric = $this->rubricOf($row);
            $criteria = $this->validatedCriteria($request, $rubric);
            $total = RubricCriterion::total($rubric);

            $row->forceFill([
                'status' => AttemptStatus::SelfAssessed,
                'score' => intdiv(100 * array_sum($criteria), $total),
                'feedback' => [...($row->feedback ?? []), 'criteria' => $criteria],
            ])->save();

            return response()->json([
                'attempt' => AttemptPayload::attempt($row),
                'criteria' => $criteria,
            ]);
        });
    }

    /**
     * The rubric as it stands now: points are checked against the current
     * `max_points`, and the points kept in `feedback` describe themselves.
     *
     * @return list<RubricCriterion>
     */
    private function rubricOf(ExerciseAttempt $attempt): array
    {
        $content = $attempt->exercise->content;

        return match (true) {
            $content instanceof WritingContent, $content instanceof SpeakingContent => $content->rubric,
            default => throw new InvalidArgumentException('Only writing and speaking are self-assessed.'),
        };
    }

    /**
     * Every rubric key once, an integer from 0 to its `max_points`, and no
     * other key.
     *
     * @param  list<RubricCriterion>  $rubric
     * @return array<string, int>
     */
    private function validatedCriteria(Request $request, array $rubric): array
    {
        $rules = ['criteria' => ['required', 'array']];

        foreach ($rubric as $criterion) {
            $rules["criteria.{$criterion->key}"] = ['required', 'integer', 'min:0', "max:{$criterion->max_points}"];
        }

        $validator = Validator::make($request->all(), $rules);

        $validator->after(function ($validator) use ($request, $rubric): void {
            $known = array_map(fn (RubricCriterion $criterion): string => $criterion->key, $rubric);
            $given = $request->input('criteria');

            if (is_array($given) && array_diff(array_map('strval', array_keys($given)), $known) !== []) {
                $validator->errors()->add('criteria', trans('validation.exercise.unknown_criteria'));
            }
        });

        $validated = $validator->validate();

        $points = [];
        foreach ($rubric as $criterion) {
            $points[$criterion->key] = (int) $validated['criteria'][$criterion->key];
        }

        return $points;
    }
}
