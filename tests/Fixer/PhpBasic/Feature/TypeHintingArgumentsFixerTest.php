<?php

declare(strict_types=1);

namespace Paysera\PhpCsFixerConfig\Tests\Fixer\PhpBasic\Feature;

use Paysera\PhpCsFixerConfig\Fixer\PhpBasic\Feature\TypeHintingArgumentsFixer;
use Paysera\PhpCsFixerConfig\Tests\AbstractPayseraFixerTestCase;
use PhpCsFixer\FixerFactory;
use SplFileInfo;

final class TypeHintingArgumentsFixerTest extends AbstractPayseraFixerTestCase
{
    /**
     * @dataProvider provideCases
     */
    public function testFix(string $expected, string $input = null)
    {
        $this->doTest($expected, $input);
    }

    /**
     * @dataProvider provideFileCases
     */
    public function testFixFiles(string $expected, SplFileInfo $file)
    {
        $this->doTest($expected, null, $file);
    }

    public function provideCases(): array
    {
        return [
            [
                '<?php
                class Sample
                {
                    /**
                     * @param int|null $constraint
                     */
                    public function validate(int $constraint = null)
                    {
                        if ($constraint === null) {
                            return $constraint;
                        }
                    }
                }',
            ],
            [
                '<?php
                class Sample
                {
                    /**
                     * @param Limits $entity
                     * @param Constraint|LimitsConstraint $constraint
                     */
                    public function validate(Limits $entity, Constraint $constraint)
                    {
                        if ($entity === null) {
                            return;
                        }

                        foreach ($entity->getLimits() as $limit) {
                            $currency = $limit->getMaxPrice()->getCurrency();
                            if (!$this->currencyFilter->isCurrencyActive($currency)) {
                                $this->context->addViolation(
                                    $constraint->messageInvalidCurrency,
                                    array(\'%currency%\' => $currency),
                                    $currency,
                                    null,
                                    \'currency_unavailable\'
                                );
                            }
                        }
                    }
                }',
                '<?php
                class Sample
                {
                    /**
                     * @param Limits $entity
                     * @param Constraint|LimitsConstraint $constraint
                     */
                    public function validate($entity, Constraint $constraint)
                    {
                        if ($entity === null) {
                            return;
                        }

                        foreach ($entity->getLimits() as $limit) {
                            $currency = $limit->getMaxPrice()->getCurrency();
                            if (!$this->currencyFilter->isCurrencyActive($currency)) {
                                $this->context->addViolation(
                                    $constraint->messageInvalidCurrency,
                                    array(\'%currency%\' => $currency),
                                    $currency,
                                    null,
                                    \'currency_unavailable\'
                                );
                            }
                        }
                    }
                }',
            ],
            [
                '<?php
                class Sample
                {
                    /**
                     * Updates location
                     *
                     * @param $locationId
                     * @param ConcreteLocation $location
                     *
                     * @throws \Paysera\Bundle\RestBundle\Exception\ApiException
                     * @return Location
                     */
                    public function updateLocation($locationId, ConcreteLocation $location)
                    {
                    }
                }',
                null,
            ],
            [
                '<?php
                class Sample
                {
                    /**
                     * Is valid OAuth scope
                     *
                     * @param $scope
                     * @param bool   $allowExtendable
                     *
                     * @return bool
                     */
                    protected function isValidOAuthScope($scope, $allowExtendable = false)
                    {
                        return (
                            in_array($scope, self::$validOAuthScopes)
                            || $allowExtendable && in_array($scope, self::$extendableOAuthScopes)
                        );
                    }
                }',
                null,
            ],
            [
                '<?php
                class Sample
                {
                    /**
                     * @param ValueClass|null $value
                     */
                    public function setValue(ValueClass $value = null)
                    {

                    }
                }',
                '<?php
                class Sample
                {
                    /**
                     * @param ValueClass|null $value
                     */
                    public function setValue($value)
                    {

                    }
                }'
            ],
            [
                '<?php
                class Sample
                {
                    /**
                     * Handle recipient
                     *
                     * @param PushRecipient $recipient
                     * @param array         $parameters
                     *
                     * @return PushRecipient
                     */
                    public function persistRecipient(PushRecipient $recipient, array $parameters)
                    {
                    
                    }
                }',
                null,
            ],
            [
                '<?php
                class Sample
                {
                    /**
                     * @param resource $resource
                     */
                    public function setResource($resource)
                    {
                    }
                }',
                null,
            ],
            'by-reference argument with native type and generic docblock type' => [
                '<?php
                class Sample
                {
                    /**
                     * @param array<int, bool|int|float|string|null> $values
                     */
                    private function swap(array &$values, int $a, int $b): void
                    {
                    }
                }',
            ],
            'by-reference argument with native class type' => [
                '<?php
                class Sample
                {
                    /**
                     * @param Value $value
                     */
                    public function update(Value &$value)
                    {
                    }
                }',
            ],
            'by-reference and variadic arguments without native type' => [
                '<?php
                class Sample
                {
                    /**
                     * @param Value $value
                     * @param string|null $names
                     */
                    public function update(&$value, ...$names)
                    {
                    }
                }',
            ],
            'arguments with native types that are not class names' => [
                '<?php
                class Sample
                {
                    /**
                     * @param \\Closure $callback
                     * @param array $values
                     * @param Value $value
                     * @param \\Closure $handler
                     * @param Value $items
                     */
                    public function update(callable &$callback, array &$values, ?Value &$value, callable $handler, Value ...$items)
                    {
                    }
                }',
            ],
            'pseudo type in docblock' => [
                '<?php
                class Sample
                {
                    /**
                     * @param list $items
                     * @param integer $count
                     * @param false|null $flag
                     * @param true $ok
                     * @param NULL $nothing
                     */
                    public function set($items, $count, $flag = null, $ok, $nothing)
                    {
                    }
                }',
            ],
            'docblock type that is not a native type' => [
                '<?php
                class Sample
                {
                    /**
                     * @param array<int, string> $values
                     * @param non-empty-string $name
                     */
                    public function set($values, $name)
                    {
                    }
                }',
            ],
        ];
    }

    public function provideFileCases()
    {
        return [
            [
                '<?php
                
                namespace Paysera\PhpCsFixerConfig\Tests\Fixer\PhpBasic\Feature\Fixtures;

                class DummyChild extends DummyParent
                {
                    /**
                     * Sets application
                     *
                     * @param \ArrayAccess $application
                     */
                    public function setApplication($application)
                    {
                        $this->application = $application;
                    }
                }',
                new SplFileInfo(__DIR__ . '/Fixtures/DummyChild.php')
            ],
            [
                '<?php
                
                namespace Paysera\PhpCsFixerConfig\Tests\Fixer\PhpBasic\Feature\Fixtures;

                class ImplementingClass implements DenormalizerInterface
                {
                    /**
                     * @param \SplFileInfo $something
                     */
                    public function make($something)
                    {
                        $something->getType();
                    }
                }',
                new SplFileInfo(__DIR__ . '/Fixtures/ImplementingClass.php')
            ],
        ];
    }

    public function createFixerFactory(): FixerFactory
    {
        $fixerFactory = parent::createFixerFactory();
        $fixerFactory->registerCustomFixers([
            new TypeHintingArgumentsFixer(),
        ]);
        return $fixerFactory;
    }

    public function getFixerName(): string
    {
        return 'Paysera/php_basic_feature_type_hinting_arguments';
    }
}
