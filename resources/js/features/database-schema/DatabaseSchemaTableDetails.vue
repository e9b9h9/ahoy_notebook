<script setup lang="ts">
import { computed } from 'vue';
import type { Edge } from '@vue-flow/core';
import { type TableInfo } from './useDatabaseSchemaInformationPanel';
import BaseButton from '@/components/atoms/BaseButton.vue';
import CopyButton from '@/components/molecules/CopyButton.vue';
import CopyAll from '@/components/molecules/CopyAll.vue';

interface Props {
  tableInfo: TableInfo[] | null;
}

const props = defineProps<Props>();

// Emits for clearing selections
const emit = defineEmits<{
  (e: 'clear-selection'): void;
}>();

// Computed properties for additional information
const totalTables = computed(() => props.tableInfo?.length || 0);

// Handle clearing all selections
const handleClearSelections = () => {
  emit('clear-selection');
};

// Debugging helper
const logTableInfo = () => {
  console.log('Current tableInfo:', props.tableInfo);
};
</script>

<style>
/* Container to prevent scrollbar from affecting layout */
.panel-container {
  max-height: calc(100vh - 180px); /* Adjust based on your layout */
  overflow-y: auto;
  overflow-x: hidden;
}
</style>



<template>
  <div class="panel-container hidden-scrollbar">
    <div v-if="!tableInfo || tableInfo.length === 0" class="text-center text-gray-500 p-0">
      <p>Click on a table to view details</p>
      <p class="text-xs mt-2">Hold Ctrl/Cmd and click to select multiple tables</p>
    </div>
    
    <div v-else>
      <!-- Multiple tables selected message -->
      <div v-if="tableInfo.length > 1" class="p-2 bg-blue-50 border border-blue-200 rounded-md">
        <div class="flex justify-between items-center">
          <p class="text-sm text-blue-700">{{ totalTables }} tables selected</p>
          <div class="flex gap-2">
            <!-- Debug button -->
            <BaseButton 
              variant="outline" 
              size="sm" 
              @click="logTableInfo"
              class="text-xs"
            >
              Debug
            </BaseButton>
            <BaseButton 
              variant="outline" 
              size="sm" 
              @click="handleClearSelections"
              class="text-xs"
            >
              Clear All
            </BaseButton>
						<div title="Copy all selected table schemas">
            <CopyAll :tables="tableInfo" />
          </div>
          </div>
        </div>
      </div>
      
      <!-- Display each selected table -->
      <div v-for="(table, index) in tableInfo" :key="table.id" class="pt-3">
        <!-- Table header -->
        <div class="mb-1 flex justify-between items-start">
          <div>
            <h3 class="text-lg font-bold text-primary">{{ table.name }}</h3>
            <div class="text-xs text-gray-500">Position: x: {{ Math.round(table.position.x) }}, y: {{ Math.round(table.position.y) }}</div>
          </div>
          <div class="flex items-center gap-2">
            <div class="text-xs bg-gray-100 rounded px-2 py-1">
              {{ index + 1 }}/{{ tableInfo.length }}
            </div>
            <!-- Add the copy button -->
            <CopyButton :table="table" />
          </div>
        </div>
        
        <!-- Table columns -->
        <div class="pt-2">
          <h4 class="font-semibold text-sm border-b s">Columns</h4>
          <div v-for="column in table.columns" :key="column.name" class="text-sm">
            <div class="flex items-start">
              <div class="font-medium mr-2">{{ column.name }}:</div>
              <div class="text-gray-600">{{ column.type }}</div>
            </div>
          </div>
        </div>
        
        <!-- Relationships -->
        <div v-if="table.relationships.length > 0">
          <h4 class="font-semibold mb-2 text-sm border-b pb-1">Relationships</h4>
          <div v-for="rel in table.relationships" :key="rel.id" class="text-sm">
            <div class="bg-gray-50 rounded border border-gray-200">
              <div>
                <span class="font-medium">{{ rel.source }}</span>
                <span class="mx-1">→</span>
                <span class="font-medium">{{ rel.target }}</span>
              </div>
              <div class="text-xs text-gray-600">{{ rel.label }}</div>
            </div>
          </div>
        </div>
        
        <!-- Statistics or other info -->
        <div class="pt-2 border-t">
          <h4 class="font-semibold text-sm">Additional Info</h4>
          <div class="text-sm text-gray-600">
            <p>Total Columns: {{ table.columns.length }}</p>
            <p>Total Relationships: {{ table.relationships.length }}</p>
          </div>
        </div>
      </div>
  
		</div>
  </div>
</template>
