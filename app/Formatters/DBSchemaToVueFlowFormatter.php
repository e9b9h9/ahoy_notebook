<?php

namespace App\Formatters;

class DBSchemaToVueFlowFormatter
{
    /**
     * Format the raw database schema data into Vue Flow compatible format.
     *
     * @param array $tableData Array of tables with their columns and foreign keys
     * @return array Array with 'nodes' and 'edges' formatted for Vue Flow
     */
    public function format(array $tableData): array
    {
        return [
            'nodes' => $this->formatNodes($tableData),
            'edges' => $this->formatEdges($tableData)
        ];
    }
    
    /**
     * Format table data into Vue Flow nodes.
     *
     * @param array $tableData
     * @return array
     */
    private function formatNodes(array $tableData): array
    {
        $nodes = [];
        
        foreach ($tableData as $table) {
            // Log the table data for debugging
            \Illuminate\Support\Facades\Log::info("Formatting table {$table['name']}", [
                'comment' => $table['comment'] ?? 'null',
                'comment_type' => isset($table['comment']) ? gettype($table['comment']) : 'not set',
                'raw_table' => $table
            ]);
            
            $nodes[] = [
                'id' => $table['name'],
                'type' => 'table',
                'data' => [
                    'label' => $table['name'],
                    'columns' => $table['columns'],
                    'comment' => $table['comment'] ?? '',
                ],
                // Position will be calculated on the frontend
            ];
        }
        
        return $nodes;
    }
    
    /**
     * Format foreign key data into Vue Flow edges.
     *
     * @param array $tableData
     * @return array
     */
    private function formatEdges(array $tableData): array
    {
        $edges = [];
        
        foreach ($tableData as $table) {
            if (empty($table['foreignKeys'])) {
                continue;
            }
            
            foreach ($table['foreignKeys'] as $fk) {
                $edgeId = "fk_{$fk['sourceTable']}_{$fk['targetTable']}_{$fk['sourceColumn']}";
                
                $edges[] = [
                    'id' => $edgeId,
                    'source' => $fk['sourceTable'],
                    'target' => $fk['targetTable'],
                    'type' => 'default',
                    'animated' => true,
                    'label' => "{$fk['sourceColumn']} → {$fk['targetColumn']}",
                    'data' => [
                        'local_columns' => [$fk['sourceColumn']],
                        'foreign_columns' => [$fk['targetColumn']],
                    ]
                ];
            }
        }
        
        return $edges;
    }
} 