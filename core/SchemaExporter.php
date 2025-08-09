<?php
namespace Core;

class SchemaExporter {
    // Path where exports will be saved
    public static function exportDir(): string {
        $dir = __DIR__ . '/../storage/exports';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return realpath($dir) ?: $dir;
    }

    // Return full path for generated filename
    public static function generateFilename(string $dbName): string {
        $date = date('Ymd_His');
        return self::exportDir() . "/{$dbName}_schema_{$date}.sql";
    }

    // Combine all tenant schema SQL into a single downloadable file
    public static function createTenantSchemaFile(string $dbName): string {
        $baseSchema = __DIR__ . '/../storage/sql/tenant_schema.sql';
        if (!file_exists($baseSchema)) {
            throw new \Exception("Tenant schema file not found at: {$baseSchema}");
        }

        $outFile = self::generateFilename($dbName);

        // Header + database create/use helpers
        $header = [];
        $header[] = "-- IT Sahayata Tenant Schema Export";
        $header[] = "-- Database: {$dbName}";
        $header[] = "-- Exported: " . date('Y-m-d H:i:s');
        $header[] = "CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";
        $header[] = "USE `{$dbName}`;";
        $header[] = "";

        $content = implode(PHP_EOL, $header) . PHP_EOL . file_get_contents($baseSchema) . PHP_EOL;

        // Optional: append seed inserts for minimal bootstrap (safe defaults)
        $seed = [];
        $seed[] = "";
        $seed[] = "-- Minimal seed data is already in tenant_schema.sql (academic years, fee types, settings).";
        $seed[] = "-- Add more seed inserts below if required.";
        $content .= implode(PHP_EOL, $seed) . PHP_EOL;

        file_put_contents($outFile, $content);

        return $outFile; // full path
    }

    // Stream a file to browser
    public static function streamFile(string $filePath, string $downloadName = null): void {
        if (!file_exists($filePath)) {
            http_response_code(404);
            echo "File not found";
            exit;
        }
        $downloadName = $downloadName ?: basename($filePath);
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }
}
