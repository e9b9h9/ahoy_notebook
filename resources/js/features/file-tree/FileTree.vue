<template>
  <div class="file-tree h-full w-full p-4 relative">
    <h3 class="text-lg font-semibold mb-3 sticky top-0 bg-gray-50 z-10">Project Files</h3>
    
    <!-- Loading state -->
    <div v-if="loading" class="flex flex-col justify-center items-center h-32">
      <font-awesome-icon icon="spinner" class="text-primary text-2xl animate-spin mb-2" />
      <div class="text-sm text-gray-600">{{ loadingMessage }}</div>
    </div>
    
    <!-- Error state -->
    <div v-else-if="error" class="text-red-500 p-4 bg-red-50 rounded">
      <div class="flex justify-between">
        <div class="font-medium">{{ error }}</div>
        <button 
          @click="toggleDebugInfo" 
          class="text-xs text-gray-600 hover:text-gray-800"
          title="Show/hide debug information"
        >
          {{ showDebugInfo ? 'Hide Details' : 'Show Details' }}
        </button>
      </div>
      
      <!-- Debug Information Section -->
      <div v-if="showDebugInfo && debugInfo" class="debug-info mt-2 p-2 bg-gray-100 border border-gray-300 rounded text-xs font-mono whitespace-pre overflow-auto max-h-96">
        <div class="mb-1"><strong>Time:</strong> {{ debugInfo.timestamp }}</div>
        <div v-if="debugInfo.endpoint" class="mb-1"><strong>Endpoint:</strong> {{ debugInfo.method }} {{ debugInfo.endpoint }}</div>
        <div v-if="debugInfo.params" class="mb-1"><strong>Params:</strong> {{ JSON.stringify(debugInfo.params, null, 2) }}</div>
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
      
      <div class="mt-2">
        <button 
          @click="loadFileTree(true)" 
          class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm"
        >
          Try Again
        </button>
      </div>
    </div>
    
    <!-- No data state -->
    <div v-else-if="!fileTree || fileTree.length === 0" class="text-gray-500 p-4 bg-gray-50 rounded">
      <p>No file tree data available. Please generate a file tree first.</p>
      <button 
        @click="loadFileTree(true)" 
        class="mt-4 bg-blue-500 hover:bg-blue-600 text-white text-xs py-1 px-3 rounded"
      >
        Generate File Tree
      </button>
    </div>
    
    <!-- File tree content -->
    <div v-else class="overflow-y-auto max-h-[calc(100%-3rem)]">
      <div class="mb-2 text-sm text-gray-500">{{ fileTree.length }} items found</div>
      
      <ul class="list-none pl-0">
        <li v-for="(item, index) in fileTree" :key="index" class="mb-2">
          <div class="flex items-center hover:bg-gray-100 p-1 rounded group">
            <span class="cursor-pointer mr-2" @click="handleNodeClick(item)">
              <font-awesome-icon 
                :icon="item.type === 'directory' ? (item.expanded ? 'folder-open' : 'folder') : 'file'" 
                :class="item.type === 'directory' ? 'text-yellow-500' : 'text-gray-500'"
              />
            </span>
            <span class="truncate cursor-pointer" @click="handleNodeClick(item)">{{ item.name }}</span>
            
            <!-- Show file size for files -->
            <span v-if="item.type === 'file'" class="ml-auto text-xs text-gray-400">
              {{ formatFileSize(item.size) }}
            </span>
            
            <!-- Copy button - shown on hover -->
            <button 
              @click.stop="copyNodeStructure(item)"
              class="ml-2 p-1 text-gray-500 hover:text-blue-600 hidden group-hover:block" 
              title="Copy file structure"
            >
              <font-awesome-icon icon="edit" class="text-xs" />
            </button>
          </div>
          
          <!-- Recursive rendering for folders -->
          <file-tree-node 
            v-if="item.type === 'directory' && item.expanded && item.children" 
            :nodes="item.children" 
            :level="1"
            @toggle="handleNodeClick"
            @node-click="handleNodeClick"
          />
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, watch, defineProps, defineExpose, defineEmits } from 'vue';
import axios from 'axios';
import FileTreeNode from './FileTreeNode.vue';

