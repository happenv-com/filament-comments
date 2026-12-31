<?php

declare(strict_types=1);

namespace Happenv\FilamentComments\Attributes;

use Attribute;
use Livewire\Attribute as LivewireAttribute;

/**
 * A public method of a Livewire component that only PHP may call.
 *
 * Livewire lets the browser call every public method and sends back what it returns. A method that is public for
 * the view or for the schemas, and returns models, is refused with a 403 when the browser calls it.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final class ServerOnly extends LivewireAttribute
{
    public function call(): never
    {
        abort(403);
    }
}
