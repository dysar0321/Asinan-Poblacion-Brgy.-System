<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/** The restore must not cut statements at semicolons that are inside text. */
class SqlSplitterTest extends TestCase
{
    public function testSemicolonsInsideQuotesStayInOneStatement(): void
    {
        $sql = "INSERT INTO t VALUES ('a;b', 'it\\'s; fine', \"x;y\", 'O''Brien;');\nSELECT 1;";
        $parts = SqlSplitter::split($sql);
        $this->assertCount(2, $parts);
        $this->assertStringContainsString("'O''Brien;'", $parts[0]);
        $this->assertSame('SELECT 1', $parts[1]);
    }

    public function testCertificateHtmlWithCssAndEntities(): void
    {
        $html = "<style>body { margin: 0; padding: 0; }</style><p>O&#039;Brien&amp;Co; &nbsp;</p>";
        $sql  = "INSERT INTO document_archives (final_html) VALUES ('" . addslashes($html) . "');\nINSERT INTO x VALUES (1);";
        $parts = SqlSplitter::split($sql);
        $this->assertCount(2, $parts);
    }

    public function testCommentsAreSkippedButVersionCommentsKept(): void
    {
        $sql = "-- comment; with semicolon\n# another; one\n/* block; comment */\n/*!40101 SET NAMES utf8mb4 */;\nSELECT '--not a comment';";
        $parts = SqlSplitter::split($sql);
        $this->assertCount(2, $parts);
        $this->assertSame('/*!40101 SET NAMES utf8mb4 */', $parts[0]);
        $this->assertSame("SELECT '--not a comment'", $parts[1]);
    }

    public function testDelimiterCommand(): void
    {
        $sql = "DELIMITER ;;\nCREATE TRIGGER x BEFORE INSERT ON t FOR EACH ROW BEGIN SET @a = 1; END;;\nDELIMITER ;\nSELECT 2;";
        $parts = SqlSplitter::split($sql);
        $this->assertCount(2, $parts);
        $this->assertStringContainsString('SET @a = 1; END', $parts[0]);
    }

    public function testUnclosedQuoteIsRejected(): void
    {
        $this->expectException(RuntimeException::class);
        SqlSplitter::split("INSERT INTO t VALUES ('never closed);");
    }

    public function testRealOldBackupSplitsCleanly(): void
    {
        $parts = SqlSplitter::split((string) file_get_contents(__DIR__ . '/fixtures/backup_v1.sql'));
        $creates = array_filter($parts, static fn($p) => stripos($p, 'CREATE TABLE') === 0);
        $this->assertCount(7, $creates, 'the old backup has 7 tables');
        foreach ($parts as $p) {
            $this->assertMatchesRegularExpression('/^(SET|DROP|CREATE|INSERT)\b/i', $p);
        }
    }
}
