<?php

use App\Enums\CefrLevel;
use App\Enums\LessonStatus;
use App\Enums\LevelState;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Level;
use App\Models\Unit;
use App\Models\User;
use App\Study\StudyProgress;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Finds or creates the lesson `a1.u03.l02` (level, unit and lesson), so a test
 * can describe a course in one line per lesson.
 */
function studyLesson(string $level = 'A1', int $unit = 1, int $position = 1): Lesson
{
    $code = CefrLevel::from($level);
    $levelRow = Level::query()->where('key', strtolower($level))->first()
        ?? Level::factory()->code($code)->create();

    $unitKey = sprintf('%s.u%02d', strtolower($level), $unit);
    $unitRow = Unit::query()->where('key', $unitKey)->first()
        ?? Unit::factory()->for($levelRow)->create(['key' => $unitKey, 'position' => $unit]);

    $lessonKey = sprintf('%s.l%02d', $unitKey, $position);

    return Lesson::query()->where('key', $lessonKey)->first()
        ?? Lesson::factory()->for($unitRow)->create(['key' => $lessonKey, 'position' => $position]);
}

function study(User $user): StudyProgress
{
    return new StudyProgress($user);
}

function summaryFor(User $user, string $level): object
{
    return study($user)->levelSummaries()->first(fn ($summary) => $summary->level->code->value === $level);
}

describe('recording progress', function () {
    test('opening a lesson creates one in-progress row however often it is opened', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();

        foreach (range(1, 3) as $ignored) {
            study($user)->recordView($lesson);
        }

        $rows = LessonProgress::query()->where('user_id', $user->id)->where('lesson_id', $lesson->id)->get();

        expect($rows)->toHaveCount(1)
            ->and($rows->first()->status)->toBe(LessonStatus::InProgress)
            ->and($rows->first()->last_viewed_at)->not->toBeNull()
            ->and($rows->first()->completed_at)->toBeNull();
    });

    test('opening touches last_viewed_at', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();

        $this->travelTo(now()->subDay());
        study($user)->recordView($lesson);
        $this->travelBack();
        study($user)->recordView($lesson);

        expect(LessonProgress::query()->sole()->last_viewed_at->isToday())->toBeTrue();
    });

    test('a completed lesson stays completed when it is opened again', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();

        study($user)->complete($lesson);
        study($user)->recordView($lesson);

        $row = LessonProgress::query()->sole();

        expect($row->status)->toBe(LessonStatus::Completed)
            ->and($row->completed_at)->not->toBeNull();
    });

    test('completing creates the row when the lesson was never opened', function () {
        $user = User::factory()->create();

        study($user)->complete(studyLesson());

        expect(LessonProgress::query()->sole()->status)->toBe(LessonStatus::Completed);
    });

    test('completing twice keeps the first completion time', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();

        $this->travelTo(now()->subDays(2));
        study($user)->complete($lesson);
        $this->travelBack();
        study($user)->complete($lesson);

        expect(LessonProgress::query()->sole()->completed_at->isToday())->toBeFalse();
    });

    test('undo sets the lesson back to in progress and clears the completion time', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();

        study($user)->complete($lesson);
        study($user)->undo($lesson);
        study($user)->undo($lesson);

        $row = LessonProgress::query()->sole();

        expect($row->status)->toBe(LessonStatus::InProgress)
            ->and($row->completed_at)->toBeNull();
    });

    test('undo on a lesson with no progress creates nothing', function () {
        study(User::factory()->create())->undo(studyLesson());

        expect(LessonProgress::query()->count())->toBe(0);
    });

    test('progress belongs to the learner who made it', function () {
        [$ana, $ben] = User::factory()->count(2)->create();
        $lesson = studyLesson();

        study($ana)->complete($lesson);

        expect(study($ben)->continueLesson()?->is($lesson))->toBeTrue()
            ->and(LessonProgress::query()->where('user_id', $ben->id)->count())->toBe(0);
    });

    test('progress rows go when the learner is deleted', function () {
        $user = User::factory()->create();
        study($user)->recordView(studyLesson());

        $user->delete();

        expect(LessonProgress::query()->count())->toBe(0);
    });

    test('the same learner and lesson cannot have two rows', function () {
        $row = LessonProgress::factory()->create();

        expect(fn () => DB::transaction(
            fn () => LessonProgress::factory()->create(['user_id' => $row->user_id, 'lesson_id' => $row->lesson_id]),
        ))->toThrow(QueryException::class);
    });

    test('relations lead from the learner and the lesson to their progress', function () {
        $row = LessonProgress::factory()->create();

        expect($row->user->lessonProgress->first()->is($row))->toBeTrue()
            ->and($row->lesson->progress->first()->is($row))->toBeTrue();
    });
});

