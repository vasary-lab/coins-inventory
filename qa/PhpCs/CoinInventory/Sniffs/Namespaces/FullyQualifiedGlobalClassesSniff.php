<?php

declare(strict_types=1);

namespace CoinInventory\Sniffs\Namespaces;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;

/**
 * Classes of the global namespace (PHP built-ins and non-namespaced libraries) are referenced fully qualified,
 * never imported:
 *
 *     use DateTimeImmutable; // error
 *     new \DateTimeImmutable(); // required
 *
 * The fixer removes the import and qualifies the class in code and in docblocks.
 */
final class FullyQualifiedGlobalClassesSniff implements Sniff
{
    /**
     * @return list<int|string>
     */
    public function register(): array
    {
        return [\T_USE];
    }

    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();

        if (!$this->isClassImport(phpcsFile: $phpcsFile, use: $stackPtr)) {
            return;
        }

        $nameStart = $phpcsFile->findNext(types: Tokens::EMPTY_TOKENS, start: $stackPtr + 1, exclude: true);
        $end = $phpcsFile->findNext(types: [\T_SEMICOLON, \T_COMMA, \T_OPEN_USE_GROUP], start: $stackPtr + 1);

        if (false === $nameStart || false === $end || \T_SEMICOLON !== $tokens[$end]['code']) {
            return; // group/multiple imports are reported by Slevomat
        }

        $name = \trim($phpcsFile->getTokensAsString(start: $nameStart, length: $end - $nameStart));

        if (1 !== \preg_match('/^\\\\?([A-Za-z_][A-Za-z0-9_]*)(\s+as\s+([A-Za-z_][A-Za-z0-9_]*))?$/i', $name, $match)) {
            return; // a namespaced class: importing it is fine
        }

        $class = $match[1];
        $alias = $match[3] ?? $class;
        $fix = $phpcsFile->addFixableError(
            error: 'Global class %s must not be imported; reference it as \\%s',
            stackPtr: $stackPtr,
            code: 'Imported',
            data: [$class, $class],
        );

        if (!$fix) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        $this->removeImport(phpcsFile: $phpcsFile, use: $stackPtr, semicolon: $end);
        $this->qualifyReferences(phpcsFile: $phpcsFile, after: $end, alias: $alias, class: $class);
        $phpcsFile->fixer->endChangeset();
    }

    /**
     * A top-level `use Foo;` — not a trait use inside a class, not a closure use, not `use function`.
     */
    private function isClassImport(File $phpcsFile, int $use): bool
    {
        $tokens = $phpcsFile->getTokens();

        if ([] !== $tokens[$use]['conditions']) {
            return false;
        }

        $next = $phpcsFile->findNext(types: Tokens::EMPTY_TOKENS, start: $use + 1, exclude: true);

        return false !== $next
            && \T_OPEN_PARENTHESIS !== $tokens[$next]['code']
            && !\in_array(\strtolower($tokens[$next]['content']), ['function', 'const'], true);
    }

    private function removeImport(File $phpcsFile, int $use, int $semicolon): void
    {
        $tokens = $phpcsFile->getTokens();

        for ($i = $use; $i <= $semicolon; $i++) {
            $phpcsFile->fixer->replaceToken(stackPtr: $i, content: '');
        }

        if (!isset($tokens[$semicolon + 1]) || \T_WHITESPACE !== $tokens[$semicolon + 1]['code']) {
            return;
        }

        $phpcsFile->fixer->replaceToken(stackPtr: $semicolon + 1, content: '');
    }

    private function qualifyReferences(File $phpcsFile, int $after, string $alias, string $class): void
    {
        $tokens = $phpcsFile->getTokens();
        $notAReference = [
            \T_OBJECT_OPERATOR,
            \T_NULLSAFE_OBJECT_OPERATOR,
            \T_DOUBLE_COLON,
            \T_NS_SEPARATOR,
            \T_FUNCTION,
            \T_CONST,
        ];
        $pattern = '/(?<![\\\\\w$])' . \preg_quote($alias, '/') . '(?![\w\\\\])/';

        for ($i = $after + 1, $count = \count($tokens); $i < $count; $i++) {
            if (\T_DOC_COMMENT_STRING === $tokens[$i]['code']) {
                $content = (string)\preg_replace($pattern, '\\' . $class, $tokens[$i]['content']);

                if ($content !== $tokens[$i]['content']) {
                    $phpcsFile->fixer->replaceToken(stackPtr: $i, content: $content);
                }

                continue;
            }

            if (\T_STRING !== $tokens[$i]['code'] || 0 !== \strcasecmp($tokens[$i]['content'], $alias)) {
                continue;
            }

            $previous = $phpcsFile->findPrevious(types: Tokens::EMPTY_TOKENS, start: $i - 1, exclude: true);

            if (false !== $previous && \in_array($tokens[$previous]['code'], $notAReference, true)) {
                continue;
            }

            $phpcsFile->fixer->replaceToken(stackPtr: $i, content: '\\' . $class);
        }
    }
}
