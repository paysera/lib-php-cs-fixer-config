<?php

declare(strict_types=1);

namespace Paysera\PhpCsFixerConfig\Tests\Fixer\PhpBasic\CodeStyle;

use Paysera\PhpCsFixerConfig\Fixer\PhpBasic\CodeStyle\ChainedMethodCallsFixer;
use Paysera\PhpCsFixerConfig\Tests\AbstractPayseraFixerTestCase;
use PhpCsFixer\FixerFactory;

final class ChainedMethodCallsFixerTest extends AbstractPayseraFixerTestCase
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
                '<?php class Sample {
                    private function sampleFunction()
                    {
                        return Name::create()
                            ->setName(mb_strtoupper($a))
                            ->setSurname(mb_strtoupper($a))
                        ;
                    }
                }',
                '<?php class Sample {
                    private function sampleFunction()
                    {
                        return Name::create()
                            ->setName(mb_strtoupper($a))
                            ->setSurname(mb_strtoupper($a));
                    }
                }'
            ],
            [
                '<?php
                class Sample
                {
                    private function methodA()
                    {
                        $this
                            ->update(\'WebToPayApiBundle:Location\ConcreteLocation\', \'l\')
                            ->set(\'l.status\', $queryBuilder->expr()->literal(Location\ConcreteLocation::STATUS_INACTIVE))
                            ->set(\'l.updatedAt\', $queryBuilder->expr()->literal($date->format(\'Y-m-d H:i:s\')))
                        ;
                    }
                }',
                null,
            ],
            [
                '<?php
                class Sample
                {
                    private function methodA()
                    {
                        $this
                            ->setHoldHours($pricingResult->getHoldHours())
                            ->setSecondaryHold($pricingResult->getSecondaryHold()->ceil())
                            ->setSecondaryHoldHours($pricingResult->getSecondaryHoldHours())
                            ->setPayment($payment)
                        ;
                    }
                }',
                null,
            ],
            [
                '<?php
                class Sample
                {
                    private function audit(string $eventName, Restriction $restriction)
                    {
                        $this->auditor->audit(
                            $this->auditor->createEvent()
                                ->setName($eventName)
                                ->setData([
                                    "restriction_id" => $restriction->getId(),
                                    "user_id" => $restriction->getUserId(),
                                    "restriction_type" => $restriction->getType(),
                                    "administrator_id" => $this->tokenStorage->getToken() !== null
                                        ? $this->tokenStorage->getToken()->getUsername()
                                        : null,
                                    "awaited_condition_type" => $restriction->getAwaitedConditionType(),
                                    "awaited_condition_removal_type" => $restriction->getAwaitedConditionRemovalType(),
                                ])
                        );
                    }
                }',
                null,
            ],
            [
                '<?php
                return $this->auditor->audit(
                    $this->auditor->createEvent()
                        ->setName($eventName)
                        ->setData($data)
                );',
                null,
            ],
            [
                '<?php
                class Sample
                {
                    private function methodA()
                    {
                        return $this->methodB()->methodC()->methodD();
                    }
                    
                    private function methodB()
                    {
                        return $this->methodA()
                            ->methodC()
                            ->methodD()
                        ;
                    }
                    
                    private function methodC()
                    {
                        return $this->methodA()
                            ->methodB()
                            ->methodD()
                        ;
                    }
                    
                    private function methodD()
                    {
                        return $this
                            ->methodA()
                            ->methodB()
                            ->methodC()
                        ;
                    }
                }',
                '<?php
                class Sample
                {
                    private function methodA()
                    {
                        return $this->methodB()->methodC()->methodD();
                    }
                    
                    private function methodB()
                    {
                        return $this->methodA()->methodC()
                            ->methodD();
                    }
                    
                    private function methodC()
                    {
                        return $this->methodA()
                            ->methodB()->methodD();
                    }
                    
                    private function methodD()
                    {
                        return $this
                            ->methodA()
                            ->methodB()
                            ->methodC();
                    }
                }'
            ],
            [
                '<?php
                class Sample
                {
                    private function methodA()
                    {
                        if ($this->methodB()
                            ->methodC()
                            ->methodD())
                        {
                            return true;
                        }
                        
                        return false;
                    }
                    
                    private function methodB()
                    {
                    }
                    
                    private function methodC()
                    {
                    }
                    
                    private function methodD()
                    {
                    }
                }',
                '<?php
                class Sample
                {
                    private function methodA()
                    {
                        if ($this->methodB()->methodC()
                            ->methodD()) {
                            return true;
                        }
                        
                        return false;
                    }
                    
                    private function methodB()
                    {
                    }
                    
                    private function methodC()
                    {
                    }
                    
                    private function methodD()
                    {
                    }
                }',
            ],
            'call after a multi-line closure argument keeps its indent' => [
                '<?php
class Sample
{
    public function run()
    {
        $paymentManager
            ->method(\'completePayment\')
            ->with(self::callback(static function (Payment $payment) use (&$completedPaymentIds): bool {
                $completedPaymentIds[] = $payment->getId();

                return true;
            }))
            ->will(self::onConsecutiveCalls(...$completionResults))
        ;
    }
}',
                null,
            ],
            'closure as the last argument keeps the semicolon line' => [
                '<?php
class Sample
{
    public function run()
    {
        $poster
            ->expects($this->once())
            ->method(\'post\')
            ->willReturnCallback(function (Transfer $transfer) {
                return $transfer;
            })
        ;
    }
}',
                null,
            ],
            'semicolon after a call that follows a closure argument moves to its own line' => [
                '<?php
class Sample
{
    public function run()
    {
        $paymentManager
            ->method(\'completePayment\')
            ->with(self::callback(static function (Payment $payment): bool {
                return true;
            }))
            ->will(self::onConsecutiveCalls(...$completionResults))
        ;
    }
}',
                '<?php
class Sample
{
    public function run()
    {
        $paymentManager
            ->method(\'completePayment\')
            ->with(self::callback(static function (Payment $payment): bool {
                return true;
            }))
            ->will(self::onConsecutiveCalls(...$completionResults));
    }
}',
            ],
        ];
    }

    public function createFixerFactory(): FixerFactory
    {
        $fixerFactory = parent::createFixerFactory();
        $fixerFactory->registerCustomFixers([
            new ChainedMethodCallsFixer(),
        ]);
        return $fixerFactory;
    }

    public function getFixerName(): string
    {
        return 'Paysera/php_basic_code_style_chained_method_calls';
    }
}
