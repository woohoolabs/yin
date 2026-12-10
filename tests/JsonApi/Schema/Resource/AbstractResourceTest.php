<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\Tests\JsonApi\Schema\Resource;

use PHPUnit\Framework\TestCase;
use WoohooLabs\Yin\JsonApi\Exception\DefaultExceptionFactory;
use WoohooLabs\Yin\JsonApi\Schema\Resource\ResourceInterface;
use WoohooLabs\Yin\JsonApi\Transformer\ResourceTransformation;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubJsonApiRequest;
use WoohooLabs\Yin\Tests\JsonApi\Double\StubResource;

class AbstractResourceTest extends TestCase
{
    public function testInitializeTransformation(): void
    {
        $resource = $this->createResource();
        $transformation = $this->createTransformation($resource);

        $resource->initializeTransformation(
            $transformation->request,
            $transformation->object,
            $transformation->exceptionFactory
        );

        $this->assertEquals($transformation->request, $resource->getRequest());
        $this->assertEquals($transformation->object, $resource->getObject());
        $this->assertEquals($transformation->exceptionFactory, $resource->getExceptionFactory());
    }

    public function testClearTransformation(): void
    {
        $resource = $this->createResource();
        $transformation = $this->createTransformation($resource);

        $resource->initializeTransformation(
            $transformation->request,
            $transformation->object,
            $transformation->exceptionFactory
        );
        $resource->clearTransformation();

        $this->assertNull($resource->getRequest());
        $this->assertNull($resource->getObject());
        $this->assertNull($resource->getExceptionFactory());
    }

    protected function createResource(): StubResource
    {
        return new StubResource();
    }

    private function createTransformation(ResourceInterface $resource): ResourceTransformation
    {
        return new ResourceTransformation(
            $resource,
            [],
            "",
            new StubJsonApiRequest(),
            "",
            "",
            "",
            new DefaultExceptionFactory()
        );
    }
}
