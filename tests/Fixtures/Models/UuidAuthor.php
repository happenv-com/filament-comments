<?php

declare(strict_types=1);

namespace Happenv\FilamentComments\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as BaseUser;

/**
 * An author model with UUID keys.
 */
class UuidAuthor extends BaseUser
{
    use HasUuids;

    protected $table = 'users';
}
