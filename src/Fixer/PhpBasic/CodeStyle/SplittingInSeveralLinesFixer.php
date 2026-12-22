<?php

declare(strict_types=1);

namespace Paysera\PhpCsFixerConfig\Fixer\PhpBasic\CodeStyle;

use Paysera\PhpCsFixerConfig\Parser\Entity\ComplexItemList;
use Paysera\PhpCsFixerConfig\Parser\Entity\ContextualToken;
use Paysera\PhpCsFixerConfig\Parser\ContextualTokenBuilder;
use Paysera\PhpCsFixerConfig\Parser\Entity\EmptyToken;
use Paysera\PhpCsFixerConfig\Parser\GroupSeparatorHelper;
use Paysera\PhpCsFixerConfig\Parser\Entity\ItemInterface;
use Paysera\PhpCsFixerConfig\Parser\Parser;
use Paysera\PhpCsFixerConfig\Parser\Entity\SeparatedItemList;
use PhpCsFixer\AbstractFixer;
use PhpCsFixer\Fixer\WhitespacesAwareFixerInterface;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\Tokens;
use SplFileInfo;

final class SplittingInSeveralLinesFixer extends AbstractFixer implements WhitespacesAwareFixerInterface
{
    private Parser $parser;
    private ContextualTokenBuilder $contextualTokenBuilder;

