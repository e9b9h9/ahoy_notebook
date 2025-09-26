<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue';
import { useVueFlow } from '@vue-flow/core';
import type { Node, Edge } from '@vue-flow/core';
import CopyTextButton from '@/components/molecules/CopyTextButton.vue';
import BaseButton from '@/components/atoms/BaseButton.vue';
import axios from 'axios';

// Define props for the component
interface Props {
  tableInfo?: any[] | null;
}

// Define props with default values
const props = withDefaults(defineProps<Props>(), {
  tableInfo: null
});

// State for table comments
const tableComments = ref<Record<string, string>>({});
// Track loading states per table
const loadingStates = ref<Record<string, boolean>>({});
// Track success/error messages
const statusMessages = ref<Record<string, {type: 'success' | 'error', text: string}>>({});

// State for column comments
const columnComments = ref<Record<string, Record<string, string>>>({});
// Track loading states per column
const columnLoadingStates = ref<Record<string, Record<string, boolean>>>({});
// Track success/error messages for columns
const columnStatusMessages = ref<Record<string, Record<string, {type: 'success' | 'error', text: string}>>>({});

// State for edit mode
const editMode = ref<Record<string, boolean>>({});
// Track column edit mode
const columnEditMode = ref<Record<string, Record<string, boolean>>>({});

// Events - including refresh-schema to tell parent component to reload data
const emit = defineEmits(['refresh-schema']);

// Initialize comments when tableInfo changes
const initializeComments = async () => {
  if (props.tableInfo && props.tableInfo.length > 0) {
    for (const table of props.tableInfo) {
      // Ensure tableId exists in tracking objects
      if (!tableComments.value[table.id]) {
        tableComments.value[table.id] = '';
      }
      if (!loadingStates.value[table.id]) {
        loadingStates.value[table.id] = false;
      }
      if (!statusMessages.value[table.id]) {
        statusMessages.value[table.id] = { type: 'success', text: '' };
      }
      // Initialize edit mode to false
      if (!editMode.value[table.id]) {
        editMode.value[table.id] = false;
      }
      
      // Set comment from TableInfo directly
      if (table.comment !== undefined) {
        tableComments.value[table.id] = table.comment === null ? '' : table.comment;
      } else if (table.nodeRef?.data?.comment !== undefined) {
        tableComments.value[table.id] = table.nodeRef.data.comment === null ? '' : table.nodeRef.data.comment;
      }
      
      // Initialize column comments structure for this table
      if (!columnComments.value[table.id]) {
        columnComments.value[table.id] = {};
        columnLoadingStates.value[table.id] = {};
        columnStatusMessages.value[table.id] = {};
        columnEditMode.value[table.id] = {};
      }
      
      // Pre-initialize all columns with empty comments
      if (table.columns) {
        table.columns.forEach((column: any) => {
          if (columnComments.value[table.id][column.name] === undefined) {
            columnComments.value[table.id][column.name] = '';
          }
          if (columnEditMode.value[table.id][column.name] === undefined) {
            columnEditMode.value[table.id][column.name] = false;
          }
        });
      }
      
      try {
        // Fetch column comments from the API
        const response = await axios.get('/api/get-column-comments', {
          params: { table: table.name }
        });
        
        if (response.data.status === 'success') {
          const apiColumnComments = response.data.data.columnComments;
          
          // Update comments for each column using API data
          if (table.columns && apiColumnComments) {
            table.columns.forEach((column: any) => {
              // Only update if we got a value from the API and it's defined
              if (apiColumnComments[column.name] !== undefined) {
                // Handle null, undefined, or empty string comments
                const commentValue = apiColumnComments[column.name];
                columnComments.value[table.id][column.name] = commentValue === null || commentValue === undefined ? '' : commentValue;
              }
            });
          }
        } else {
          console.error('Error fetching column comments:', response.data.message);
        }
      } catch (error) {
        console.error('Error fetching column comments:', error);
      }
    }
  }
};

// Watch for tableInfo changes
watch(() => props.tableInfo, async (newTableInfo) => {
  // Call the initialization function when tableInfo changes
  await initializeComments();
}, { immediate: true, deep: true });

// Handle comment update
const updateTableComment = async (tableId: string, tableName: string) => {
  // Set loading state
  loadingStates.value[tableId] = true;
  statusMessages.value[tableId] = { type: 'success', text: '' };
  
  try {
    // API call to update table comment
    const response = await axios.post('/api/update-table-comment', {
      table: tableName,
      comment: tableComments.value[tableId]
    });
    
    if (response.data.status === 'success') {
      // Show success message
      statusMessages.value[tableId] = { 
        type: 'success', 
        text: 'Comment updated successfully' 
      };
      
      // Store the comment value from the response
      const commentValue = response.data.data.comment;
      
      // Update stored comment
      tableComments.value[tableId] = commentValue === null || commentValue === undefined ? '' : commentValue;
      
      // Also update the comment in the nodeRef data if it exists
      const table = props.tableInfo?.find(t => t.id === tableId);
      if (table && table.nodeRef && table.nodeRef.data) {
        table.nodeRef.data.comment = commentValue;
      }
      
      // Switch back to view mode
      editMode.value[tableId] = false;
      
      // Request a schema refresh to ensure persistence across page reloads
      emit('refresh-schema');
    } else {
      throw new Error(response.data.message || 'Unknown error');
    }
  } catch (error) {
    console.error('Error updating comment:', error);
    
    // Show error message
    statusMessages.value[tableId] = { 
      type: 'error', 
      text: error instanceof Error ? error.message : 'Failed to update comment' 
    };
  } finally {
    // Clear loading state
    loadingStates.value[tableId] = false;
    
    // Clear status message after delay
    setTimeout(() => {
      statusMessages.value[tableId] = { type: 'success', text: '' };
    }, 3000);
  }
};

