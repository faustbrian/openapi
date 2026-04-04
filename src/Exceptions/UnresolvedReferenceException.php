<?php declare(strict_types=1);

namespace Cline\OpenApi\Exceptions;

use RuntimeException;

use function sprintf;

final class UnresolvedReferenceException extends RuntimeException
{
    public static function forReference(string $reference): self
    {
        return new self(sprintf('The reference [%s] could not be resolved.', $reference));
    }
}
