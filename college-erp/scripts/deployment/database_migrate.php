<?php

/**
 * Database Migration Script
 * Runs all pending migrations
 */

require_once __DIR__ . '/../../core/bootstrap.php';

use Core\Classes\Database;
use Core\Classes\Logger;

class DatabaseMigrator
{
    private $db;
    private $migrationsPath;
    
    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->migrationsPath = __DIR__ . '/../../database/migrations';
        
        $this->createMigrationsTable();
    }
    
    private function createMigrationsTable()
    {
        $sql = "
            CREATE TABLE IF NOT EXISTS migrations (
                id INT AUTO_INCREMENT PRIMARY KEY,
                migration VARCHAR(255) NOT NULL,
                batch INT NOT NULL,
                executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_migration (migration)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $this->db->query($sql);
    }
    
    public function run()
    {
        echo "Starting database migrations...\n";
        
        $migrationFiles = $this->getMigrationFiles();
        $executedMigrations = $this->getExecutedMigrations();
        $pendingMigrations = array_diff($migrationFiles, $executedMigrations);
        
        if (empty($pendingMigrations)) {
            echo "No pending migrations found.\n";
            return;
        }
        
        $batch = $this->getNextBatchNumber();
        
        foreach ($pendingMigrations as $migration) {
            $this->runMigration($migration, $batch);
        }
        
        echo "All migrations completed successfully!\n";
    }
    
    private function getMigrationFiles()
    {
        $files = glob($this->migrationsPath . '/*.sql');
        $migrations = [];
        
        foreach ($files as $file) {
            $migrations[] = basename($file, '.sql');
        }
        
        sort($migrations);
        return $migrations;
    }
    
    private function getExecutedMigrations()
    {
        $result = $this->db->select("SELECT migration FROM migrations ORDER BY migration");
        return array_column($result, 'migration');
    }
    
    private function getNextBatchNumber()
    {
        $result = $this->db->selectOne("SELECT MAX(batch) as max_batch FROM migrations");
        return ($result['max_batch'] ?? 0) + 1;
    }
    
    private function runMigration($migration, $batch)
    {
        echo "Running migration: $migration\n";
        
        $migrationFile = $this->migrationsPath . '/' . $migration . '.sql';
        
        if (!file_exists($migrationFile)) {
            throw new Exception("Migration file not found: $migrationFile");
        }
        
        $sql = file_get_contents($migrationFile);
        
        // Remove comments and empty lines
        $sql = preg_replace('/--.*$/m', '', $sql);
        $sql = preg_replace('/^\s*$/m', '', $sql);
        
        // Split into individual statements
        $statements = array_filter(explode(';', $sql));
        
        $this->db->beginTransaction();
        
        try {
            foreach ($statements as $statement) {
                $statement = trim($statement);
                if (!empty($statement)) {
                    $this->db->query($statement);
                }
            }
            
            // Record migration
            $this->db->insert('migrations', [
                'migration' => $migration,
                'batch' => $batch
            ]);
            
            $this->db->commit();
            
            echo "✓ Migration completed: $migration\n";
            Logger::info("Migration completed: $migration");
            
        } catch (Exception $e) {
            $this->db->rollback();
            echo "✗ Migration failed: $migration - " . $e->getMessage() . "\n";
            Logger::error("Migration failed: $migration", ['error' => $e->getMessage()]);
            throw $e;
        }
    }
    
    public function rollback($steps = 1)
    {
        echo "Rolling back $steps migration(s)...\n";
        
        $migrations = $this->db->select(
            "SELECT migration, batch FROM migrations ORDER BY batch DESC, migration DESC LIMIT :steps",
            [':steps' => $steps]
        );
        
        foreach ($migrations as $migration) {
            $this->rollbackMigration($migration['migration']);
        }
        
        echo "Rollback completed!\n";
    }
    
    private function rollbackMigration($migration)
    {
        echo "Rolling back migration: $migration\n";
        
        // For rollback, we would need down methods in migrations
        // For now, we'll just remove from migrations table
        $this->db->delete('migrations', 'migration = :migration', [':migration' => $migration]);
        
        echo "✓ Rollback completed: $migration\n";
        Logger::info("Migration rolled back: $migration");
    }
    
    public function reset()
    {
        echo "Resetting all migrations...\n";
        
        // Drop all tables except migrations
        $tables = $this->db->select("SHOW TABLES");
        
        $this->db->query("SET FOREIGN_KEY_CHECKS = 0");
        
        foreach ($tables as $table) {
            $tableName = array_values($table)[0];
            if ($tableName !== 'migrations') {
                $this->db->query("DROP TABLE IF EXISTS `$tableName`");
                echo "Dropped table: $tableName\n";
            }
        }
        
        $this->db->query("SET FOREIGN_KEY_CHECKS = 1");
        
        // Clear migrations table
        $this->db->query("DELETE FROM migrations");
        
        echo "Database reset completed!\n";
    }
    
    public function status()
    {
        $migrationFiles = $this->getMigrationFiles();
        $executedMigrations = $this->getExecutedMigrations();
        
        echo "Migration Status:\n";
        echo str_repeat("-", 50) . "\n";
        
        foreach ($migrationFiles as $migration) {
            $status = in_array($migration, $executedMigrations) ? "✓ Executed" : "✗ Pending";
            echo sprintf("%-40s %s\n", $migration, $status);
        }
        
        echo str_repeat("-", 50) . "\n";
        echo "Total migrations: " . count($migrationFiles) . "\n";
        echo "Executed: " . count($executedMigrations) . "\n";
        echo "Pending: " . (count($migrationFiles) - count($executedMigrations)) . "\n";
    }
}

// Command line interface
if (php_sapi_name() === 'cli') {
    $command = $argv[1] ?? 'run';
    $migrator = new DatabaseMigrator();
    
    switch ($command) {
        case 'run':
            $migrator->run();
            break;
            
        case 'rollback':
            $steps = (int) ($argv[2] ?? 1);
            $migrator->rollback($steps);
            break;
            
        case 'reset':
            if (isset($argv[2]) && $argv[2] === '--force') {
                $migrator->reset();
            } else {
                echo "This will delete all data. Use --force to confirm.\n";
            }
            break;
            
        case 'status':
            $migrator->status();
            break;
            
        default:
            echo "Usage: php database_migrate.php [run|rollback|reset|status]\n";
            echo "  run          - Run pending migrations\n";
            echo "  rollback     - Rollback last migration\n";
            echo "  reset        - Reset all migrations (use with --force)\n";
            echo "  status       - Show migration status\n";
            break;
    }
} else {
    // Web interface
    $migrator = new DatabaseMigrator();
    $migrator->run();
}