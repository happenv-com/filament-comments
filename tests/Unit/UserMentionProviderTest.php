<?php

declare(strict_types=1);

use Happenv\FilamentComments\Filament\MentionProviders\UserMentionProvider;
use Happenv\FilamentComments\Tests\Fixtures\Models\User;
use Happenv\FilamentComments\Tests\Fixtures\Models\UuidAuthor;
use Illuminate\Support\Facades\DB;

/**
 * Asks the provider for the labels of the ids. Returns the ids that reached the database.
 *
 * @param  list<string>  $ids
 * @return list<mixed>
 */
function queriedMentionIds(array $ids): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();

    UserMentionProvider::make()->getLabels($ids);

    return collect(DB::getQueryLog())->pluck('bindings')->flatten()->all();
}

it('labels the mentioned users', function (): void {
    $ada = User::factory()->create(['name' => 'Ada Lovelace']);

    expect(UserMentionProvider::make()->getLabels([(string) $ada->getKey(), 'someone']))
        ->toBe([$ada->getKey() => 'Ada Lovelace']);
});

it('looks up only ids that can be an integer key', function (): void {
    expect(queriedMentionIds(['7', 'someone', '7.5', '99999999999999999999']))->toBe(['7']);
});

it('looks up only ids that can be a UUID key', function (): void {
    config(['filament-comments.author_model' => UuidAuthor::class]);

    $id = '0193e0a4-7f5c-7c1e-9d5e-3f1f5b0c2a11';

    expect(queriedMentionIds([$id, '7', 'someone']))->toBe([$id]);
});