// Props definition
const props = defineProps({
  projectName: {
    type: String,
    required: true
  },
  explicitFileTree: {
    type: Array,
    default: () => []
  }
});

// Emits
const emit = defineEmits(['node-clicked', 'reference-updated']);

// State variables
const loading = ref(false);
const error = ref(null);
const fileTree = ref([]);
const loadingMessage = ref('Loading file tree...');
const selectedNode = ref(null);
const debugInfo = ref(null);
const showDebugInfo = ref(false);

/**
 * Handle clicking a node in the file tree
 * This will either expand/collapse a directory AND emit the node for reference display
 */
const handleNodeClick = (node) => {
  if (node.type === 'directory') {
    // Toggle expanded state for directories
    node.expanded = !node.expanded;
    console.log(`Toggled directory: ${node.path}, expanded: ${node.expanded}`);
  }
  
  // For all node types, update the selected node
  selectedNode.value = node;
  
  // Emit the node clicked event for the parent component to handle
  emit('node-clicked', node);
};

/**
 * Generate tree structure text recursively
 * @param {Object} node - The node to generate tree text for
 * @param {Number} indent - The current indentation level
 * @returns {String} - Formatted tree text
 */
const generateTreeText = (node, indent = 0) => {
  // Generate indentation based on level
  const spaces = ' '.repeat(indent * 2);
  
  // Base line for this node
  let result = `${spaces}${node.name}${node.type === 'directory' ? '/' : ''}\n`;
  
  // For directories, add all children recursively
  if (node.type === 'directory' && node.children && node.children.length > 0) {
    result += node.children.map(child => generateTreeText(child, indent + 1)).join('');
  }
  
  return result;
};

/**
 * Copy node structure to clipboard
 * @param {Object} node - The node to copy
 */
const copyNodeStructure = async (node) => {
  try {
    // Generate the tree text
    const treeText = generateTreeText(node);
    
    // Copy to clipboard
    await navigator.clipboard.writeText(treeText);
    
    // Show success message
    console.log('Tree structure copied to clipboard:', treeText);
    
    // Flash a success message
    alert(`File structure copied to clipboard!`);
  } catch (err) {
    console.error('Failed to copy tree structure:', err);
    alert('Failed to copy structure. See console for details.');
  }
};

/**
 * Format file size in bytes to a human-readable string
 * @param {number} bytes - File size in bytes
 * @returns {string} - Formatted file size
 */
const formatFileSize = (bytes) => {
  if (bytes === undefined || bytes === null) return '';
  
  const units = ['B', 'KB', 'MB', 'GB'];
  let size = bytes;
  let unitIndex = 0;
  
  while (size >= 1024 && unitIndex < units.length - 1) {
    size /= 1024;
    unitIndex++;
  }
  
  return `${size.toFixed(size < 10 && unitIndex > 0 ? 1 : 0)} ${units[unitIndex]}`;
};

/**
 * Load the file tree for the current project
 * @param {boolean} forceGenerate - Whether to force generate a new file tree
 */
