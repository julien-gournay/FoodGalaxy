<?php

namespace App\Tests\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Garde-fou DDD : la couche Domain ne dépend jamais des couches Application, Infrastructure ou UI,
 * et l'Application ne dépend pas de l'UI. (Les attributs Doctrine/Validator du Domain sont tolérés.)
 */
final class LayerDependenciesTest extends TestCase
{
    /** @return iterable<string, array{string, list<string>}> */
    public static function rules(): iterable
    {
        yield 'Domain' => ['Domain', ['Application', 'Infrastructure', 'UI']];
        yield 'Application' => ['Application', ['UI']];
    }

    /** @param list<string> $forbidden */
    #[DataProvider('rules')]
    public function testLayerDoesNotDependOnOuterLayers(string $layer, array $forbidden): void
    {
        $violations = [];
        foreach (glob(dirname(__DIR__, 2) . "/src/*/$layer/*.php") as $file) {
            $code = file_get_contents($file);
            foreach ($forbidden as $outer) {
                if (preg_match('/^use App\\\\\w+\\\\' . $outer . '\\\\/m', $code)) {
                    $violations[] = basename($file) . " dépend de la couche $outer";
                }
            }
        }

        self::assertSame([], $violations);
    }
}
