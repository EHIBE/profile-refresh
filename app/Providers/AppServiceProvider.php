<?php

declare(strict_types=1);

namespace App\Providers;

use App\Shared\Core\Clock;
use App\Shared\Core\SystemClock;
use App\Shared\Http\RateLimiters;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use LogicException;

final class AppServiceProvider extends ServiceProvider
{
    private const int PASSWORD_MIN_LENGTH = 12;

    public function register(): void
    {
        $this->app->singleton(Clock::class, SystemClock::class);
    }

    public function boot(): void
    {
        Date::use(CarbonImmutable::class);
        Model::shouldBeStrict(! $this->app->isProduction());
        DB::prohibitDestructiveCommands($this->app->isProduction());
        Password::defaults(fn (): Password => $this->passwordRule());

        if (str_starts_with($this->app->make(Repository::class)->string('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        $this->app->make(RateLimiters::class)->register();

        Factory::guessFactoryNamesUsing(self::factoryNameFor(...));
    }

    /**
     * @return class-string<Factory<Model>>
     */
    private static function factoryNameFor(string $model_name): string
    {
        $factory_name = 'Database\\Factories\\'.class_basename($model_name).'Factory';

        if (! is_a($factory_name, Factory::class, true)) {
            throw new LogicException("No factory exists for {$model_name}.");
        }

        return $factory_name;
    }

    private function passwordRule(): Password
    {
        $rule = Password::min(self::PASSWORD_MIN_LENGTH)->mixedCase()->numbers()->symbols();

        return $this->app->isProduction() ? $rule->uncompromised() : $rule;
    }
}