const loadFileTree = async (forceGenerate = false) => {
  if (!props.projectName) {
    console.error('No project name provided to load file tree');
    error.value = 'No project name provided';
    return;
  }
  
  try {
    loading.value = true;
    error.value = null;
    
    // Add a small delay to ensure the working project is properly set in the database
    // This helps avoid race conditions during page load
    await new Promise(resolve => setTimeout(resolve, 500));
    
    // Avoid generating a new file tree by default - just try to get the existing one
    loadingMessage.value = `Loading file tree for ${props.projectName}...`;
    console.log(`Requesting file tree for ${props.projectName}...`);
    
    try {
      // First, ensure the project exists in the database by making a call to the working-projects endpoint
      // This will trigger the project folder sync if needed
      await axios.get('/api/working-projects');
      
      // Now try to get the file tree
      const response = await axios.get(`/api/filetree/get`, {
        params: { 
          project_folder: props.projectName,
          generate_if_missing: forceGenerate ? true : false  // Ensure boolean is sent, not string
        }
      }).catch(err => {
        // Detailed error logging
        console.error('API error details:', {
          status: err.response?.status,
          statusText: err.response?.statusText,
          data: err.response?.data,
          url: err.config?.url,
          method: err.config?.method,
          params: err.config?.params
        });
        
        // Store detailed debug information for display
        debugInfo.value = {
          timestamp: new Date().toISOString(),
          endpoint: err.config?.url,
          method: err.config?.method,
          params: err.config?.params,
          status: err.response?.status,
          statusText: err.response?.statusText,
          responseData: err.response?.data,
          message: err.message
        };
        
        throw err;
      });
      
      console.log('Response:', response.data);
      
      if (response.data.success) {
        // Transform the data to add the expanded property for UI state
        console.log('Transforming response data...');
        let treeData = response.data.filetree || response.data.data;
        
        // Make sure we have an array to work with
        if (!treeData) {
          console.error('No file tree data found in response', response.data);
          error.value = 'No file tree data found in response';
          fileTree.value = [];
          return;
        }
        
        // Log the structure of the response for debugging
        console.log('Tree data structure:', JSON.stringify(treeData).substring(0, 200) + '...');
        
        const transformNodes = (nodes) => {
          if (!Array.isArray(nodes)) {
            console.error('Nodes is not an array:', nodes);
            return [];
          }
          
          return nodes.map(node => {
            // Add expanded property for directories
            if (node.type === 'directory') {
              node.expanded = false;
              if (node.children) {
                node.children = transformNodes(node.children);
              }
            }
            return node;
          });
        };
        
        fileTree.value = transformNodes(treeData);
        console.log(`Transformed file tree with ${fileTree.value.length} root items`);
      } else {
        // If getting the existing tree failed, try to generate a new one
        if (forceGenerate || confirm(`Could not find existing file tree for ${props.projectName}. Generate a new one?`)) {
          console.log('Generating new file tree...');
          await generateFileTree();
        } else {
          error.value = response.data.message || 'Failed to load file tree';
          console.error('API returned error:', error.value);
        }
      }
    } catch (err) {
      console.error('Error loading file tree:', err);
      
      // Detailed error capture
      if (err.response) {
        const responseData = err.response.data;
        debugInfo.value = {
          timestamp: new Date().toISOString(),
          endpoint: err.config?.url,
          method: err.config?.method,
          params: err.config?.params,
          status: err.response.status,
          statusText: err.response.statusText,
          responseData: responseData,
          message: err.message
        };
        
        error.value = `Server error (${err.response.status}): ${responseData?.message || err.message}`;
      } else if (err.request) {
        debugInfo.value = {
          timestamp: new Date().toISOString(),
          message: 'Network error: No response received from server',
          request: JSON.stringify(err.request)
        };
        error.value = 'Network error: No response received from server. Is the backend running?';
      } else {
        debugInfo.value = {
          timestamp: new Date().toISOString(),
          message: err.message
        };
        error.value = `Error loading file tree: ${err.message}`;
      }
      
      // Fall back to generating a new tree
      if (forceGenerate) {
        await generateFileTree();
      } else {
        error.value += '. Click "Try Again" to generate a new tree.';
      }
    }
  } catch (err) {
    console.error('Error in loadFileTree:', err);
    error.value = `Error loading file tree: ${err.message}. Check console for details.`;
    
    debugInfo.value = {
      timestamp: new Date().toISOString(),
      message: err.message,
      stack: err.stack
    };
  } finally {
    loading.value = false;
    loadingMessage.value = 'Loading file tree...';
  }
};

/**
 * Generate a new file tree
 */
