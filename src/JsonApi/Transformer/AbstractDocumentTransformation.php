<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Transformer;

use WoohooLabs\Yin\JsonApi\Exception\ExceptionFactoryInterface;
use WoohooLabs\Yin\JsonApi\Request\JsonApiRequestInterface;
use WoohooLabs\Yin\JsonApi\Schema\Document\DocumentInterface;

/**
 * @template TDocument of DocumentInterface
 * @internal
 */
abstract class AbstractDocumentTransformation
{
    /**
     * @var TDocument
     */
    public $document;

    /**
     * @var JsonApiRequestInterface
     */
    public $request;

    /**
     * @var array<mixed>
     */
    public $additionalMeta;

    /**
     * @var ExceptionFactoryInterface
     */
    public $exceptionFactory;

    /**
     * @var array<string, mixed>
     */
    public $result = [];

    /**
     * @param TDocument $document
     * @param array<mixed> $additionalMeta
     */
    public function __construct(
        DocumentInterface $document,
        JsonApiRequestInterface $request,
        array $additionalMeta,
        ExceptionFactoryInterface $exceptionFactory
    ) {
        $this->document = $document;
        $this->request = $request;
        $this->additionalMeta = $additionalMeta;
        $this->exceptionFactory = $exceptionFactory;
    }
}
