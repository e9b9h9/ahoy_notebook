<script setup lang="ts">
import BaseCopyButton from '@/components/atoms/BaseCopyButton.vue';
import { type TableInfo } from '@/features/database-schema/useDatabaseSchemaInformationPanel';

interface Props {
  table: TableInfo;
  label?: string;
}

const props = withDefaults(defineProps<Props>(), {
  label: ''
});

// Format the table information into a readable schema text
const formatTableSchema = (table: TableInfo): string => {
  const lines = [];
  
  // Table name
  lines.push(`Table: ${table.name}`);
  lines.push('');
  
  // Columns
  lines.push('Columns:');
  for (const column of table.columns) {
    lines.push(`  ${column.name}: ${column.type}`);
  }
  lines.push('');
  
  // Relationships
  if (table.relationships.length > 0) {
    lines.push('Relationships:');
    for (const rel of table.relationships) {
      lines.push(`  ${rel.source} → ${rel.target}${rel.label ? ' (' + rel.label + ')' : ''}`);
    }
  }
  
  return lines.join('\n');
};

// Generate the formatted schema text
const schemaText = formatTableSchema(props.table);
</script>

<template>
  <BaseCopyButton 
    :text="schemaText" 
    variant="outline" 
    size="sm"
  />
</template>  