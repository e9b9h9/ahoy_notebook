<script setup lang="ts">
import { ref, watch, onMounted, computed } from 'vue';
import axios from 'axios';

// Define types
interface FileTree {
  id: number;
  created_at: string;
  updated_at: string;
  filetree?: any[];
}

interface FileInfo {
  path: string;
  name: string;
  isDirectory: boolean;
}

// Define type for debug info
interface DebugInfo {
  timestamp: string;
  endpoint?: string;
  method?: string;
  requestData?: any;
  params?: any;
  status?: number;
  statusText?: string;
  responseData?: any;
  message?: string;
  stack?: string;
  request?: string;
}

// Define props
const props = defineProps({
  selectedFilePath: {
    type: String,
    default: ''
  },
  projectName: {
    type: String,
    default: ''
  }
});

// State variables
const loading = ref<boolean>(false);
const error = ref<string | null>(null);
const currentFileTree = ref<any[]>([]);
const previousFileTree = ref<any[]>([]);
const fileTrees = ref<FileTree[]>([]);
const tab = ref<'new' | 'deleted'>('new');
const isComparing = ref<boolean>(false);
const tempFileTree = ref<any[]>([]);
const hasChanges = ref<boolean>(false);
const debugInfo = ref<DebugInfo | null>(null);
const showDebugInfo = ref<boolean>(false);

// Computed properties
const newFiles = computed((): FileInfo[] => {
  if (!currentFileTree.value || !previousFileTree.value) return [];
  
  const currentPaths = extractPaths(currentFileTree.value);
  const previousPaths = extractPaths(previousFileTree.value);
  
  // Find paths that are in current but not in previous
  return currentPaths
    .filter(path => !previousPaths.includes(path))
    .map(path => ({
      path,
      name: path.split('/').pop() || path,
      isDirectory: path.endsWith('/'),
    }));
});

const deletedFiles = computed((): FileInfo[] => {
  if (!currentFileTree.value || !previousFileTree.value) return [];
  
  const currentPaths = extractPaths(currentFileTree.value);
  const previousPaths = extractPaths(previousFileTree.value);
  
  // Find paths that are in previous but not in current
  return previousPaths
    .filter(path => !currentPaths.includes(path))
    .map(path => ({
      path,
      name: path.split('/').pop() || path,
      isDirectory: path.endsWith('/'),
    }));
});

// Helper function to extract all file and directory paths from a file tree
const extractPaths = (tree: any[]): string[] => {
  if (!Array.isArray(tree)) return [];
  
  const paths: string[] = [];
  
  const traverse = (nodes: any[], parentPath = '') => {
    if (!Array.isArray(nodes)) return;
    
    nodes.forEach(node => {
      const path = parentPath + node.name;
      
      // Add this node's path
      if (node.type === 'directory') {
        paths.push(path + '/');
      } else {
        paths.push(path);
      }
      
      // Recursively traverse children
      if (node.type === 'directory' && Array.isArray(node.children)) {
        traverse(node.children, path + '/');
      }
    });
  };
  
  traverse(tree);
  return paths;
};

// Load file trees for the current project
const loadFileTrees = async () => {
  if (!props.projectName) {
    error.value = 'No project selected';
    return;
  }
  
  try {
    loading.value = true;
    error.value = null;
    
    const response = await axios.get('/api/filetree/project/all', {
      params: { project_folder: props.projectName }
    });
    
    if (response.data.success && Array.isArray(response.data.data)) {
      fileTrees.value = response.data.data;
      
      // Load the most recent and second most recent file trees
      if (fileTrees.value.length > 0) {
        await loadFileTreeById(fileTrees.value[0].id, 'current');
        
        if (fileTrees.value.length > 1) {
          await loadFileTreeById(fileTrees.value[1].id, 'previous');
        }
      }
    } else {
      error.value = 'Failed to load file trees';
    }
  } catch (err: any) {
    console.error('Error loading file trees:', err);
    error.value = err.message || 'Failed to load file trees';
  } finally {
    loading.value = false;
  }
};

