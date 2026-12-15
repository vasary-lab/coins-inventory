<?php

declare(strict_types=1);

namespace CoinInventory\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * The doc comment of a declaration — class, interface, trait, enum, function, method or constant — spans
 * several lines, so every annotation stands on a line of its own and a second one can be added without
 * reformatting the first. A one-line doc comment over a declaration is an error and is fixed automatically.
 *
 * Two cases stay on one line and are not reported here:
 * properties, which SlevomatCodingStandard.Commenting.DisallowOneLinePropertyDocComment already covers,
 * and an inline doc comment annotating a statement, which belongs to the expression and not to a declaration.
 */
final class MultiLineDocCommentSniff implements Sniff
{
    private const array DECLARATIONS = [\T_CLASS, \T_INTERFACE, \T_TRAIT, \T_ENUM, \T_FUNCTION, \T_CONST];

    private const array MODIFIERS = [
        \T_PUBLIC,
        \T_PROTECTED,
        \T_PRIVATE,
        \T_STATIC,
        \T_ABSTRACT,
        \T_FINAL,
        \T_READONLY,
        \T_VAR,
    ];

    /**
     * @return list<int|string>
     */
    public function register(): array
    {
        return [\T_DOC_COMMENT_OPEN_TAG];
    }

    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $closer = $tokens[$stackPtr]['comment_closer'];

        if ($tokens[$closer]['line'] !== $tokens[$stackPtr]['line']) {
            return; // already multi-line
        }

        if (!$this->documentsADeclaration(phpcsFile: $phpcsFile, closer: $closer)) {
            return;
        }

        $fix = $phpcsFile->addFixableError(
            error: 'The doc comment of a declaration spans several lines, one annotation per line',
            stackPtr: $stackPtr,
            code: 'OneLine',
        );

        if (!$fix) {
            return;
        }

        $content = '';

        for ($i = $stackPtr + 1; $i < $closer; $i++) {
            $content .= $tokens[$i]['content'];
        }

        $indent = \str_repeat(' ', $tokens[$stackPtr]['column'] - 1);
        $eol = $phpcsFile->eolChar;

        $phpcsFile->fixer->beginChangeset();
        $phpcsFile->fixer->replaceToken(
            stackPtr: $stackPtr,
            content: '/**' . $eol . $indent . ' * ' . \trim($content),
        );

        for ($i = $stackPtr + 1; $i < $closer; $i++) {
            $phpcsFile->fixer->replaceToken(stackPtr: $i, content: '');
        }

        $phpcsFile->fixer->replaceToken(stackPtr: $closer, content: $eol . $indent . ' */');
        $phpcsFile->fixer->endChangeset();
    }

    private function documentsADeclaration(File $phpcsFile, int $closer): bool
    {
        $tokens = $phpcsFile->getTokens();
        $owner = $this->ownerAfter(phpcsFile: $phpcsFile, start: $closer + 1);

        if (false === $owner) {
            return false;
        }

        if (\in_array($tokens[$owner]['code'], self::DECLARATIONS, true)) {
            return true;
        }

        if (!\in_array($tokens[$owner]['code'], self::MODIFIERS, true)) {
            return false; // a statement: the doc comment annotates an expression, not a declaration
        }

        // A modifier introduces a constant, a method or a property; properties are the Slevomat sniff's.
        $declaration = $phpcsFile->findNext(types: [...self::DECLARATIONS, \T_VARIABLE], start: $owner + 1);

        return false !== $declaration && \T_VARIABLE !== $tokens[$declaration]['code'];
    }

    /**
     * The first token the doc comment can belong to, with any attributes between the two skipped.
     */
    private function ownerAfter(File $phpcsFile, int $start): int|false
    {
        $tokens = $phpcsFile->getTokens();
        $ptr = $phpcsFile->findNext(types: Tokens::EMPTY_TOKENS, start: $start, exclude: true);

        while (false !== $ptr && \T_ATTRIBUTE === $tokens[$ptr]['code']) {
            $attributeCloser = $tokens[$ptr]['attribute_closer'] ?? null;

            if (null === $attributeCloser) {
                return false;
            }

            $ptr = $phpcsFile->findNext(types: Tokens::EMPTY_TOKENS, start: $attributeCloser + 1, exclude: true);
        }

        return $ptr;
    }
}