describe('the continue lesson', function () {
    test('a learner with no progress continues at the first lesson of the course', function () {
        $user = User::factory()->create();
        studyLesson('A1', 2, 1);
        studyLesson('A1', 1, 2);
        $first = studyLesson('A1', 1, 1);
        studyLesson('A2', 1, 1);

        expect(study($user)->continueLesson()?->is($first))->toBeTrue();
    });

    test('the lesson opened last wins over the course order', function () {
        $user = User::factory()->create();
        $earlier = studyLesson('A1', 1, 1);
        $later = studyLesson('A1', 3, 2);

        $this->travelTo(now()->subHour());
        study($user)->recordView($later);
        $this->travelBack();
        study($user)->recordView($earlier);

        expect(study($user)->continueLesson()?->is($earlier))->toBeTrue();

        $this->travel(1)->minute();
        study($user)->recordView($later);

        expect(study($user)->continueLesson()?->is($later))->toBeTrue();
    });

    test('with everything opened completed it is the next lesson in course order', function () {
        $user = User::factory()->create();
        $lessons = collect([1, 2, 3, 4])->map(fn (int $position) => studyLesson('A1', 1, $position));

        $lessons->take(3)->each(fn (Lesson $lesson) => study($user)->complete($lesson));

        expect(study($user)->continueLesson()?->is($lessons[3]))->toBeTrue();
    });

    test('the next lesson crosses level boundaries', function () {
        $user = User::factory()->create();
        $lastOfA1 = studyLesson('A1', 1, 1);
        $firstOfA2 = studyLesson('A2', 1, 1);

        study($user)->complete($lastOfA1);

        expect(study($user)->continueLesson()?->is($firstOfA2))->toBeTrue();
    });

    test('a lesson undone to in progress is a continue candidate again', function () {
        $user = User::factory()->create();
        $first = studyLesson('A1', 1, 1);
        studyLesson('A1', 1, 2);

        study($user)->complete($first);
        study($user)->undo($first);

        expect(study($user)->continueLesson()?->is($first))->toBeTrue();
    });

    test('it is null when every lesson is completed', function () {
        $user = User::factory()->create();

        foreach ([1, 2] as $position) {
            study($user)->complete(studyLesson('A1', 1, $position));
        }

        expect(study($user)->continueLesson())->toBeNull();
    });

    test('it is null when there are no lessons', function () {
        expect(study(User::factory()->create())->continueLesson())->toBeNull();
    });

    test('it comes with its unit and level loaded', function () {
        $user = User::factory()->create();
        studyLesson();

        $lesson = study($user)->continueLesson();

        expect($lesson->relationLoaded('unit'))->toBeTrue()
            ->and($lesson->unit->relationLoaded('level'))->toBeTrue();
    });

    test('archived lessons, units and levels are never offered', function () {
        $user = User::factory()->create();
        $archivedLesson = studyLesson('A1', 1, 1);
        $archivedUnit = studyLesson('A1', 2, 1);
        $archivedLevel = studyLesson('A2', 1, 1);
        $open = studyLesson('B1', 1, 1);

        study($user)->recordView($archivedLesson);
        $archivedLesson->archive();
        $archivedUnit->unit->archive();
        $archivedLevel->unit->level->archive();

        expect(study($user)->continueLesson()?->is($open))->toBeTrue();
    });
});

