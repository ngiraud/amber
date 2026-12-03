<?php

declare(strict_types=1);

use App\Actions\Action;
use App\Http\Controllers\Controller;
use App\Services\ActivitySources\Contracts\ActivitySource;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Settings;
use Symfony\Component\Finder\Finder;

pest()->group('architecture');

arch()->preset()->php();

arch()->preset()->security();

arch('the application uses strict types and strict equality')
    ->expect('App')
    ->toUseStrictTypes()
    ->toUseStrictEquality();

arch('environment variables are only read in config files')
    ->expect('env')
    ->not->toBeUsedIn('App');

arch('actions extend the base action and expose handle()')
    ->expect('App\Actions')
    ->classes()
    ->toExtend(Action::class)
    ->toHaveMethod('handle')
    ->ignoring(Action::class);

arch('controllers leave business logic and transactions to actions')
    ->expect('App\Http\Controllers')
    ->classes()
    ->toExtend(Controller::class)
    ->toHaveSuffix('Controller')
    ->not->toUse(DB::class)
    ->ignoring(Controller::class);

arch('form requests')
    ->expect('App\Http\Requests')
    ->toExtend(FormRequest::class)
    ->toHaveSuffix('Request')
    ->toHaveMethod('rules')
    ->not->toHaveMethod('authorize');

arch('resources')
    ->expect('App\Http\Resources')
    ->toExtend(JsonResource::class)
    ->toHaveSuffix('Resource');

arch('models use ULIDs')
    ->expect('App\Models')
    ->classes()
    ->toExtend(Model::class)
    ->toUseTrait(HasUlids::class);

arch('settings extend the base settings')
    ->expect('App\Settings')
    ->toExtend(Settings::class)
    ->ignoring('App\Settings\Casts');

arch('activity sources implement their contract')
    ->expect('App\Services\ActivitySources')
    ->classes()
    ->toImplement(ActivitySource::class);

arch('view models')
    ->expect('App\ViewModels')
    ->toHaveSuffix('ViewModel');

arch('exceptions are throwable')
    ->expect('App\Exceptions')
    ->classes()
    ->toImplement(Throwable::class);

/**
 * @param  list<string>  $directories
 * @param  list<string>  $extensions
 * @return list<string>
 */
function filesMatching(string $pattern, array $directories, array $extensions): array
{
    $files = Finder::create()
        ->files()
        ->in(array_map(fn (string $directory): string => dirname(__DIR__, 2)."/{$directory}", $directories))
        ->exclude(['actions', 'wayfinder'])
        ->name(array_map(fn (string $extension): string => "*.{$extension}", $extensions))
        ->contains($pattern);

    return array_values(array_map(fn (SplFileInfo $file): string => $file->getPathname(), iterator_to_array($files)));
}

it('fixes static analysis errors instead of silencing them', function () {
    expect(filesMatching('/@phpstan-ignore/', ['app', 'bootstrap', 'config', 'database', 'routes'], ['php']))->toBeEmpty()
        ->and(filesMatching('/@ts-(ignore|nocheck|expect-error)/', ['resources/js'], ['ts', 'vue']))->toBeEmpty();
});

it('has no try/catch in controllers', function () {
    expect(filesMatching('/\btry\s*\{/', ['app/Http/Controllers'], ['php']))->toBeEmpty();
});

it('keeps models unguarded and casts through casts()', function () {
    expect(filesMatching('/(protected|public)\s+(array\s+)?\$(fillable|guarded|casts)\b/', ['app/Models'], ['php']))->toBeEmpty();
});