// Load a specific file tree by ID
const loadFileTreeById = async (id: number, target: 'current' | 'previous' = 'current') => {
  try {
    const response = await axios.get(`/api/filetree/id/${id}`);
    
    if (response.data.success && response.data.data) {
      if (target === 'current') {
        currentFileTree.value = response.data.data;
      } else if (target === 'previous') {
        previousFileTree.value = response.data.data;
      }
    }
  } catch (err: any) {
    console.error(`Error loading ${target} file tree:`, err);
  }
};

// Toggle debug info display
const toggleDebugInfo = () => {
  showDebugInfo.value = !showDebugInfo.value;
};

// Load and compare file trees, cleaning up older ones
const loadAndCompareFileTrees = async () => {
  if (!props.projectName) {
    error.value = 'No project selected';
    return;
  }
  
  try {
    loading.value = true;
    error.value = null;
    isComparing.value = true;
    
    // First check for changes between filesystem and database
    const tempResponse = await axios.post('/api/filetree/check-changes', {
      project_folder: props.projectName
    }).catch(err => {
      // Detailed error logging for debugging
      console.error('check-changes API error details:', {
        status: err.response?.status,
        statusText: err.response?.statusText,
        responseData: err.response?.data,
        url: err.config?.url,
        method: err.config?.method,
        params: err.config?.params,
        requestData: err.config?.data
      });
      
      // Store detailed debug information
      debugInfo.value = {
        timestamp: new Date().toISOString(),
        endpoint: err.config?.url,
        method: err.config?.method,
        requestData: err.config?.data,
        status: err.response?.status,
        statusText: err.response?.statusText,
        responseData: err.response?.data,
        message: err.message
      };
      
      throw err;
    });
    
    if (tempResponse.data.success) {
      // Store the temporary file tree
      tempFileTree.value = tempResponse.data.tempTree;
      hasChanges.value = tempResponse.data.hasChanges;
      
      if (!hasChanges.value) {
        // No changes, just load the existing file trees
        await loadFileTrees();
        error.value = null; // Don't show an error for no changes
      } else {
        // There are changes, save the new file tree
        const response = await axios.post('/api/filetree/generate', {
          project_folder: props.projectName
        });
        
        if (response.data.success) {
          // Reload file trees to get the newly generated one
          await loadFileTrees();
          
          // After loading the trees, check if we have more than 2 and need to clean up
          if (fileTrees.value.length > 2) {
            await deleteOldFileTrees();
          }
        } else {
          error.value = response.data.message || 'Failed to generate file tree';
        }
      }
    } else {
      error.value = tempResponse.data.message || 'Failed to check for changes';
    }
  } catch (err: any) {
    console.error('Error comparing file trees:', err);
    
    // Enhanced error handling with detailed information
    if (err.response) {
      debugInfo.value = {
        timestamp: new Date().toISOString(),
        endpoint: err.config?.url,
        method: err.config?.method,
        requestData: err.config?.data,
        status: err.response.status,
        statusText: err.response.statusText,
        responseData: err.response?.data,
        message: err.message
      };
      
      error.value = `Server error (${err.response.status}): ${err.response.data?.message || err.message}`;
    } else if (err.request) {
      debugInfo.value = {
        timestamp: new Date().toISOString(),
        message: 'Network error: No response received from server',
        request: JSON.stringify(err.request)
      };
      
      error.value = 'Network error: No response received from server';
    } else {
      debugInfo.value = {
        timestamp: new Date().toISOString(),
        message: err.message,
        stack: err.stack
      };
      
      error.value = err.message || 'Failed to compare file trees';
    }
  } finally {
    loading.value = false;
    isComparing.value = false;
  }
};

