<?php

declare(strict_types=1);

namespace Tests\Unit;

use PDO;
use PHPUnit\Framework\TestCase;

class DatabaseInitTest extends TestCase
{
    /** @var string */
    private $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/taxe_init_' . uniqid('', true);
        mkdir($this->tempDir, 0775, true);
        foreach (['init.php', 'schema.sql', 'seed.sql'] as $file) {
            self::assertTrue(copy(__DIR__ . '/../../bd/' . $file, $this->tempDir . '/' . $file));
        }
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tempDir . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->tempDir);
    }

    public function testInitializationIsRepeatableAndPreservesPreviousBackups(): void
    {
        $this->runInit();
        $this->runInit();
        $this->runInit();

        self::assertFileExists($this->tempDir . '/taxe.sqlite');
        self::assertFileExists($this->tempDir . '/taxe.sqlite.bak');
        self::assertCount(1, glob($this->tempDir . '/taxe.sqlite.bak.*') ?: []);

        $pdo = new PDO('sqlite:' . $this->tempDir . '/taxe.sqlite');
        self::assertSame(1, (int) $this->queryValue($pdo, 'SELECT COUNT(*) FROM user'));
        self::assertSame(2, (int) $this->queryValue($pdo, 'SELECT COUNT(*) FROM client'));
        self::assertSame(2, (int) $this->queryValue($pdo, 'SELECT COUNT(*) FROM ligne'));
        self::assertSame(2, (int) $this->queryValue($pdo, 'SELECT COUNT(*) FROM reservation'));
        self::assertSame('administrateur', $this->queryValue($pdo, 'SELECT role FROM user'));
        self::assertTrue(password_verify('admin123', (string) $this->queryValue($pdo, 'SELECT password_hash FROM user')));
        self::assertSame(
            '20261208000000_add_reservation_ownership_and_user_trash.sql',
            $this->queryValue($pdo, 'SELECT name FROM _migrations')
        );
    }

    public function testOwnershipMigrationPreservesExistingReservations(): void
    {
        $pdo = new PDO('sqlite:' . $this->tempDir . '/legacy.sqlite');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec("CREATE TABLE user (id INTEGER PRIMARY KEY, email TEXT, password_hash TEXT, role TEXT)");
        $pdo->exec("CREATE TABLE reservation (id INTEGER PRIMARY KEY, client_id INTEGER, ligne_id INTEGER, places INTEGER, statut TEXT, created_at TEXT)");
        $pdo->exec("INSERT INTO user VALUES (1, 'admin@tax-e.mg', 'hash', 'administrateur')");
        $pdo->exec("INSERT INTO reservation VALUES (9, 3, 4, 2, 'confirmee', CURRENT_TIMESTAMP)");

        $migration = file_get_contents(__DIR__ . '/../../migrations/20261208000000_add_reservation_ownership_and_user_trash.sql');
        self::assertNotFalse($migration);
        $pdo->exec($migration);

        self::assertSame(1, (int) $this->queryValue($pdo, 'SELECT COUNT(*) FROM reservation'));
        self::assertSame(1, (int) $this->queryValue($pdo, 'SELECT created_by FROM reservation WHERE id = 9'));
        self::assertSame(0, (int) $this->queryValue($pdo, 'SELECT COUNT(*) FROM user WHERE deleted_at IS NOT NULL'));
    }

    private function runInit(): void
    {
        $pipes = [];
        $process = proc_open(
            [PHP_BINARY, $this->tempDir . '/init.php'],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $this->tempDir
        );
        self::assertIsResource($process);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        self::assertSame(0, proc_close($process), (string) $stdout . (string) $stderr);
    }

    /** @return mixed */
    private function queryValue(PDO $pdo, string $sql)
    {
        $statement = $pdo->query($sql);
        if ($statement === false) {
            throw new \RuntimeException('SQLite query failed: ' . $sql);
        }
        return $statement->fetchColumn();
    }
}