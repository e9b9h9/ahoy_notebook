<script setup lang="ts">
import BaseCopyAll from '@/components/atoms/BaseCopyAll.vue';
import { type TableInfo } from '@/features/database-schema/useDatabaseSchemaInformationPanel';
import { computed } from 'vue';

interface Props {
  tables: TableInfo[];
  showLabel?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  showLabel: false
});

// Get tables count for use in template
const tablesCount = computed(() => props.tables.length);

// Format all table information into a readable text
const formatAllTables = (tables: TableInfo[]): string => {
  if (!tables || tables.length === 0) return '';
  
  const allTablesText = tables.map(table => {
    const lines = [];
    
    // Table name with separator
    lines.push(`=== Table: ${table.name} ===`);
    
    // Columns
    lines.push('\nColumns:');
    for (const column of table.columns) {
      lines.push(`  ${column.name}: ${column.type}`);
    }
    
    // Relationships
    if (table.relationships.length > 0) {
      lines.push('\nRelationships:');
      for (const rel of table.relationships) {
        lines.push(`  ${rel.source} → ${rel.target}${rel.label ? ' (' + rel.label + ')' : ''}`);
      }
    }
    
    // Some stats
    lines.push(`\nTotal Columns: ${table.columns.length}`);
    lines.push(`Total Relationships: ${table.relationships.length}`);
    
    // Return table section with a double line separator
    return lines.join('\n') + '\n\n';
  }).join('');
  
  return allTablesText;
};

// Generate the formatted schema text for all tables
const allSchemasText = computed(() => formatAllTables(props.tables));
</script>

<template>
  <BaseCopyAll 
    :text="allSchemasText" 
    :successText="showLabel ? `Copied ${tablesCount} schemas!` : ''"
    variant="outline" 
    size="sm"
  />
</template> 