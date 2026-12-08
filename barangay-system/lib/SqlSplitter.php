<?php

declare(strict_types=1);

/**
 * Splits an SQL dump into single statements.
 *
 * Unlike explode(';'), this understands quoted text, so a semicolon inside a
 * saved certificate (CSS, &#039; entities, purposes like "work; abroad") does
 * not cut a statement in half. Handles the files written by this system
 * (old and new versions), mysqldump / mariadb-dump and phpMyAdmin exports:
 *
 *  - '…' and "…" strings with backslash escapes and doubled quotes
 *  - `…` quoted names
 *  - -- and # line comments, block comments (kept when they are
 *    MySQL version comments such as a "/*!40101 SET … *\/" line)
 *  - DELIMITER lines
 */
class SqlSplitter
{
    /**
     * @return string[] statements without the trailing delimiter
     * @throws RuntimeException when a quote or comment is never closed
     */
    public static function split(string $sql): array
    {
        // Drop a UTF-8 byte order mark if the file has one.
        if (strncmp($sql, "\xEF\xBB\xBF", 3) === 0) {
            $sql = substr($sql, 3);
        }

        $statements = [];
        $current    = '';
        $delimiter  = ';';
        $len        = strlen($sql);
        $i          = 0;
        $atLineStart = true;

        while ($i < $len) {
            // Copy ordinary text in one go (fast path for large dumps).
            $run = strcspn($sql, "'\"`-#/\nDd" . $delimiter[0], $i);
            if ($run > 0) {
                $current .= substr($sql, $i, $run);
                $i += $run;
                $atLineStart = false;
                continue;
            }

            $ch = $sql[$i];

            // DELIMITER command (only valid at the start of a line)
            if ($atLineStart && trim($current) === '' && strncasecmp(substr($sql, $i, 10), 'DELIMITER ', 10) === 0) {
                $eol = strpos($sql, "\n", $i);
                $line = $eol === false ? substr($sql, $i) : substr($sql, $i, $eol - $i);
                $new = trim(substr($line, 10));
                if ($new !== '') {
                    $delimiter = $new;
                }
                $i = $eol === false ? $len : $eol + 1;
                $current = '';
                continue;
            }

            // Quoted strings and names
            if ($ch === "'" || $ch === '"' || $ch === '`') {
                $end = self::skipQuoted($sql, $i, $ch);
                $current .= substr($sql, $i, $end - $i);
                $i = $end;
                $atLineStart = false;
                continue;
            }

            // -- comment (MySQL needs whitespace after the dashes) and # comment
            if (($ch === '-' && substr($sql, $i, 2) === '--' && ($i + 2 >= $len || ctype_space($sql[$i + 2])))
                || $ch === '#') {
                $eol = strpos($sql, "\n", $i);
                $i = $eol === false ? $len : $eol + 1;
                $current .= "\n";
                $atLineStart = true;
                continue;
            }

            // Block comment; /*! … */ is executable and is kept
            if ($ch === '/' && ($sql[$i + 1] ?? '') === '*') {
                $end = strpos($sql, '*/', $i + 2);
                if ($end === false) {
                    throw new RuntimeException('The file ends inside a comment. It may be incomplete.');
                }
                if (($sql[$i + 2] ?? '') === '!') {
                    $current .= substr($sql, $i, $end + 2 - $i);
                } else {
                    $current .= ' ';
                }
                $i = $end + 2;
                $atLineStart = false;
                continue;
            }

            // Statement delimiter
            if ($ch === $delimiter[0] && substr($sql, $i, strlen($delimiter)) === $delimiter) {
                $stmt = trim($current);
                if ($stmt !== '') {
                    $statements[] = $stmt;
                }
                $current = '';
                $i += strlen($delimiter);
                $atLineStart = false;
                continue;
            }

            $current .= $ch;
            $atLineStart = ($ch === "\n");
            $i++;
        }

        $tail = trim($current);
        if ($tail !== '') {
            $statements[] = $tail;
        }
        return $statements;
    }

    /** Position just after the closing quote that matches the one at $start. */
    private static function skipQuoted(string $sql, int $start, string $quote): int
    {
        $len = strlen($sql);
        $i   = $start + 1;
        while ($i < $len) {
            $ch = $sql[$i];
            if ($ch === '\\' && $quote !== '`') {
                $i += 2;
                continue;
            }
            if ($ch === $quote) {
                if (($sql[$i + 1] ?? '') === $quote) { // doubled quote = literal quote
                    $i += 2;
                    continue;
                }
                return $i + 1;
            }
            $i++;
        }
        throw new RuntimeException('The file ends inside quoted text. It may be incomplete or damaged.');
    }
}