// Delete all file trees except the 2 most recent ones
const deleteOldFileTrees = async () => {
  try {
    // We need at least 3 file trees to delete any
    if (fileTrees.value.length <= 2) {
      console.log('No old file trees to delete (need at least 3)');
      return;
    }
    
    console.log(`Found ${fileTrees.value.length} file trees, will keep 2 most recent`);
    
    // Get IDs of trees to delete (all except the 2 most recent)
    const treesToDelete = fileTrees.value.slice(2);
    const treeIds = treesToDelete.map(tree => tree.id);
    
    if (treeIds.length === 0) return;
    
    console.log(`Deleting ${treeIds.length} old file trees with IDs: ${treeIds.join(', ')}`);
    
    // Call API to delete old file trees
    const response = await axios.post('/api/filetree/delete-multiple', {
      ids: treeIds
    });
    
    if (response.data.success) {
      console.log(`Successfully deleted ${response.data.deleted_count} old file trees`);
      // Update local state by removing deleted trees
      fileTrees.value = fileTrees.value.slice(0, 2);
    } else {
      console.error('Failed to delete old file trees:', response.data.message);
    }
  } catch (err: any) {
    console.error('Error deleting old file trees:', err);
  }
};

// Replace the old button function with auto-comparison
const generateNewFileTree = loadAndCompareFileTrees;

// Switch tabs
const switchTab = (newTab: 'new' | 'deleted') => {
  tab.value = newTab;
};

// Watch for project changes
watch(() => props.projectName, async (newVal) => {
  if (newVal) {
    await loadAndCompareFileTrees();
  } else {
    fileTrees.value = [];
    currentFileTree.value = [];
    previousFileTree.value = [];
  }
}, { immediate: true });

// Make sure to clean up old file trees on component mount
onMounted(async () => {
  if (props.projectName) {
    // First just load all trees to check how many we have
    try {
      const response = await axios.get('/api/filetree/project/all', {
        params: { project_folder: props.projectName }
      });
      
      if (response.data.success && Array.isArray(response.data.data)) {
        const trees = response.data.data;
        
        // If we have more than 2 trees, clean up the old ones
        if (trees.length > 2) {
          console.log(`Found ${trees.length} existing file trees on mount, cleaning up old ones`);
          fileTrees.value = trees;
          await deleteOldFileTrees();
        }
      }
    } catch (err) {
      console.error('Error checking for old file trees on mount:', err);
    }
  }
});
</script>

