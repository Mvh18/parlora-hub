<?php

namespace App\Providers;

use App\Access\ExamHistory;
use App\Access\ExamResults;
use App\Access\LevelAccess;
use App\Access\NullExamHistory;
use App\Access\NullExamResults;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Remembers unlocked level ids for one request or job only.
        $this->app->scoped(LevelAccess::class);

        // Seams for add-level-exams, which rebinds both to exam_attempts.
        $this->app->bind(ExamHistory::class, NullExamHistory::class);
        $this->app->bind(ExamResults::class, NullExamResults::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();
        $this->configureForbiddenPage();
    }

    /**
     * A 403 on a page visit renders the forbidden page inside the app shell.
     * JSON requests keep Laravel's `{"message"}` body, and every other status
     * keeps Laravel's own rendering (debug pages included).
     */
    protected function configureForbiddenPage(): void
    {
        Inertia::handleExceptionsUsing(fn (ExceptionResponse $response): ?ExceptionResponse => $response->statusCode() === 403 && ! $response->request->expectsJson()
            ? $response->render('errors/forbidden')->withSharedData()
            : null);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Grading is an answer oracle: bound it per learner. The limiter only
     * guards routes behind `auth`, so the key is always the user id.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('exercise-attempts', fn (Request $request): Limit => Limit::perMinute(config()->integer('hub.exercise_attempts_per_minute'))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));
    }
}
