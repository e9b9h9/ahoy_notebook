<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\DbDumper\Databases\MySql;
use Illuminate\Support\Facades\Storage;

class DumpDatabase extends Command
{
    protected $signature = 'db:dump';
    protected $description = 'Dump the database to a SQL file';

    public function handle()
    {
        $this->info('Starting database dump...');

        try {
            // Create backups directory if it doesn't exist
            $backupPath = storage_path('app/backups/');
            if (!file_exists($backupPath)) {
                mkdir($backupPath, 0755, true);
            }

            // Generate filename with timestamp
            $filename = 'database_dump_' . date('Y-m-d_H-i-s') . '.sql';
            $fullPath = $backupPath . '/' . $filename;

            MySql::create()
                ->setDbName(config('database.connections.mysql.database'))
                ->setUserName(config('database.connections.mysql.username'))
                ->setPassword(config('database.connections.mysql.password'))
                ->setDumpBinaryPath('C:\Users\emmah\.config\herd\bin\services\mysql\8.0.36\bin')
                ->dumpToFile($fullPath);

            $this->info('Database dump completed successfully!');
            $this->info('Dump file created at: ' . $fullPath);
        } catch (\Exception $e) {
            $this->error('Database dump failed: ' . $e->getMessage());
        }
    }
} 