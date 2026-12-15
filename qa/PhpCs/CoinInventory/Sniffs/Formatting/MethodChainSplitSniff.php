<?php

declare(strict_types=1);

namespace CoinInventory\Sniffs\Formatting;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * A chain of object operators is either entirely on one line, or every link starts its own line:
 *
 *     $this->callOne()->callTwo(); // allowed
 *
 *     $this
 *         ->callOne()
 *         ->callTwo(); // allowed
 *
 *     $this->callOne()
 *         ->callTwo(); // error: once split, split every link
 *
 * Indentation of the split links is checked by PEAR.WhiteSpace.ObjectOperatorIndent.
 */
final class MethodChainSplitSniff implements Sniff
{
    private const array OPERATORS = [\T_OBJECT_OPERATOR, \T_NULLSAFE_OBJECT_OPERATOR];

    public int $indent = 4;

    /**
     * @return list<int|string>
     */
    public function register(): array
    {
        return self::OPERATORS;
    }

    public function process(File $phpcsFile, int $stackPtr): void
    {
        if (null !== $this->previousLink(phpcsFile: $phpcsFile, operator: $stackPtr)) {
            return; // not the first link: the chain is handled from its first operator
        }

        $chain = [$stackPtr];
        $next = $this->nextLink(phpcsFile: $phpcsFile, operator: $stackPtr);

        while (null !== $next) {
            $chain[] = $next;
            $next = $this->nextLink(phpcsFile: $phpcsFile, operator: $next);
        }

        if (\count($chain) < 2) {
            return;
        }

        $split = \array_filter(
            $chain,
            fn (int $operator): bool => $this->startsLine(phpcsFile: $phpcsFile, operator: $operator),
        );

        if ([] === $split || \count($split) === \count($chain)) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $indent = \str_repeat(' ', $this->lineIndent(phpcsFile: $phpcsFile, operator: $stackPtr) + $this->indent);

        foreach ($chain as $operator) {
            if ($this->startsLine(phpcsFile: $phpcsFile, operator: $operator)) {
                continue;
            }

            $fix = $phpcsFile->addFixableError(
                error: 'Method chain is split over several lines, so "%s" must start its own line',
                stackPtr: $operator,
                code: 'NotSplit',
                data: [$tokens[$operator]['content']],
            );

            if (!$fix) {
                continue;
            }

            $phpcsFile->fixer->beginChangeset();

            if (\T_WHITESPACE === $tokens[$operator - 1]['code']) {
                $phpcsFile->fixer->replaceToken(stackPtr: $operator - 1, content: '');
            }

            $phpcsFile->fixer->addContentBefore(stackPtr: $operator, content: $phpcsFile->eolChar . $indent);
            $phpcsFile->fixer->endChangeset();
        }
    }

    /**
     * The operator of the previous link, if $operator continues a chain.
     */
    private function previousLink(File $phpcsFile, int $operator): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $ptr = $phpcsFile->findPrevious(types: Tokens::EMPTY_TOKENS, start: $operator - 1, exclude: true);

        // Skip call arguments and array access: ->foo(...)[...]
        $closers = [\T_CLOSE_PARENTHESIS, \T_CLOSE_SQUARE_BRACKET];

        while (false !== $ptr && \in_array($tokens[$ptr]['code'], $closers, true)) {
            $opener = $tokens[$ptr]['parenthesis_opener'] ?? $tokens[$ptr]['bracket_opener'] ?? null;

            if (null === $opener) {
                return null;
            }

            $ptr = $phpcsFile->findPrevious(types: Tokens::EMPTY_TOKENS, start: $opener - 1, exclude: true);
        }

        if (false === $ptr || !\in_array($tokens[$ptr]['code'], [\T_STRING, \T_VARIABLE], true)) {
            return null;
        }

        $before = $phpcsFile->findPrevious(types: Tokens::EMPTY_TOKENS, start: $ptr - 1, exclude: true);

        return false !== $before && \in_array($tokens[$before]['code'], self::OPERATORS, true)
            ? $before
            : null;
    }

    /**
     * The operator of the next link, if the chain continues after $operator.
     */
    private function nextLink(File $phpcsFile, int $operator): ?int
    {
        $tokens = $phpcsFile->getTokens();
        $name = $phpcsFile->findNext(types: Tokens::EMPTY_TOKENS, start: $operator + 1, exclude: true);

        if (false === $name) {
            return null;
        }

        $ptr = $phpcsFile->findNext(types: Tokens::EMPTY_TOKENS, start: $name + 1, exclude: true);

        // Skip call arguments and array access: ->foo(...)[...]
        $openers = [\T_OPEN_PARENTHESIS, \T_OPEN_SQUARE_BRACKET];

        while (false !== $ptr && \in_array($tokens[$ptr]['code'], $openers, true)) {
            $closer = $tokens[$ptr]['parenthesis_closer'] ?? $tokens[$ptr]['bracket_closer'] ?? null;

            if (null === $closer) {
                return null;
            }

            $ptr = $phpcsFile->findNext(types: Tokens::EMPTY_TOKENS, start: $closer + 1, exclude: true);
        }

        return false !== $ptr && \in_array($tokens[$ptr]['code'], self::OPERATORS, true)
            ? $ptr
            : null;
    }

    private function startsLine(File $phpcsFile, int $operator): bool
    {
        $tokens = $phpcsFile->getTokens();
        $previous = $phpcsFile->findPrevious(types: Tokens::EMPTY_TOKENS, start: $operator - 1, exclude: true);

        return false !== $previous && $tokens[$previous]['line'] !== $tokens[$operator]['line'];
    }

    /**
     * Indentation of the line on which the chain's subject ends.
     */
    private function lineIndent(File $phpcsFile, int $operator): int
    {
        $tokens = $phpcsFile->getTokens();
        $subject = $phpcsFile->findPrevious(types: Tokens::EMPTY_TOKENS, start: $operator - 1, exclude: true);
        $first = $phpcsFile->findFirstOnLine(
            types: \T_WHITESPACE,
            start: false === $subject ? $operator : $subject,
            exclude: true,
        );

        return false === $first
            ? 0
            : $tokens[$first]['column'] - 1;
    }
}
