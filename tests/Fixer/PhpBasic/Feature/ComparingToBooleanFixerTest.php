<?php

declare(strict_types=1);

namespace Paysera\PhpCsFixerConfig\Tests\Fixer\PhpBasic\Feature;

use Paysera\PhpCsFixerConfig\Fixer\PhpBasic\Feature\ComparingToBooleanFixer;
use Paysera\PhpCsFixerConfig\Tests\AbstractPayseraFixerTestCase;
use PhpCsFixer\FixerFactory;

final class ComparingToBooleanFixerTest extends AbstractPayseraFixerTestCase
{
    /**
     * @dataProvider provideCases
     */
    public function testFix(string $expected, ?string $input = null)
    {
        $this->doTest($expected, $input);
    }

    public function provideCases(): array
    {
        return [
            [
                '<?php
                if ($valid === false) {
                    return $valid;
                }',
                null,
            ],
            [
                '<?php
                if ($valid === true) {
                    return $valid;
                }',
                null,
            ],
            [
                '<?php return $valid === false || $something !== true;',
                null,
            ],
            [
                '<?php return $valid === true && $something === false;',
                null,
            ],
            'Corrects when type is known from method arguments' => [
                '<?php
                function a(bool $valid, bool $something) {
                    return $valid && !$something;
                }',
                '<?php
                function a(bool $valid, bool $something) {
                    return $valid === true && $something === false;
                }',
            ],
            'Corrects with not identical operators' => [
                '<?php
                function a(bool $valid, bool $something) {
                    return !$valid && $something;
                }',
                '<?php
                function a(bool $valid, bool $something) {
                    return $valid !== true && $something !== false;
                }',
            ],
            [
                '<?php
                /**
                 * @param bool $valid
                 * @param bool|null $something
                 */
                function a($valid, $something) {
                    return !$valid && $something !== false;
                }',
                '<?php
                /**
                 * @param bool $valid
                 * @param bool|null $something
                 */
                function a($valid, $something) {
                    return $valid !== true && $something !== false;
                }',
            ],
            'Does not pick from previous method docblock' => [
                '<?php

                class Sample
                {
                    /**
                     * @param bool $valid
                     * @param bool|null $something
                     */
                    private function a($valid, $something) {
                        return true;
                    }
                    
                    public static function b($valid, $something) {
                        return $valid !== true && $something !== false;
                    }
                }',
            ],
        ];
    }

    public function createFixerFactory(): FixerFactory
    {
        $fixerFactory = parent::createFixerFactory();
        $fixerFactory->registerCustomFixers([
            new ComparingToBooleanFixer(),
        ]);
        return $fixerFactory;
    }

    public function getFixerName(): string
    {
        return 'Paysera/php_basic_feature_comparing_to_boolean';
    }
}
