<?php

declare(strict_types=1);

namespace RastEditor\Bridge\Exceptions;

use RuntimeException;
use Throwable;

class RastEditorException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly ?string $errorCode = null,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function fromResponse(int $status, ?string $errorCode, ?string $message): self
    {
        return new self(
            $message ?: 'The RastEditor backend returned an error.',
            $status,
            $errorCode
        );
    }
}
