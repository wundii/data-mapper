<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Exception;

use Exception;
use Throwable;

class DataMapperException extends Exception
{
    private string $rawMessage = '';

    /**
     * @var string[]
     */
    private array $path = [];

    public static function error(string $message, int $code = 0, ?Throwable $throwable = null): self
    {
        $exception = new self($message, $code, $throwable);
        $exception->rawMessage = $message;

        return $exception;
    }

    public static function fromThrowable(string $message, Throwable $throwable): self
    {
        if ($throwable instanceof self) {
            return $throwable;
        }

        return self::error(sprintf('%s: %s', $message, $throwable->getMessage()), (int) $throwable->getCode(), $throwable);
    }

    /**
     * @param (int|float|string)[] $arguments
     */
    public static function invalidArgument(string $sourceData, null|array|string $arguments = null): DataMapperInvalidArgumentException
    {
        if (is_array($arguments)) {
            $arguments = implode(', ', array_map(
                static fn ($key, $value): string => is_string($key) ? sprintf('%s: %s', $key, $value) : (string) $value,
                array_keys($arguments),
                $arguments
            ));
        }

        if ($arguments !== null) {
            $sourceData .= ' - arguments: ' . $arguments;
        }

        return new DataMapperInvalidArgumentException($sourceData);
    }

    public function prependPath(int|string $element): self
    {
        if ($this->path === [] && $this->rawMessage === '') {
            $this->rawMessage = $this->message;
        }

        array_unshift($this->path, (string) $element);

        $this->message = sprintf('%s (path: %s)', $this->rawMessage, $this->getPath());

        return $this;
    }

    /**
     * e.g. orders.0.customer.id
     */
    public function getPath(): string
    {
        return implode('.', $this->path);
    }

    public function getRawMessage(): string
    {
        return $this->rawMessage === '' ? $this->message : $this->rawMessage;
    }
}
