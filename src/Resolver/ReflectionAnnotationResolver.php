<?php

declare(strict_types=1);

namespace Wundii\DataMapper\Resolver;

use Wundii\DataMapper\Dto\AnnotationDto;
use Wundii\DataMapper\Dto\ParameterDto;
use Wundii\DataMapper\Dto\UseStatementsDto;

class ReflectionAnnotationResolver
{
    public function __construct(
        private readonly ?UseStatementsDto $useStatementsDto,
    ) {
    }

    /**
     * @param string[] $types
     * @return string[]
     */
    public function completeClassStrings(array $types): array
    {
        if (! $this->useStatementsDto instanceof UseStatementsDto) {
            return $types;
        }

        foreach ($types as $key => $type) {
            if (class_exists($type)) {
                continue;
            }

            $classString = $this->useStatementsDto->findClassString($type);

            if ($classString !== null) {
                $types[$key] = $classString;
            }

            if (! str_ends_with($type, '[]')) {
                continue;
            }

            $classString = substr($type, 0, -2);
            if (class_exists($classString)) {
                continue;
            }

            $classString = $this->useStatementsDto->findClassString($classString);

            if ($classString !== null) {
                $types[$key] = $classString . '[]';
            }
        }

        return $types;
    }

    /**
     * e.g. "array<string, Foo>|null $foo description" => ["array<string, Foo>|null", "$foo description"]
     *
     * @return array{0: string, 1: string}
     */
    public function splitTypeExpression(string $value): array
    {
        $value = trim($value);
        $depth = 0;
        $length = strlen($value);

        for ($position = 0; $position < $length; ++$position) {
            $char = $value[$position];

            if (in_array($char, ['<', '(', '{', '['], true)) {
                ++$depth;
                continue;
            }

            if (in_array($char, ['>', ')', '}', ']'], true)) {
                --$depth;
                continue;
            }

            if ($depth === 0 && ctype_space($char)) {
                return [substr($value, 0, $position), trim(substr($value, $position))];
            }
        }

        return [$value, ''];
    }

    /**
     * - ?Foo => null, Foo
     * - list<Foo>, array<int, Foo>, non-empty-list<Foo>, iterable<Foo> => Foo[]
     * - class names are completed by the use statements
     *
     * @return string[]
     */
    public function parseTypes(string $typeExpression): array
    {
        $types = [];
        $current = '';
        $depth = 0;

        foreach (str_split(preg_replace('/\s+/', '', $typeExpression) ?? '') as $char) {
            if (in_array($char, ['<', '(', '{', '['], true)) {
                ++$depth;
            }

            if (in_array($char, ['>', ')', '}', ']'], true)) {
                --$depth;
            }

            if ($char === '|' && $depth === 0) {
                $types[] = $current;
                $current = '';
                continue;
            }

            $current .= $char;
        }

        $types[] = $current;
        $types = array_values(array_filter($types, static fn (string $type): bool => $type !== ''));

        foreach ($types as $key => $type) {
            if (str_starts_with($type, '?')) {
                $types[$key] = 'null';
                $types[] = substr($type, 1);
            }
        }

        foreach ($types as $key => $type) {
            if (preg_match('/^(?:array|list|non-empty-array|non-empty-list|iterable)<(.+)>$/i', $type, $matches) !== 1) {
                continue;
            }

            $elementType = $this->lastGenericArgument($matches[1]);
            if (strtolower($elementType) === 'mixed' || preg_match('/^[\\\\\w]+$/', $elementType) !== 1) {
                continue;
            }

            $types[$key] = $elementType . '[]';
        }

        return $this->completeClassStrings($types);
    }

    private function lastGenericArgument(string $arguments): string
    {
        $depth = 0;
        $current = '';

        foreach (str_split($arguments) as $char) {
            if ($char === '<') {
                ++$depth;
            }

            if ($char === '>') {
                --$depth;
            }

            if ($char === ',' && $depth === 0) {
                $current = '';
                continue;
            }

            $current .= $char;
        }

        return $current;
    }

    public function resolve(false|string $docComment): ?AnnotationDto
    {
        if ($docComment === false || $docComment === '') {
            return null;
        }

        $parameterReflections = [];
        $variables = [];
        $docComment = trim($docComment);

        if (! str_starts_with($docComment, '/**')) {
            return null;
        }

        $docComment = substr($docComment, 3, -2);

        $pattern = '/@(?P<name>[A-Za-z_-]+)(?:[ \t]+(?P<value>.*?))?[ \t]*\r?$/m';

        if (preg_match_all($pattern, $docComment, $matches)) {
            $parameters = [];

            foreach ($matches['name'] as $key => $name) {
                if (strtolower($name) === 'param') {
                    $parameters[] = $matches['value'][$key];
                }

                if (strtolower($name) === 'var') {
                    $variables[] = $matches['value'][$key];
                }
            }

            foreach ($parameters as $param) {
                /**
                 * The type expression ends at the first whitespace outside of generics, so that aligned
                 * doc blocks like "@param string   $name" keep their parameter name, and a "@param"
                 * without a variable name is ignored.
                 */
                [$parameterType, $rest] = $this->splitTypeExpression($param);
                $parameter = preg_split('/\s+/', $rest, 2)[0] ?? '';

                if ($parameterType === '' || $parameter === '') {
                    continue;
                }

                if (str_starts_with($parameter, '$')) {
                    $parameter = substr($parameter, 1);
                }

                $parameterReflections[] = new ParameterDto(
                    $parameter,
                    $this->parseTypes($parameterType),
                );
            }

            if ($variables !== []) {
                [$variableType] = $this->splitTypeExpression(array_pop($variables));
                $variables = $this->parseTypes($variableType);
            }
        }

        return new AnnotationDto(
            $parameterReflections,
            $variables,
        );
    }
}