const generateFileTree = async () => {
  try {
    loadingMessage.value = `Generating new file tree for ${props.projectName}... This may take a few moments.`;
    console.log(`Generating new file tree for ${props.projectName}...`);
    
    const genResponse = await axios.post('/api/filetree/generate', {
      project_folder: props.projectName
    }).catch(err => {
      // Detailed error logging
      console.error('API error details:', {
        status: err.response?.status,
        statusText: err.response?.statusText,
        data: err.response?.data,
        url: err.config?.url,
        method: err.config?.method,
        baseURL: err.config?.baseURL,
        headers: err.config?.headers
      });
      throw err;
    });
    
    if (genResponse.data.success) {
      console.log('Generate response:', genResponse.data);
      let treeData = genResponse.data.filetree || genResponse.data.data;
      
      if (!treeData) {
        console.error('No file tree data found in generation response', genResponse.data);
        error.value = 'No file tree data found in generation response';
        fileTree.value = [];
        return;
      }
      
      const transformNodes = (nodes) => {
        if (!Array.isArray(nodes)) {
          console.error('Nodes is not an array:', nodes);
          return [];
        }
        
        return nodes.map(node => {
          // Add expanded property for directories
          if (node.type === 'directory') {
            node.expanded = false;
            if (node.children) {
              node.children = transformNodes(node.children);
            }
          }
          return node;
        });
      };
      
      fileTree.value = transformNodes(treeData);
      console.log(`Generated and transformed file tree with ${fileTree.value.length} root items`);
      error.value = null;
    } else {
      error.value = genResponse.data.message || 'Failed to generate file tree';
      console.error('Generation API returned error:', error.value);
    }
  } catch (genErr) {
    console.error('Error generating file tree:', genErr);
    // More detailed error information
    if (genErr.response) {
      // Server responded with an error status
      error.value = `Server error (${genErr.response.status}): ${genErr.response.data?.message || genErr.message}`;
      console.error('Server error details:', genErr.response.data);
    } else if (genErr.request) {
      // Request was made but no response
      error.value = 'Network error: No response received from server. Check if your server is running.';
    } else {
      // Something else happened
      error.value = `Error generating file tree: ${genErr.message}`;
    }
  }
};

// Watch for explicit file tree updates
watch(() => props.explicitFileTree, (newVal) => {
  if (newVal && newVal.length > 0) {
    // Clear any previous error
    error.value = null;
    loading.value = false;
    
    console.log('Received explicit file tree data, transforming...');
    
    // Transform the data to add the expanded property for UI state
    const transformNodes = (nodes) => {
      if (!Array.isArray(nodes)) {
        console.error('Nodes is not an array:', nodes);
        return [];
      }
      
      return nodes.map(node => {
        // Add expanded property for directories
        if (node.type === 'directory') {
          node.expanded = false;
          if (node.children) {
            node.children = transformNodes(node.children);
          }
        }
        return node;
      });
    };
    
    fileTree.value = transformNodes(newVal);
    console.log(`Transformed explicit file tree with ${fileTree.value.length} root items`);
  } else if (props.projectName && fileTree.value.length === 0) {
    // If we have a project name but no tree data, try to load it
    loadFileTree(false);
  }
}, { immediate: true });

// Load the file tree when the component is mounted or when the project name changes
onMounted(async () => {
  if (props.projectName) {
    // On initial mount, try to get existing tree but allow generation if needed
    try {
      // First make sure the project exists in the database
      await axios.get('/api/working-projects');
      // Wait a moment to ensure everything is registered
      await new Promise(resolve => setTimeout(resolve, 500));
      // Load the file tree - if it doesn't exist it will show the "Try Again" button
      await loadFileTree(false);
    } catch (err) {
      console.error('Error during initial file tree load:', err);
      error.value = 'Error loading file tree during initialization. Please try again.';
    }
  }
});

watch(() => props.projectName, async (newVal) => {
  if (newVal) {
    // On project change, load the file tree
    try {
      await loadFileTree(false);
    } catch (err) {
      console.error('Project change file tree load error:', err);
      
      // More detailed error information
      if (err.response) {
        error.value = `Server error (${err.response.status}): ${err.response.data?.message || err.message}`;
      } else if (err.request) {
        error.value = 'Network error: No response received from server';
      } else {
        error.value = `Error loading file tree: ${err.message}`;
      }
    }
  } else {
    fileTree.value = [];
  }
}, { immediate: true });

// Expose methods for parent components to call
defineExpose({
  loadFileTree
});

// Function to toggle debug info display
const toggleDebugInfo = () => {
  showDebugInfo.value = !showDebugInfo.value;
};
</script>

<style scoped>
.file-tree {
  font-size: 0.9rem;
}

/* Hover styles for file tree items */
.group:hover {
  background-color: #f3f4f6;
}

/* Show hidden elements on hover */
.group:hover .hidden {
  display: block;
}

.debug-info {
  max-height: 300px;
  overflow-y: auto;
  font-family: monospace;
  white-space: pre-wrap;
  word-break: break-all;
}
</style>