<template>
  <div class="file-tree-information w-full overflow-y-auto relative" style="max-height: calc(100vh - 8rem);">
    <h3 class="text-lg font-semibold mb-0 sticky top-0 bg-white z-10">File Tree Information</h3>
    
    <!-- Status header with counts -->
    <div v-if="fileTrees.length > 0" class="flex justify-between items-center mb-0">
      <div class="text-sm text-gray-600">
        <span class="mr-1">{{ fileTrees.length }} versions</span>
        <span v-if="isComparing || loading" class="inline-flex items-center">
          <font-awesome-icon icon="spinner" class="animate-spin text-primary mr-1" />
          {{ isComparing ? 'Checking...' : 'Loading...' }}
        </span>
      </div>
    </div>
    
    <!-- Status messages -->
    <div v-if="error" :class="['p-2 rounded mb-1 text-sm', hasChanges ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700']">
      <div class="flex justify-between">
        <div>{{ error }}</div>
        <button 
          v-if="debugInfo"
          @click="toggleDebugInfo" 
          class="text-xs text-gray-600 hover:text-gray-800 ml-2"
          title="Show/hide debug information"
        >
          {{ showDebugInfo ? 'Hide Details' : 'Show Details' }}
        </button>
      </div>
      
      <!-- Debug Information Section -->
      <div v-if="showDebugInfo && debugInfo" class="debug-info mt-2 p-2 bg-gray-100 border border-gray-300 rounded text-xs font-mono whitespace-pre overflow-auto max-h-96">
        <div class="mb-1"><strong>Time:</strong> {{ debugInfo.timestamp }}</div>
        <div v-if="debugInfo.endpoint" class="mb-1"><strong>Endpoint:</strong> {{ debugInfo.method }} {{ debugInfo.endpoint }}</div>
        <div v-if="debugInfo.requestData" class="mb-1"><strong>Request Data:</strong> {{ JSON.stringify(debugInfo.requestData, null, 2) }}</div>
        <div v-if="debugInfo.status" class="mb-1"><strong>Status:</strong> {{ debugInfo.status }} {{ debugInfo.statusText }}</div>
        <div v-if="debugInfo.responseData" class="mb-1">
          <strong>Response:</strong> 
          <pre>{{ JSON.stringify(debugInfo.responseData, null, 2) }}</pre>
        </div>
        <div v-if="debugInfo.message" class="mb-1"><strong>Message:</strong> {{ debugInfo.message }}</div>
        <div v-if="debugInfo.stack" class="mb-1">
          <strong>Stack:</strong>
          <pre>{{ debugInfo.stack }}</pre>
        </div>
      </div>
    </div>
    
    <!-- Tabs - sticky -->
    <div class="mb-0 border-b border-gray-200 sticky top-12 bg-white z-10">
      <nav class="-mb-px flex">
        <button 
          @click="switchTab('new')" 
          :class="[
            'px-1 py-1 text-sm font-medium',
            tab === 'new' 
              ? 'border-b-2 border-primary text-primary' 
              : 'text-gray-500 hover:text-gray-700'
          ]"
        >
          New Files ({{ newFiles.length }})
        </button>
        <button 
          @click="switchTab('deleted')" 
          :class="[
            'px-4 py-2 text-sm font-medium',
            tab === 'deleted' 
              ? 'border-b-2 border-primary text-primary' 
              : 'text-gray-500 hover:text-gray-700'
          ]"
        >
          Deleted Files ({{ deletedFiles.length }})
        </button>
      </nav>
    </div>
    
    <!-- Content area - now in the main scrollable container -->
    <div v-if="props.projectName">
      <template v-if="tab === 'new'">
        <div v-if="newFiles.length === 0" class="text-gray-500 text-sm p-1">
          No new files found between the two most recent file tree versions.
        </div>
        <ul v-else class="space-y-1 list-none pl-0">
          <li 
            v-for="file in newFiles" 
            :key="file.path" 
            class="text-sm p-1 hover:bg-gray-100 rounded flex items-center"
          >
            <span class="mr-1 flex-shrink-0">
              <font-awesome-icon 
                :icon="file.isDirectory ? 'folder' : 'file'" 
                :class="file.isDirectory ? 'text-yellow-500' : 'text-gray-500'"
              />
            </span>
            <span class="truncate" :title="file.path">{{ file.path }}</span>
          </li>
        </ul>
      </template>
      
      <template v-else-if="tab === 'deleted'">
        <div v-if="deletedFiles.length === 0" class="text-gray-500 text-sm p-1">
          No deleted files found between the two most recent file tree versions.
        </div>
        <ul v-else class="space-y-1 list-none pl-0">
          <li 
            v-for="file in deletedFiles" 
            :key="file.path" 
            class="text-sm p-1 hover:bg-gray-100 rounded flex items-center"
          >
            <span class="mr-1 flex-shrink-0">
              <font-awesome-icon 
                :icon="file.isDirectory ? 'folder' : 'file'" 
                :class="file.isDirectory ? 'text-yellow-500' : 'text-gray-500'"
              />
            </span>
            <span class="truncate line-through text-gray-600" :title="file.path">{{ file.path }}</span>
          </li>
        </ul>
      </template>
    </div>
    
    <!-- No project selected -->
    <div v-else class="flex items-center justify-center h-full bg-gray-50 text-gray-400">
      <p>Select a project to view file tree information</p>
    </div>
  </div>
</template>

<style scoped>
/* Custom scrollbar styles for the main container */
.file-tree-information::-webkit-scrollbar {
  width: 6px;
}

.file-tree-information::-webkit-scrollbar-track {
  background: #f7fafc;
}

.file-tree-information::-webkit-scrollbar-thumb {
  background-color: #cbd5e0;
  border-radius: 3px;
}

.file-tree-information::-webkit-scrollbar-thumb:hover {
  background-color: #a0aec0;
}

/* Ensure file content fits in the container with ellipsis */
.truncate {
  max-width: 50%;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Make list items more compact */
li {
  padding: 4px 8px;
}

.debug-info {
  max-height: 300px;
  overflow-y: auto;
  font-family: monospace;
  white-space: pre-wrap;
  word-break: break-all;
}
</style> 