<?php

declare(strict_types=1);

namespace Survos\XmlMapper\Mapping;

/** A referenced key. With no fixed kind, the attribute contains a kind:key pair. */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class Ref
{
    public function __construct(public ?string $kind = null)
    {
    }
}