// Handle column comment update
const updateColumnComment = async (tableId: string, tableName: string, columnName: string) => {
  // Set loading state
  if (!columnLoadingStates.value[tableId]) {
    columnLoadingStates.value[tableId] = {};
  }
  
  if (!columnStatusMessages.value[tableId]) {
    columnStatusMessages.value[tableId] = {};
  }
  
  columnLoadingStates.value[tableId][columnName] = true;
  columnStatusMessages.value[tableId][columnName] = { type: 'success', text: '' };
  
  try {
    // Real API call to update column comment
    const response = await axios.post('/api/update-column-comment', {
      table: tableName,
      column: columnName,
      comment: columnComments.value[tableId][columnName]
    });
    
    if (response.data.status === 'success') {
      // Show success message
      columnStatusMessages.value[tableId][columnName] = { 
        type: 'success', 
        text: 'Column comment updated successfully' 
      };
      
      // Switch back to view mode
      columnEditMode.value[tableId][columnName] = false;
      
      // Request a schema refresh to ensure persistence across page reloads
      emit('refresh-schema');
    } else {
      throw new Error(response.data.message || 'Unknown error');
    }
  } catch (error) {
    console.error('Error updating column comment:', error);
    
    // Show error message
    columnStatusMessages.value[tableId][columnName] = { 
      type: 'error', 
      text: error instanceof Error ? error.message : 'Failed to update column comment' 
    };
  } finally {
    // Clear loading state
    columnLoadingStates.value[tableId][columnName] = false;
    
    // Clear status message after delay
    setTimeout(() => {
      if (columnStatusMessages.value[tableId]) {
        columnStatusMessages.value[tableId][columnName] = { type: 'success', text: '' };
      }
    }, 3000);
  }
};

// Computed property to check if any tables are selected
const hasSelectedTables = computed(() => {
  return props.tableInfo && props.tableInfo.length > 0;
});

// For toggling column sections visibility
const expandedColumns = ref<Record<string, boolean>>({});

// Toggle column section visibility
const toggleColumnSection = (tableId: string) => {
  expandedColumns.value[tableId] = !expandedColumns.value[tableId];
};

// Helper function to safely enable column edit mode
const enableColumnEditMode = (tableId: string, columnName: string) => {
  // Ensure the table exists in columnEditMode
  if (!columnEditMode.value[tableId]) {
    columnEditMode.value[tableId] = {};
  }
  // Set this specific column to edit mode
  columnEditMode.value[tableId][columnName] = true;
};

// Helper function to safely disable column edit mode
const disableColumnEditMode = (tableId: string, columnName: string) => {
  if (columnEditMode.value[tableId]) {
    columnEditMode.value[tableId][columnName] = false;
  }
};
</script>

