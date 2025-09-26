<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import axios from 'axios';
import { format } from 'date-fns';

const props = defineProps<{
  projectName: string | null;
}>();

const loading = ref(false);
const error = ref<string | null>(null);
const actions = ref<any[]>([]);

const loadActions = async () => {
  if (!props.projectName) {
    actions.value = [];
    return;
  }

  loading.value = true;
  error.value = null;

  try {
    const response = await axios.get(`/api/projects/${props.projectName}/actions`);
    
    if (response.data.success && response.data.actions) {
      // Enhance the actions with additional file information
      const enhancedActions = await Promise.all(
        response.data.actions.map(async (action: any) => {
          // For actions with file references, retrieve the file details
          if (action.file_id || action.file_refactor_id) {
            try {
              if (action.file_id) {
                // Fetch file details
                const fileResponse = await axios.get(`/api/files/${action.file_id}`);
                if (fileResponse.data.success) {
                  action.file = fileResponse.data.file;
                }
              }
              
              if (action.file_refactor_id) {
                // Fetch refactor details
                const refactorResponse = await axios.get(`/api/file-refactors/${action.file_refactor_id}`);
                if (refactorResponse.data.success) {
                  action.refactor = refactorResponse.data.refactor;
                }
              }
            } catch (err) {
              console.error('Error fetching file details:', err);
            }
          }
          
          return action;
        })
      );
      
      actions.value = enhancedActions;
    } else {
      actions.value = response.data.actions || [];
    }
  } catch (err: any) {
    console.error('Error loading actions:', err);
    error.value = err.message || 'Failed to load actions';
  } finally {
    loading.value = false;
  }
};

watch(() => props.projectName, () => {
  loadActions();
}, { immediate: true });

onMounted(() => {
  if (props.projectName) {
    loadActions();
  }
});

const formatDateTime = (dateTimeString: string) => {
  try {
    return format(new Date(dateTimeString), 'yyyy-MM-dd HH:mm:ss');
  } catch (err) {
    console.error('Error formatting date:', err);
    return dateTimeString;
  }
};

// Function to determine if a log entry refers to a file operation
const isFileOperation = (logText: string): boolean => {
  return (
    logText.startsWith('deleted file:') || 
    logText.startsWith('refactored file:')
  );
};

// Function to determine the file operation type
const getFileOperationType = (logText: string): string => {
  if (logText.startsWith('deleted file:')) return 'deleted';
  if (logText.startsWith('refactored file:')) return 'refactored';
  return 'other';
};

// Function to determine log entry type based on start_stop value and content
const getLogEntryType = (action: any): string => {
  // First check if it's a file operation
  if (isFileOperation(action.progress_log)) {
    return getFileOperationType(action.progress_log);
  }
  
  // Check action lifecycle state
  if (action.start_stop === 1) return 'start';
  if (action.start_stop === 0) return 'stop';
  
  // Default case
  return 'info';
};

// Function to get appropriate badge styling based on log type
const getBadgeClasses = (logType: string): string => {
  switch (logType) {
    case 'deleted':
      return 'bg-red-100 text-red-800';
    case 'refactored':
      return 'bg-blue-100 text-blue-800';
    case 'start':
      return 'bg-green-100 text-green-800';
    case 'stop':
      return 'bg-orange-100 text-orange-800';
    default:
      return 'bg-gray-100 text-gray-800';
  }
};

// Check if the action has a start but no stop log
const isActionRunning = (actionId: number): boolean => {
  // Get all logs for this action
  const logsForAction = actions.value.filter(log => log.id === actionId);
  
  // Check if there's a start but no stop
  const hasStart = logsForAction.some(log => log.start_stop === 1);
  const hasStop = logsForAction.some(log => log.start_stop === 0);
  
  return hasStart && !hasStop;
};

// Stop an action that is currently running
const stopAction = async (actionId: number) => {
  if (!isActionRunning(actionId)) {
    console.warn('Cannot stop an action that is not running');
    return;
  }
  
  try {
    loading.value = true;
    const response = await axios.post(`/api/actions/${actionId}/stop`);
    
    if (response.data.success) {
      // Reload the actions to show the new stop log
      await loadActions();
    }
  } catch (error) {
    console.error('Error stopping action:', error);
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <div class="progress-actions p-2 h-full overflow-hidden flex flex-col">
    <h3 class="text-lg font-semibold mb-2">Progress Actions</h3>
    
    <div v-if="loading" class="flex-grow flex items-center justify-center">
      <div class="spinner"></div>
    </div>
    
    <div v-else-if="error" class="flex-grow flex items-center justify-center text-red-500">
      {{ error }}
    </div>
    
    <div v-else-if="actions.length === 0" class="flex-grow flex items-center justify-center text-gray-500">
      No actions found for this project.
    </div>
    
    <div v-else class="flex-grow overflow-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-gray-200">
            <th class="py-1 px-2 text-left">Created</th>
            <th class="py-1 px-2 text-left">Status</th>
            <th class="py-1 px-2 text-left">Action</th>
            <th class="py-1 px-2 text-left w-20">Controls</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="action in actions" :key="action.id" class="border-b border-gray-100 hover:bg-gray-50">
            <td class="py-1 px-2">{{ formatDateTime(action.created_at) }}</td>
            <td class="py-1 px-2">
              <!-- Special formatting for different log types -->
              <template v-if="action.progress_log">
                <span 
                  class="px-1 py-0.5 rounded text-xs mr-1"
                  :class="getBadgeClasses(getLogEntryType(action))"
                >
                  {{ getLogEntryType(action) }}
                </span>
                {{ action.progress_log }}
              </template>
              <template v-else>
                <span class="text-gray-400">No log message</span>
              </template>
            </td>
            <td class="py-1 px-2">{{ action.name }}</td>
            <td class="py-1 px-2">
              <!-- Stop button for running actions -->
              <button 
                v-if="isActionRunning(action.id)" 
                @click="stopAction(action.id)"
                class="px-2 py-1 rounded bg-red-100 hover:bg-red-200 text-red-800 text-xs"
                title="Stop this action"
              >
                Stop
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
.progress-actions {
  font-size: 0.875rem;
}

.spinner {
  border: 2px solid rgba(0, 0, 0, 0.1);
  border-left-color: #09f;
  border-radius: 50%;
  width: 20px;
  height: 20px;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

table {
  border-collapse: collapse;
}
</style> 