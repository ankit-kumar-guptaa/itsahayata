<?php
namespace Core;

class CsvExport {
    
    public static function download($filename, $headers, $data) {
        // Ensure filename has .csv extension
        if (pathinfo($filename, PATHINFO_EXTENSION) !== 'csv') {
            $filename .= '.csv';
        }
        
        // Set headers for CSV download
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');
        
        // Open output stream
        $output = fopen('php://output', 'w');
        
        // Add BOM for UTF-8 to ensure proper encoding in Excel
        fputs($output, "\xEF\xBB\xBF");
        
        // Add headers
        fputcsv($output, $headers);
        
        // Add data rows
        foreach ($data as $row) {
            // Ensure row is an array
            if (!is_array($row)) {
                $row = (array) $row;
            }
            
            // Convert array values to strings
            $row = array_map(function($value) {
                if (is_null($value)) {
                    return '';
                }
                return (string) $value;
            }, $row);
            
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit;
    }
    
    public static function exportFromQuery($filename, $headers, $query, $params = []) {
        $db = Database::getTenant();
        if (!$db) {
            throw new \Exception("Database connection not available");
        }
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        $data = [];
        while ($row = $stmt->fetch()) {
            $data[] = array_values($row);
        }
        
        self::download($filename, $headers, $data);
    }
    
    public static function exportFromModel($filename, $headers, $model, $conditions = []) {
        $data = [];
        
        if (empty($conditions)) {
            $records = $model->all();
        } else {
            $records = $model->where($conditions['column'], $conditions['operator'], $conditions['value']);
        }
        
        foreach ($records as $record) {
            $data[] = array_values($record);
        }
        
        self::download($filename, $headers, $data);
    }
    
    public static function generateFromArray($data, $includeHeaders = true) {
        if (empty($data)) {
            return '';
        }
        
        $output = '';
        
        if ($includeHeaders && is_array($data[0])) {
            $headers = array_keys($data);
            $output .= self::arrayToCsvLine($headers) . "\n";
        }
        
        foreach ($data as $row) {
            if (is_object($row)) {
                $row = (array) $row;
            }
            
            $output .= self::arrayToCsvLine(array_values($row)) . "\n";
        }
        
        return $output;
    }
    
    private static function arrayToCsvLine($array) {
        $line = '';
        $first = true;
        
        foreach ($array as $value) {
            if (!$first) {
                $line .= ',';
            }
            
            // Escape quotes and wrap in quotes if necessary
            $value = str_replace('"', '""', $value);
            if (strpos($value, ',') !== false || strpos($value, '"') !== false || strpos($value, "\n") !== false) {
                $value = '"' . $value . '"';
            }
            
            $line .= $value;
            $first = false;
        }
        
        return $line;
    }
}
