<?php

declare(strict_types=1);

namespace Tests\Unit;

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * The examples shown in the API reference (/docs) must match the spec's own schemas,
 * just as real responses do (Spectator checks those).
 */
final class OpenApiExamplesTest extends TestCase
{
    private const string SPEC_URI = 'https://marquee.test/openapi.json';

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function examples(): iterable
    {
        $spec = self::spec();
        $mediaTypes = [];

        foreach ($spec['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                foreach ($operation['responses'] ?? [] as $status => $response) {
                    $mediaTypes["{$method} {$path} {$status}"] = $response;
                }
            }
        }

        foreach ($spec['components']['responses'] as $name => $response) {
            $mediaTypes["components {$name}"] = $response;
        }

        foreach ($mediaTypes as $where => $response) {
            foreach ($response['content'] ?? [] as $type => $media) {
                foreach ($media['examples'] ?? [] as $name => $example) {
                    yield "{$where} {$name}" => [$media['schema']['$ref'], $example['value']];
                }
            }
        }
    }

    public function test_the_main_responses_have_examples(): void
    {
        $names = array_keys(iterator_to_array(self::examples()));

        foreach (['get /v1/screen 200', 'get /v1/screen/playlist 200', 'get /v1/screen/views/{item} 200'] as $response) {
            $this->assertNotEmpty(array_filter($names, fn (string $name): bool => str_starts_with($name, $response)), "{$response} has no example.");
        }
    }

    #[DataProvider('examples')]
    public function test_example_matches_its_schema(string $ref, mixed $value): void
    {
        $validator = new Validator;
        $validator->setMaxErrors(5);
        $validator->resolver()->registerRaw(json_decode((string) json_encode(self::spec())), self::SPEC_URI);

        $result = $validator->validate(json_decode((string) json_encode($value)), self::SPEC_URI.$ref);

        $this->assertTrue($result->isValid(), json_encode($result->error() ? (new ErrorFormatter)->format($result->error()) : [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @return array<string, mixed>
     */
    private static function spec(): array
    {
        return Yaml::parseFile(dirname(__DIR__, 2).'/openapi/openapi.yaml');
    }
}
