<?php

declare(strict_types=1);

namespace Paysera\PhpCsFixerConfig\Tests\Fixer\PhpBasic\CodeStyle;

use Paysera\PhpCsFixerConfig\Fixer\PhpBasic\CodeStyle\DefaultValuesInConstructorFixer;
use Paysera\PhpCsFixerConfig\Tests\AbstractPayseraFixerTestCase;
use PhpCsFixer\FixerFactory;

final class DefaultValuesInConstructorFixerTest extends AbstractPayseraFixerTestCase
{
    /**
     * @dataProvider provideCases
     */
    public function testFix(string $expected, string $input = null)
    {
        $this->doTest($expected, $input);
    }

    public function provideCases(): array
    {
        $data = [
            [
                '<?php
                class Sample
                {
                    private $defaultArray;
                    private $value;
                    private $defaultInteger;
                
                    public function __construct()
                    {
                        $this->value = new ArrayCollection();
                        $this->defaultArray = [];
                        $this->defaultInteger = 1;
                    }
                }',
                '<?php
                class Sample
                {
                    private $defaultArray = [];
                    private $value;
                    private $defaultInteger = 1;
                
                    public function __construct()
                    {
                        $this->value = new ArrayCollection();
                    }
                }',
            ],
            [
                '<?php
                class Sample
                {
                    private $defaultArray;
                    private $defaultInteger;
                    private $defaultVariable;
                
                    public function __construct()
                    {
                        $this->defaultArray = [];
                        $this->defaultInteger = 1;
                    }
                
                    public function doSomething()
                    {
                    }
                }',
                '<?php
                class Sample
                {
                    private $defaultArray = [];
                    private $defaultInteger = 1;
                    private $defaultVariable;
                
                    public function doSomething()
                    {
                    }
                }',
            ],
            [
                '<?php
                class Sample
                {
                    private $defaultArray;
                    private $defaultInteger;
                    private readonly string $defaultVariable;
                
                    public function __construct()
                    {
                        $this->defaultArray = [];
                        $this->defaultInteger = 1;
                    }
                
                    public function doSomething()
                    {
                    }
                }',
                '<?php
                class Sample
                {
                    private $defaultArray = [];
                    private $defaultInteger = 1;
                    private readonly string $defaultVariable;
                
                    public function doSomething()
                    {
                    }
                }',
            ],
            [
                '<?php
                class Sample
                {
                    private $defaultArray;
                    private $defaultInteger;
                    private static string $defaultVariable = \'\';
                
                    public function __construct()
                    {
                        $this->defaultArray = [];
                        $this->defaultInteger = 1;
                    }
                
                    public function doSomething()
                    {
                    }
                }',
                '<?php
                class Sample
                {
                    private $defaultArray = [];
                    private $defaultInteger = 1;
                    private static string $defaultVariable = \'\';
                
                    public function doSomething()
                    {
                    }
                }',
            ],
            [
                '<?php
                class Sample extends ParentClass
                {
                    private $defaultArray;
                    private $defaultInteger;
                    private $defaultVariable;
                
                    public function __construct()
                    {
                        parent::__construct();
                        $this->defaultArray = [];
                        $this->defaultInteger = 1;
                    }
                
                    public function doSomething()
                    {
                    }
                }',
                '<?php
                class Sample extends ParentClass
                {
                    private $defaultArray = [];
                    private $defaultInteger = 1;
                    private $defaultVariable;
                
                    public function doSomething()
                    {
                    }
                }',
            ],
            [
                '<?php
                class Sample extends ParentClass
                {
                    private $defaultArray;
                    private $defaultBool;
                
                    public function __construct()
                    {
                        parent::__construct();
                        $this->defaultArray = [];
                        $this->defaultBool = true;
                    }
                
                    public function doSomething()
                    {
                    }
                }',
                '<?php
                class Sample extends ParentClass
                {
                    private $defaultArray = [];
                    private $defaultBool = true;
                
                    public function doSomething()
                    {
                    }
                }',
            ],
            [
                '<?php
                class Sample
                {
                    private $defaultArray;
                
                    public function __construct()
                    {
                        $this->defaultArray = [];
                    }
                
                    /**
                     * @var Something $something
                     */
                    public function doSomething(Something $something)
                    {
                        $something->do();
                    }
                }',
                '<?php
                class Sample
                {
                    private $defaultArray = [];
                
                    /**
                     * @var Something $something
                     */
                    public function doSomething(Something $something)
                    {
                        $something->do();
                    }
                }',
            ],
            [
                '<?php
                declare(strict_types=1);
                
                namespace App;
                
                use App\Service;
                
                class Sample
                {
                    private $defaultArray;
                
                    public function __construct()
                    {
                        $this->defaultArray = [];
                    }
                
                    /**
                     * @var Something $something
                     */
                    public function doSomething(Something $something)
                    {
                        $something->do();
                    }
                }',
                '<?php
                declare(strict_types=1);
                
                namespace App;
                
                use App\Service;
                
                class Sample
                {
                    private $defaultArray = [];
                
                    /**
                     * @var Something $something
                     */
                    public function doSomething(Something $something)
                    {
                        $something->do();
                    }
                }',
            ],
            [
                '<?php
                class Sample
                {
                    private $defaultArray;
                
                    public function __construct()
                    {
                        $this->defaultArray = [];
                    }
                
                    public function doSomething()
                    {
                    }
                }',
                '<?php
                class Sample
                {
                    private $defaultArray = [];
                
                    public function doSomething()
                    {
                    }
                }',
            ],
            [
                '<?php
                class Sample
                {
                    private $defaultArray;
                
                    public function __construct()
                    {
                        $this->defaultArray = [
                            \'key\' => \'value\',
                            \'key\' => \'value\',
                        ];
                    }
                
                    public function doSomething()
                    {
                    }
                }',
                '<?php
                class Sample
                {
                    private $defaultArray = [
                        \'key\' => \'value\',
                        \'key\' => \'value\',
                    ];
                
                    public function doSomething()
                    {
                    }
                }',
            ],
            [
                '<?php
                class Sample
                {
                    const DEFAULT_STATE = \'default\';
                    private $defaultArray;
                
                    public function __construct()
                    {
                        $this->defaultArray = [
                            \'key\' => \'value\',
                            \'key\' => \'value\',
                        ];
                    }
                
                    public static function getSomething()
                    {
                        return [];
                    }
                
                    public function doSomething()
                    {
                    }
                }',
                '<?php
                class Sample
                {
                    const DEFAULT_STATE = \'default\';
                    private $defaultArray = [
                        \'key\' => \'value\',
                        \'key\' => \'value\',
                    ];
                
                    public static function getSomething()
                    {
                        return [];
                    }
                
                    public function doSomething()
                    {
                    }
                }',
            ],
            [
                '<?php
                trait MyTrait
                {
                    private $text = \'abc\';
                    
                    private function getText()
                    {
                        return $this->text;
                    }
                }',
                null,
            ],
            [
                '<?php
                declare(strict_types=1);
                
                class A
                {
                    const CONSTANT = \'value\';
                }
                ',
                null,
            ],
            [
                '<?php
                class Sample
                {
                    private \\Countable $countable;
                
                    public function doSomething()
                    {
                    }
                }',
                null,
            ],
            [
                '<?php
                class Sample
                {
                    private ?\\App\\Entity\\User $user;
                
                    public function __construct()
                    {
                        $this->user = null;
                    }
                
                    public function doSomething()
                    {
                    }
                }',
                '<?php
                class Sample
                {
                    private ?\\App\\Entity\\User $user = null;
                
                    public function doSomething()
                    {
                    }
                }',
            ],
            [
                '<?php
                class Sample
                {
                    private $first = 1, $second = 2;
                
                    public function doSomething()
                    {
                    }
                }',
                null,
            ],
            [
                '<?php
                abstract class Sample
                {
                    public final function doSomething()
                    {
                        $value = 1;
                    }
                
                    abstract public function doOther($value = 1);
                }',
                null,
            ],
            [
                '<?php
                class Sample
                {
                    use SomeTrait {
                        doSomething as public;
                    }
                }',
                null,
            ],
        ];

        if (
            (PHP_MAJOR_VERSION === 7 && PHP_MINOR_VERSION >= 4)
            || PHP_MAJOR_VERSION > 7
        ) {
            $php74 = [
                [
                    '<?php
                declare(strict_types=1);
                
                class A
                {
                    public string $text;
                    protected int $number;
                    private array $list;
                    
                    public DateTimeInterface $date;
                    private SomeClass $someClass;
                }
                ',
                    null,
                ],
                [
                    '<?php
                declare(strict_types=1);
                
                class A
                {
                    public ?string $text;
                    
                    public function __construct()
                    {
                        $this->text = \'test\';
                    }
                }
                '
                ],
                [
                    '<?php
                declare(strict_types=1);
                
                class A
                {
                    public const PUBLIC_BAR=\'FOO\';
                    protected const PROTECTED_BAR=\'FOO\';
                    private const PRIVATE_BAR=\'FOO\';
                    
                    public function __construct()
                    {
                        $this->text = \'test\';
                    }
                }
                '
                ],

            ];

            $data = array_merge($data, $php74);
        }

        if (PHP_VERSION_ID >= 80000) {
            $data = array_merge($data, [
                [
                    '<?php
                class Sample
                {
                    private int|string $value;
                
                    public function doSomething()
                    {
                    }
                }',
                    null,
                ],
                [
                    '<?php
                class Sample
                {
                    private int|string $value;
                
                    public function __construct()
                    {
                        $this->value = 1;
                    }
                
                    public function doSomething()
                    {
                    }
                }',
                    '<?php
                class Sample
                {
                    private int|string $value = 1;
                
                    public function doSomething()
                    {
                    }
                }',
                ],
            ]);
        }

        if (PHP_VERSION_ID >= 80100) {
            $data = array_merge($data, [
                [
                    '<?php
                class Sample
                {
                    private MockObject&\\Countable $mock;
                
                    public function doSomething()
                    {
                    }
                }',
                    null,
                ],
                [
                    '<?php
                class Sample
                {
                    private MockObject&Countable $mock;
                
                    public function doSomething()
                    {
                    }
                }',
                    null,
                ],
                [
                    '<?php
                class Sample
                {
                    final public const FIRST = 1;
                    public final const SECOND = 2;
                }',
                    null,
                ],
            ]);
        }

        if (PHP_VERSION_ID >= 80200) {
            $data = array_merge($data, [
                [
                    '<?php
                class Sample
                {
                    private (MockObject&Countable)|null $mock;
                
                    public function doSomething()
                    {
                    }
                }',
                    null,
                ],
                [
                    '<?php
                class Sample
                {
                    private (MockObject&Countable)|null $mock;
                
                    public function __construct()
                    {
                        $this->mock = null;
                    }
                
                    public function doSomething()
                    {
                    }
                }',
                    '<?php
                class Sample
                {
                    private (MockObject&Countable)|null $mock = null;
                
                    public function doSomething()
                    {
                    }
                }',
                ],
            ]);
        }

        return $data;
    }

    public function createFixerFactory(): FixerFactory
    {
        $fixerFactory = parent::createFixerFactory();
        $fixerFactory->registerCustomFixers([
            new DefaultValuesInConstructorFixer(),
        ]);

        return $fixerFactory;
    }

    protected function getFixerName(): string
    {
        return 'Paysera/php_basic_code_style_default_values_in_constructor';
    }
}