<template>
  <div class="p-4 space-y-4">
    <!-- Header section -->
    <div class="flex justify-between items-center mb-4">
      <h3 class="text-lg font-semibold">Database Schema Metadata</h3>
    </div>
    
    <!-- No selection state -->
    <div v-if="!hasSelectedTables" class="text-center text-gray-500 p-4">
      <p>Select a table to view and edit metadata</p>
    </div>
    
    <!-- Table metadata for each selected table -->
    <div v-else>
      <div v-for="table in tableInfo" :key="table.id" class="mb-6 p-3 border rounded-lg">
        <!-- Table name header -->
        <h4 class="text-lg font-bold text-primary mb-2">
          {{ table.name }}
        </h4>
        
        <!-- Table comment section -->
        <div class="space-y-2 mb-4">
          <label class="block text-sm font-medium text-gray-700">
            Table Comment
          </label>
          
          <!-- Loading indicator -->
          <div v-if="loadingStates[table.id]" class="flex items-center justify-center p-4">
            <div class="animate-spin rounded-full h-6 w-6 border-b-2 border-primary"></div>
            <span class="ml-2 text-sm text-gray-600">Loading...</span>
          </div>
          
          <!-- Comment display/edit section -->
          <div v-else>
            <!-- View mode -->
            <div v-if="!editMode[table.id]" class="flex items-start justify-between">
              <div 
                class="p-2 bg-gray-50 rounded-md min-h-[2.5rem] w-full overflow-auto"
              >
                <p v-if="tableComments[table.id] === ''" class="text-gray-400 italic">No comment added yet</p>
                <pre v-else class="whitespace-pre-wrap break-words text-sm">{{ tableComments[table.id] }}</pre>
              </div>
              <BaseButton 
                variant="outline" 
                size="sm" 
                class="ml-2 shrink-0"
                @click="editMode[table.id] = true"
              >
                Edit
              </BaseButton>
            </div>
            
            <!-- Edit mode -->
            <div v-else>
              <textarea 
                v-model="tableComments[table.id]"
                rows="4"
                class="w-full p-2 border border-gray-300 rounded-md focus:ring-primary focus:border-primary"
                placeholder="Add a comment about this table..."
              ></textarea>
              
              <!-- Update button and status message -->
              <div class="flex items-center justify-between mt-2">
                <div>
                  <!-- Status message -->
                  <p 
                    v-if="statusMessages[table.id]?.text" 
                    :class="statusMessages[table.id]?.type === 'success' ? 'text-green-600' : 'text-red-600'"
                    class="text-sm"
                  >
                    {{ statusMessages[table.id]?.text }}
                  </p>
                </div>
                
                <div class="flex gap-2">
                  <BaseButton 
                    variant="outline" 
                    size="sm" 
                    @click="editMode[table.id] = false"
                  >
                    Cancel
                  </BaseButton>
                  
                  <BaseButton 
                    variant="primary" 
                    size="sm" 
                    @click="updateTableComment(table.id, table.name)"
                    :loading="loadingStates[table.id]"
                    :disabled="loadingStates[table.id]"
                  >
                    Update Comment
                  </BaseButton>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Column section -->
        <div class="mt-4 border-t pt-3">
          <div class="flex justify-between items-center cursor-pointer" @click="toggleColumnSection(table.id)">
            <h5 class="font-medium text-sm mb-2">Table Columns ({{ table.columns?.length || 0 }})</h5>
            <span class="text-sm text-blue-600">
              {{ expandedColumns[table.id] ? 'Hide columns' : 'Show columns' }}
            </span>
          </div>
          
          <!-- Columns list -->
          <div v-if="expandedColumns[table.id]" class="mt-2 space-y-4">
            <div v-for="column in table.columns" :key="`${table.id}-${column.name}`" class="border-b pb-3">
              <div class="flex justify-between items-center mb-1">
                <div class="font-medium">{{ column.name }}</div>
                <div class="text-xs text-gray-500">{{ column.type }}</div>
              </div>
              
              <!-- Column comment textarea -->
              <div class="mt-1">
                <!-- View mode -->
                <div v-if="!columnEditMode[table.id] || !columnEditMode[table.id][column.name]" class="flex items-start justify-between">
                  <p 
                    class="p-2 bg-gray-50 rounded-md text-sm min-h-[2rem] w-full" 
                    :class="{ 'text-gray-400 italic': !columnComments[table.id]?.[column.name] || !columnComments[table.id]?.[column.name].trim() }"
                  >
                    {{ columnComments[table.id]?.[column.name] && columnComments[table.id]?.[column.name].trim() 
                       ? columnComments[table.id][column.name] 
                       : 'No column comment added yet' }}
                  </p>
                  <BaseButton 
                    variant="outline" 
                    size="sm" 
                    class="ml-2 shrink-0"
                    @click="enableColumnEditMode(table.id, column.name)"
                  >
                    Edit
                  </BaseButton>
                </div>
                
                <!-- Edit mode -->
                <div v-else>
                  <textarea 
                    v-model="columnComments[table.id][column.name]"
                    rows="2"
                    class="w-full text-sm p-2 border border-gray-300 rounded-md focus:ring-primary focus:border-primary"
                    placeholder="Add a comment for this column..."
                  ></textarea>
                  
                  <!-- Column comment update UI -->
                  <div class="flex items-center justify-between mt-1">
                    <div>
                      <!-- Status message -->
                      <p 
                        v-if="columnStatusMessages[table.id]?.[column.name]?.text" 
                        :class="columnStatusMessages[table.id]?.[column.name]?.type === 'success' ? 'text-green-600' : 'text-red-600'"
                        class="text-xs"
                      >
                        {{ columnStatusMessages[table.id]?.[column.name]?.text }}
                      </p>
                    </div>
                    
                    <div class="flex gap-2">
                      <BaseButton 
                        variant="outline" 
                        size="sm" 
                        @click="disableColumnEditMode(table.id, column.name)"
                      >
                        Cancel
                      </BaseButton>
                      
                      <BaseButton 
                        variant="outline" 
                        size="sm" 
                        @click="updateColumnComment(table.id, table.name, column.name)"
                        :loading="columnLoadingStates[table.id]?.[column.name]"
                        :disabled="columnLoadingStates[table.id]?.[column.name]"
                      >
                        Update Comment
                      </BaseButton>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <!-- Column metadata summary -->
          <div v-else class="text-sm text-gray-500 mt-1">
            <p>Click "Show columns" to view and edit column metadata</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template> 