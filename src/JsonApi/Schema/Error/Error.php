<?php

declare(strict_types=1);

namespace WoohooLabs\Yin\JsonApi\Schema\Error;

use WoohooLabs\Yin\JsonApi\Schema\Link\ErrorLinks;
use WoohooLabs\Yin\JsonApi\Schema\MetaTrait;

class Error
{
    use MetaTrait;

    /**
     * @var string
     */
    protected $id = "";

    /**
     * @var ErrorLinks|null
     */
    protected $links;

    /**
     * @var string
     */
    protected $status = "";

    /**
     * @var string
     */
    protected $code = "";

    /**
     * @var string
     */
    protected $title = "";

    /**
     * @var string
     */
    protected $detail = "";

    /**
     * @var ErrorSource|null
     */
    protected $source;

    public static function create(): Error
    {
        return new Error();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function setId(string $id): Error
    {
        $this->id = $id;

        return $this;
    }

    public function getLinks(): ?ErrorLinks
    {
        return $this->links;
    }

    /**
     * @return $this
     */
    public function setLinks(ErrorLinks $links): Error
    {
        $this->links = $links;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): Error
    {
        $this->status = $status;

        return $this;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): Error
    {
        $this->code = $code;

        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): Error
    {
        $this->title = $title;

        return $this;
    }

    public function getDetail(): string
    {
        return $this->detail;
    }

    public function setDetail(string $detail): Error
    {
        $this->detail = $detail;

        return $this;
    }

    public function getSource(): ?ErrorSource
    {
        return $this->source;
    }

    public function setSource(ErrorSource $source): Error
    {
        $this->source = $source;
        return $this;
    }

    /**
     * @internal
     * @return array<string, mixed>
     */
    public function transform(): array
    {
        $content = [];

        $this->transformId($content);
        $this->transformMeta($content);
        $this->transformLinks($content);
        $this->transformStatus($content);
        $this->transformCode($content);
        $this->transformTitle($content);
        $this->transformDetail($content);
        $this->transformSource($content);

        return $content;
    }

    /**
     * @param array<string, mixed> $content
     */
    protected function transformId(array &$content): void
    {
        if ($this->id !== "") {
            $content["id"] = $this->id;
        }
    }

    /**
     * @param array<string, mixed> $content
     */
    protected function transformMeta(array &$content): void
    {
        if (empty($this->meta) === false) {
            $content["meta"] = $this->meta;
        }
    }

    /**
     * @param array<string, mixed> $content
     */
    protected function transformLinks(array &$content): void
    {
        if ($this->links !== null) {
            $content["links"] = $this->links->transform();
        }
    }

    /**
     * @param array<string, mixed> $content
     */
    protected function transformStatus(array &$content): void
    {
        if ($this->status !== "") {
            $content["status"] = $this->status;
        }
    }

    /**
     * @param array<string, mixed> $content
     */
    protected function transformCode(array &$content): void
    {
        if ($this->code !== "") {
            $content["code"] = $this->code;
        }
    }

    /**
     * @param array<string, mixed> $content
     */
    protected function transformTitle(array &$content): void
    {
        if ($this->title !== "") {
            $content["title"] = $this->title;
        }
    }

    /**
     * @param array<string, mixed> $content
     */
    protected function transformDetail(array &$content): void
    {
        if ($this->detail !== "") {
            $content["detail"] = $this->detail;
        }
    }

    /**
     * @param array<string, mixed> $content
     */
    protected function transformSource(array &$content): void
    {
        if ($this->source !== null) {
            $content["source"] = $this->source->transform();
        }
    }
}
