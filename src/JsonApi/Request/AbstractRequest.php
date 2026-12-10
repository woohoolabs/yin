<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Request;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Http\Message\UriInterface;
use WoohooLabs\Yin\JsonApi\Serializer\DeserializerInterface;

abstract class AbstractRequest implements ServerRequestInterface
{
    protected ServerRequestInterface $serverRequest;

    protected bool $isParsed = false;

    abstract protected function headerChanged(string $name): void;

    abstract protected function queryParamChanged(string $name): void;

    public function __construct(
        ServerRequestInterface $request,
        protected DeserializerInterface $deserializer
    ) {
        $this->serverRequest = $request;
    }

    public function getProtocolVersion(): string
    {
        return $this->serverRequest->getProtocolVersion();
    }

    /**
     * @param string $version HTTP protocol version
     */
    public function withProtocolVersion(mixed $version): static
    {
        $self = clone $this;
        $self->serverRequest = $this->serverRequest->withProtocolVersion($version);

        return $self;
    }

    /**
     * @return string[][]
     */
    public function getHeaders(): array
    {
        return $this->serverRequest->getHeaders();
    }

    /**
     * Checks if a header exists by the given case-insensitive name.
     *
     * @param string $name Case-insensitive header field name.
     */
    public function hasHeader(mixed $name): bool
    {
        return $this->serverRequest->hasHeader($name);
    }

    /**
     * @param string $name
     * @return string[]
     */
    public function getHeader(mixed $name): array
    {
        return $this->serverRequest->getHeader($name);
    }

    /**
     * @param string $name
     */
    public function getHeaderLine(mixed $name): string
    {
        return $this->serverRequest->getHeaderLine($name);
    }

    /**
     * @param string $name Case-insensitive header field name.
     * @param string|string[] $value Header value(s).
     */
    public function withHeader(mixed $name, mixed $value): static
    {
        $self = clone $this;
        $self->serverRequest = $this->serverRequest->withHeader($name, $value);
        $self->headerChanged($name);

        return $self;
    }

    /**
     * @param string $name Case-insensitive header field name to add.
     * @param string|string[] $value Header value(s).
     */
    public function withAddedHeader(mixed $name, mixed $value): static
    {
        $self = clone $this;
        $self->serverRequest = $this->serverRequest->withAddedHeader($name, $value);
        $self->headerChanged($name);

        return $self;
    }

    /**
     * @param string $name
     */
    public function withoutHeader(mixed $name): static
    {
        $self = clone $this;
        $self->serverRequest = $this->serverRequest->withoutHeader($name);
        $self->headerChanged($name);

        return $self;
    }

    public function getBody(): StreamInterface
    {
        return $this->serverRequest->getBody();
    }

    public function withBody(StreamInterface $body): static
    {
        $self = clone $this;
        $self->serverRequest = $this->serverRequest->withBody($body);

        return $self;
    }

    public function getRequestTarget(): string
    {
        return $this->serverRequest->getRequestTarget();
    }

    /** @param string $requestTarget */
    public function withRequestTarget(mixed $requestTarget): static
    {
        $self = clone $this;
        $self->serverRequest = $this->serverRequest->withRequestTarget($requestTarget);

        return $self;
    }

    public function getMethod(): string
    {
        return $this->serverRequest->getMethod();
    }

    /**
     * @param string $method Case-sensitive method.
     */
    public function withMethod(mixed $method): static
    {
        $self = clone $this;
        $self->serverRequest = $this->serverRequest->withMethod($method);

        return $self;
    }

    public function getUri(): UriInterface
    {
        return $this->serverRequest->getUri();
    }

    /**
     * @param bool $preserveHost Preserve the original state of the Host header.
     */
    public function withUri(UriInterface $uri, mixed $preserveHost = false): static
    {
        $self = clone $this;
        $self->serverRequest = $this->serverRequest->withUri($uri, $preserveHost);

        return $self;
    }

    /**
     * @return array<string, mixed>
     */
    public function getServerParams(): array
    {
        return $this->serverRequest->getServerParams();
    }

    /**
     * @return array<string, mixed>
     */
    public function getCookieParams(): array
    {
        return $this->serverRequest->getCookieParams();
    }

    /**
     * @param array<mixed> $cookies
     */
    public function withCookieParams(array $cookies): static
    {
        $self = clone $this;
        $self->serverRequest = $this->serverRequest->withCookieParams($cookies);

        return $self;
    }

    /**
     * @return array<mixed>
     */
    public function getQueryParams(): array
    {
        return $this->serverRequest->getQueryParams();
    }

    /**
     * @param array<mixed> $query
     */
    public function withQueryParams(array $query): static
    {
        $self = clone $this;
        $self->serverRequest = $this->serverRequest->withQueryParams($query);

        foreach ($query + $this->getQueryParams() as $name => $value) {
            $self->queryParamChanged((string) $name);
        }

        return $self;
    }

    public function getQueryParam(string $name, mixed $default = null): mixed
    {
        $queryParams = $this->serverRequest->getQueryParams();

        return $queryParams[$name] ?? $default;
    }

    public function withQueryParam(string $name, mixed $value): static
    {
        $self = clone $this;
        $queryParams = $this->serverRequest->getQueryParams();
        $queryParams[$name] = $value;
        $self->serverRequest = $this->serverRequest->withQueryParams($queryParams);
        $self->queryParamChanged($name);

        return $self;
    }

    /**
     * @return array<UploadedFileInterface|array<mixed>>
     */
    public function getUploadedFiles(): array
    {
        return $this->serverRequest->getUploadedFiles();
    }

    /**
     * @param array<mixed> $uploadedFiles Tree of uploaded files as specified by PSR-7.
     */
    public function withUploadedFiles(array $uploadedFiles): static
    {
        $self = clone $this;
        $self->serverRequest = $this->serverRequest->withUploadedFiles($uploadedFiles);

        return $self;
    }

    /**
     * @return array<array-key, mixed>|object|null
     */
    public function getParsedBody(): array|object|null
    {
        if ($this->isParsed === false) {
            $parsedBody = $this->serverRequest->getParsedBody();
            if ($parsedBody === null || $parsedBody === []) {
                $parsedBody = $this->deserializer->deserialize($this->serverRequest);
                $this->serverRequest = $this->serverRequest->withParsedBody($parsedBody);
                $this->isParsed = true;
            }
        }

        return $this->serverRequest->getParsedBody();
    }

    /**
     * @param array<array-key, mixed>|object|null $data
     */
    public function withParsedBody(mixed $data): static
    {
        $self = clone $this;
        $self->serverRequest = $this->serverRequest->withParsedBody($data);
        $self->isParsed = true;

        return $self;
    }

    /**
     * @return array<string, mixed>
     */
    public function getAttributes(): array
    {
        return $this->serverRequest->getAttributes();
    }

    /**
     * @param string $name
     */
    public function getAttribute(mixed $name, mixed $default = null): mixed
    {
        return $this->serverRequest->getAttribute($name, $default);
    }

    /**
     * @param string $name
     */
    public function withAttribute(mixed $name, mixed $value): static
    {
        $self = clone $this;
        $self->serverRequest = $this->serverRequest->withAttribute($name, $value);

        return $self;
    }

    /**
     * @param string $name The attribute name.
     */
    public function withoutAttribute(mixed $name): static
    {
        $self = clone $this;
        $self->serverRequest = $this->serverRequest->withoutAttribute($name);

        return $self;
    }
}