describe('level summaries', function () {
    test('the percentage is the completed share, rounded down', function () {
        $user = User::factory()->create();

        foreach (range(1, 3) as $position) {
            $lesson = studyLesson('A1', 1, $position);

            if ($position === 1) {
                study($user)->complete($lesson);
            }
        }

        $summary = summaryFor($user, 'A1');

        expect($summary->total)->toBe(3)
            ->and($summary->completed)->toBe(1)
            ->and($summary->percentage)->toBe(33)
            ->and($summary->state)->toBe(LevelState::InProgress);
    });

    test('8 of 32 lessons make 25 percent', function () {
        $user = User::factory()->create();

        foreach (range(1, 8) as $unit) {
            foreach (range(1, 4) as $position) {
                $lesson = studyLesson('A1', $unit, $position);

                if ($unit <= 2) {
                    study($user)->complete($lesson);
                }
            }
        }

        $summary = summaryFor($user, 'A1');

        expect($summary->percentage)->toBe(25)
            ->and($summary->state)->toBe(LevelState::InProgress);
    });

    test('a level nobody touched is not started at 0 percent', function () {
        studyLesson();

        $summary = summaryFor(User::factory()->create(), 'A1');

        expect($summary->state)->toBe(LevelState::NotStarted)
            ->and($summary->percentage)->toBe(0);
    });

    test('a level whose lessons were only viewed is in progress at 0 percent', function () {
        $user = User::factory()->create();
        study($user)->recordView(studyLesson());

        $summary = summaryFor($user, 'A1');

        expect($summary->state)->toBe(LevelState::InProgress)
            ->and($summary->percentage)->toBe(0);
    });

    test('a level with every lesson completed is completed at 100 percent', function () {
        $user = User::factory()->create();
        study($user)->complete(studyLesson('A1', 1, 1));
        study($user)->complete(studyLesson('A1', 1, 2));

        $summary = summaryFor($user, 'A1');

        expect($summary->state)->toBe(LevelState::Completed)
            ->and($summary->percentage)->toBe(100);
    });

    test('a level without lessons is coming soon with no percentage', function () {
        Level::factory()->code(CefrLevel::A2)->create();
        studyLesson('A1');

        $summary = summaryFor(User::factory()->create(), 'A2');

        expect($summary->total)->toBe(0)
            ->and($summary->state)->toBe(LevelState::ComingSoon)
            ->and($summary->percentage)->toBeNull();
    });

    test('levels come in course order', function () {
        studyLesson('B1');
        studyLesson('A1');
        Level::factory()->code(CefrLevel::A2)->create();

        $codes = study(User::factory()->create())->levelSummaries()->map(fn ($s) => $s->level->code->value);

        expect($codes->all())->toBe(['A1', 'A2', 'B1']);
    });

    test('an archived level is left out', function () {
        studyLesson('A1')->unit->level->archive();

        expect(study(User::factory()->create())->levelSummaries())->toBeEmpty();
    });

    test('an archived lesson that was completed no longer counts', function () {
        $user = User::factory()->create();
        $done = studyLesson('A1', 1, 1);
        studyLesson('A1', 1, 2);
        study($user)->complete($done);

        $done->archive();

        $summary = summaryFor($user, 'A1');

        expect($summary->total)->toBe(1)
            ->and($summary->completed)->toBe(0)
            ->and($summary->percentage)->toBe(0)
            ->and(LessonProgress::query()->count())->toBe(1);
    });

    test('lessons of an archived unit do not count', function () {
        $user = User::factory()->create();
        studyLesson('A1', 1, 1);
        studyLesson('A1', 2, 1)->unit->archive();

        expect(summaryFor($user, 'A1')->total)->toBe(1);
    });

    test('restoring a lesson brings its progress back', function () {
        $user = User::factory()->create();
        $lesson = studyLesson();
        study($user)->complete($lesson);

        $lesson->archive();
        $lesson->restore();

        $summary = summaryFor($user, 'A1');

        expect($summary->completed)->toBe(1)
            ->and($summary->state)->toBe(LevelState::Completed);
    });

    test("another learner's progress is not counted", function () {
        [$ana, $ben] = User::factory()->count(2)->create();
        study($ana)->complete(studyLesson());

        $summary = summaryFor($ben, 'A1');

        expect($summary->completed)->toBe(0)
            ->and($summary->state)->toBe(LevelState::NotStarted);
    });
});

describe('queries', function () {
    test('the summaries and the continue lesson take a fixed number of queries however big the course', function () {
        $user = User::factory()->create();

        foreach (['A1', 'A2'] as $level) {
            foreach (range(1, 4) as $unit) {
                foreach (range(1, 4) as $position) {
                    $lesson = studyLesson($level, $unit, $position);

                    if ($unit === 1) {
                        study($user)->complete($lesson);
                    }
                }
            }
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $summaries = study($user)->levelSummaries();
        $summaryQueries = count(DB::getQueryLog());

        DB::flushQueryLog();
        $continue = study($user)->continueLesson();
        $continueQueries = count(DB::getQueryLog());

        expect($summaries)->toHaveCount(2)
            ->and($continue)->not->toBeNull()
            ->and($summaryQueries)->toBe(1)
            ->and($continueQueries)->toBeLessThanOrEqual(4);
    });
});
