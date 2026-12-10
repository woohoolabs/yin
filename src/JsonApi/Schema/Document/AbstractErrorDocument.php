<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Schema\Document;

use WoohooLabs\Yin\JsonApi\Schema\Error\Error;

use function count;

abstract class AbstractErrorDocument implements ErrorDocumentInterface
{
    /**
     * @var Error[]
     */
    protected array $errors = [];

    /**
     * @return Error[]
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Includes a new error in the error document.
     * @return $this
     */
    public function addError(Error $error): static
    {
        $this->errors[] = $error;

        return $this;
    }

    public function getStatusCode(?int $statusCode = null): int
    {
        if ($statusCode !== null) {
            return $statusCode;
        }

        if (count($this->errors) === 1) {
            $status = (int) $this->errors[0]->getStatus();

            return $status >= 400 && $status <= 599 ? $status : 500;
        }

        foreach ($this->errors as $error) {
            $status = (int) $error->getStatus();
            if ($status < 400 || $status >= 500) {
                return 500;
            }
        }

        return $this->errors === [] ? 500 : 400;
    }
}