    public function __construct()
    {
        parent::__construct();

        $this->parser = new Parser(new GroupSeparatorHelper());
        $this->contextualTokenBuilder = new ContextualTokenBuilder();
    }

    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'Formats new lines, whitespaces and operators as needed when splitting in several lines.',
            [
                new CodeSample(
                    <<<'PHP'
<?php
class Sample
{
    public function sampleFunction()
    {
        $a = 1;
        $b = 2;
        $c = 3;
        $d = 4;
        
        if ($a === 1) {
            if ($b === 2) {
                in_array($a, [1,
                    2, 3, 4,5,  ]);
            }
        }
        
        in_array($a, [1,
            2, 3, 4,5  ], true);

        return ((
            $a
            &&
            $b
        ) ||
            (
            $c
            &&
            $d
        ));
    }
}

PHP,
                ),
            ],
        );
    }

    public function getName(): string
    {
        return 'Paysera/php_basic_code_style_splitting_in_several_lines';
    }

    public function getPriority(): int
    {
        // Should run before TrailingCommaInMultilineArrayFixer
        return 1;
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return true;
    }

    protected function applyFix(SplFileInfo $file, Tokens $tokens): void
    {
        $startEndTokens = [
            '=' => ';',
            'return' => ';',
            '(' => ')',
            '[' => ']',
        ];

        $firstToken = $this->contextualTokenBuilder->buildFromTokens($tokens);

        $token = $firstToken;
        do {
            foreach ($startEndTokens as $startValue => $endValue) {
                if ($token->getContent() === $startValue) {
                    $processResult = $this->processForClosureAndFunctionParameters($token, $endValue);
                    $token = $processResult ?? $token;

                    if ($processResult === null) {
                        $groupedItem = $this->parser->parseUntil($token, $endValue);
                        $this->fixWhitespaceForItem($groupedItem);

                        $token = $groupedItem->lastToken();
                    }
                }
            }

            $token = $token->getNextToken();
        } while ($token !== null);

        $this->contextualTokenBuilder->overrideTokens($tokens, $firstToken);
    }

    private function fixWhitespaceForItem(ItemInterface $groupedItem): void
    {
        $standardIndent = $this->whitespacesConfig->getIndent();

        $itemLists = $groupedItem->getComplexItemLists();
        foreach ($itemLists as $itemList) {
            if (!$itemList->isSplitIntoSeveralLines()) {
                continue;
            }

            if ($this->isItemListUnsupported($itemList)) {
                continue;
            }

            $prefixItem = $itemList->getFirstPrefixItem();
            $tokenForIndent = $prefixItem !== null
                ? $prefixItem->firstToken()
                : $itemList->firstToken()->previousNonWhitespaceToken();
            $firstLineIndent = $tokenForIndent->getLineIndent();

            $skipPrefixHandling = $itemList instanceof SeparatedItemList && $itemList->getSeparator() === '->';

            $contentIndent = $skipPrefixHandling ? $this->getFirstContentLineIndent($itemList) : $firstLineIndent;
            $indent = "\n" . $contentIndent . $standardIndent;
            $lastIndent = "\n" . $firstLineIndent;

            if (!$skipPrefixHandling) {
                $this->ensureContentForPrefixWhitespace($itemList, $indent);
            }
            $this->ensureContentForPostfixWhitespace($itemList, $lastIndent);

            if ($itemList instanceof SeparatedItemList) {
                $this->fixSeparators($itemList, $indent);
            }
        }
    }

    private function getFirstContentLineIndent(ComplexItemList $itemList): string
    {
        return $itemList->getContentItems()->current()->firstToken()->getLineIndent();
    }

    private function ensureContentForPrefixWhitespace(ComplexItemList $itemList, string $content): void
    {
        $prefixWhitespaceItem = $itemList->getFirstPrefixWhitespaceItem();

        $prefixWhitespaceToken = null;
        if ($prefixWhitespaceItem !== null) {
            $prefixWhitespaceToken = $prefixWhitespaceItem->firstToken();
            if (!$prefixWhitespaceToken->isWhitespace()) {
                $prefixWhitespaceToken = null;
            }
        }

        if ($prefixWhitespaceToken !== null) {
            if ($prefixWhitespaceItem->lastToken()->getContent() !== $content) {
                $prefixWhitespaceToken->replaceWith(new ContextualToken($content));
            }

            return;
        }

        $token = new ContextualToken($content);

        $prefixItem = $itemList->getFirstPrefixItem();
        if ($prefixItem !== null) {
            $prefixItem->lastToken()->insertAfter($token);

            return;
        }

        $firstToken = $itemList->firstToken();
        $previousToken = $firstToken->previousToken();
        if ($previousToken instanceof EmptyToken) {
            $beforePreviousToken = $previousToken->previousToken();
            if ($beforePreviousToken !== null && $beforePreviousToken->isWhitespace()) {
                $beforePreviousToken->replaceWith($token);
            } else {
                $previousToken->insertBefore($token);
            }
        } elseif ($previousToken === null || !$previousToken->isWhitespace()) {
            $firstToken->insertBefore($token);
        }
    }

    private function ensureContentForPostfixWhitespace(ComplexItemList $itemList, string $content): void
    {
        $postfixWhitespaceItem = $itemList->getFirstPostfixWhitespaceItem();

        $postfixWhitespaceToken = null;
        if ($postfixWhitespaceItem !== null) {
            $postfixWhitespaceToken = $postfixWhitespaceItem->lastToken();
            if (!$postfixWhitespaceToken->isWhitespace()) {
                $postfixWhitespaceToken = null;
            }
        }

        if ($postfixWhitespaceToken !== null) {
            if ($postfixWhitespaceToken->getContent() !== $content) {
                $postfixWhitespaceToken->replaceWith(new ContextualToken($content));
            }

            return;
        }

        $token = new ContextualToken($content);

        $postfixItem = $itemList->getFirstPostfixItem();
        if ($postfixItem !== null) {
            $postfixItem->firstToken()->insertBefore($token);

            return;
        }

        $lastToken = $itemList->lastToken();
        $nextToken = $lastToken->nextToken();
        if ($nextToken === null || (!$nextToken->isWhitespace() && !$nextToken instanceof EmptyToken)) {
            $lastToken->insertAfter($token);
        }
    }

    private function fixSeparators(SeparatedItemList $itemList, string $indent): void
    {
        $separator = $itemList->getSeparator();

        if ($separator === '->') {
            $whitespaceBefore = $indent;
            $whitespaceAfter = null;
            $forceWhitespace = false;
        } elseif ($separator === ',') {
            $whitespaceBefore = null;
            $whitespaceAfter = $indent;
            $forceWhitespace = true;
        } else {
            $whitespaceBefore = $indent;
            $whitespaceAfter = ' ';
            $forceWhitespace = true;
        }

        foreach ($itemList->getSeparatorItems() as $item) {
            $this->fixWhitespaceBefore($item, $whitespaceBefore, $forceWhitespace);
            $this->fixWhitespaceAfter($item, $whitespaceAfter, $forceWhitespace);
        }

        $separatorAfterContents = $itemList->getSeparatorAfterContents();
        if ($separatorAfterContents !== null) {
            $this->fixWhitespaceBefore($separatorAfterContents, $whitespaceBefore, $forceWhitespace);
        }
    }

    private function isItemListUnsupported(ComplexItemList $itemList): bool
    {
        return (
            $itemList instanceof SeparatedItemList
            && in_array($itemList->getSeparator(), ['.', '?', ':'], true)
        );
    }

    private function fixWhitespaceBefore(ItemInterface $item, ?string $whitespaceBefore, bool $forceWhitespace): void
    {
        $firstToken = $item->firstToken();
        if ($firstToken->isWhitespace()) {
            $this->replaceWithIfNeeded($firstToken, $whitespaceBefore);
        } elseif ($forceWhitespace && $whitespaceBefore !== null) {
            $firstToken->insertBefore(new ContextualToken($whitespaceBefore));
        }
    }

    private function fixWhitespaceAfter(ItemInterface $item, ?string $whitespaceAfter, bool $forceWhitespace): void
    {
        $lastToken = $item->lastToken();
        if ($lastToken->isWhitespace()) {
            $this->replaceWithIfNeeded($lastToken, $whitespaceAfter);
        } elseif ($forceWhitespace && $whitespaceAfter !== null) {
            $lastToken->insertAfter(new ContextualToken($whitespaceAfter));
        }
    }

    private function replaceWithIfNeeded(ContextualToken $token, ?string $replacement = null): void
    {
        if ($replacement === null) {
            $token->previousToken()->setNextContextualToken($token->getNextToken());

            return;
        }

        if ($this->hasExtraLinesWithCorrectEnding($token->getContent(), $replacement)) {
            return;
        }

        $token->replaceWith(new ContextualToken($replacement));
    }

    private function hasExtraLinesWithCorrectEnding(string $current, string $replacement): bool
    {
        return (
            substr($replacement, 0, 1) === "\n"
            && substr($current, 0, 1) === "\n"
            && substr($current, -strlen($replacement)) === $replacement
        );
    }

    private function processForClosureAndFunctionParameters(ContextualToken $token, string $endValue): ?ContextualToken
    {
        if ($token->getContent() === '(') {
            if ($token->nextNonWhitespaceToken()->getContent() === 'function') {
                return $token;
            }

            if (
                $token
                    ->previousNonWhitespaceToken()
                    ->previousNonWhitespaceToken()
                    ->getContent() === 'function'
            ) {
                return $this->parser->parseUntil($token, $endValue)->lastToken();
            }
        }

        return null;
    }
}
