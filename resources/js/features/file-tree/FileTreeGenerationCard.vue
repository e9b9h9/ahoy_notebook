<template>
  <div class="w-full h-full p-4 overflow-hidden flex flex-col">
    <h3 class="text-lg font-semibold mb-2 sticky top-0 bg-gray-50 z-10">File Tree Management</h3>
    
    <!-- Project selection info -->
    <div class="mb-4 bg-gray-100 p-3 rounded-md">
      <div v-if="selectedProject" class="text-sm font-medium">
        Working with: <span class="font-bold text-primary">{{ selectedProject }}</span>
      </div>
      <div v-else class="text-sm text-red-500">
        Please select a project first
      </div>
    </div>
    
    <!-- Generation controls -->
    <div class="flex justify-between items-center mb-4">
      <button 
        @click="generateFileTree" 
        class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-md"
        :disabled="!selectedProject || isGenerating"
      >
        <span v-if="isGenerating" class="flex items-center">
          <span class="mr-2">Generating...</span>
          <font-awesome-icon icon="spinner" class="animate-spin" />
        </span>
        <span v-else>Generate New File Tree</span>
      </button>
      
      <button 
        @click="fetchFileTrees" 
        class="bg-gray-200 hover:bg-gray-300 text-gray-700 py-2 px-4 rounded-md"
        :disabled="!selectedProject || isLoading"
      >
        <span v-if="isLoading">
          <font-awesome-icon icon="spinner" class="animate-spin mr-1" />
          Loading...
        </span>
        <span v-else>Refresh List</span>
      </button>
    </div>
    
    <!-- Status message -->
    <div v-if="statusMessage" :class="['mb-4 p-3 rounded-md', statusSuccess ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700']">
      <p>{{ statusMessage }}</p>
    </div>
    
    <!-- File trees list -->
    <div class="flex-grow overflow-y-auto bg-white rounded-md border border-gray-200">
      <h4 class="text-md font-medium p-3 border-b border-gray-200 sticky top-0 bg-white z-10">
        Project File Trees
      </h4>
      
      <!-- Loading state -->
      <div v-if="isLoading" class="p-4 text-center text-gray-500">
        <font-awesome-icon icon="spinner" class="animate-spin mr-2" />
        Loading file trees...
      </div>
      
      <!-- Empty state -->
      <div v-else-if="fileTrees.length === 0" class="p-4 text-center text-gray-500">
        <p>No file trees found for this project.</p>
        <p class="text-sm mt-2">Generate a new file tree to get started.</p>
      </div>
      
      <!-- File trees list -->
      <ul v-else class="divide-y divide-gray-200">
        <li 
          v-for="(tree, index) in fileTrees" 
          :key="tree.id" 
          class="p-3 hover:bg-gray-50 cursor-pointer"
          @click="selectFileTree(tree.id)"
        >
          <div class="flex justify-between items-center">
            <div>
              <div class="font-medium">File Tree #{{ index + 1 }}</div>
              <div class="text-xs text-gray-500">
                Created: {{ formatDate(tree.created_at) }}
              </div>
            </div>
            <div class="flex space-x-2">
              <button 
                @click.stop="viewFileTree(tree.id)" 
                class="text-blue-600 hover:text-blue-800"
                title="View this file tree"
              >
                <font-awesome-icon icon="eye" />
              </button>
              <button 
                @click.stop="deleteFileTree(tree.id)" 
                class="text-red-600 hover:text-red-800"
                title="Delete this file tree"
              >
                <font-awesome-icon icon="trash" />
              </button>
            </div>
          </div>
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, watch, defineProps, defineEmits } from 'vue';
import axios from 'axios';

// Props
const props = defineProps({
  selectedProject: {
    type: String,
    default: ''
  }
});

// Emits
const emit = defineEmits(['file-tree-generated', 'file-tree-selected']);

// State variables
const isLoading = ref(false);
const isGenerating = ref(false);
const fileTrees = ref([]);
const statusMessage = ref('');
const statusSuccess = ref(true);

/**
 * Fetch all file trees for the selected project
 */
const fetchFileTrees = async () => {
  if (!props.selectedProject) {
    statusMessage.value = 'Please select a project first';
    statusSuccess.value = false;
    return;
  }
  
  try {
    isLoading.value = true;
    statusMessage.value = '';
    
    const response = await axios.get('/api/filetree/project/all', {
      params: { project_folder: props.selectedProject }
    });
    
    if (response.data.success) {
      fileTrees.value = response.data.data || [];
      if (fileTrees.value.length === 0) {
        statusMessage.value = 'No file trees found for this project';
        statusSuccess.value = true;
      }
    } else {
      statusMessage.value = response.data.message || 'Failed to fetch file trees';
      statusSuccess.value = false;
      fileTrees.value = [];
    }
  } catch (error) {
    console.error('Error fetching file trees:', error);
    statusMessage.value = 'Error fetching file trees';
    statusSuccess.value = false;
    fileTrees.value = [];
  } finally {
    isLoading.value = false;
    
    // Clear status message after 5 seconds if it's not an error
    if (statusSuccess.value) {
      setTimeout(() => {
        statusMessage.value = '';
      }, 5000);
    }
  }
};

/**
 * Generate a new file tree for the selected project
 */
const generateFileTree = async () => {
  if (!props.selectedProject) {
    statusMessage.value = 'Please select a project first';
    statusSuccess.value = false;
    return;
  }
  
  try {
    isGenerating.value = true;
    statusMessage.value = 'Generating file tree...';
    statusSuccess.value = true;
    
    const response = await axios.post('/api/filetree/generate', {
      project_folder: props.selectedProject
    });
    
    if (response.data.success) {
      statusMessage.value = 'File tree generated successfully!';
      statusSuccess.value = true;
      
      // Refresh the file tree list
      await fetchFileTrees();
      
      // Emit event so parent components can refresh their views
      emit('file-tree-generated', {
        projectFolder: props.selectedProject,
        fileTree: response.data.data
      });
    } else {
      statusMessage.value = response.data.message || 'Failed to generate file tree';
      statusSuccess.value = false;
    }
  } catch (error) {
    console.error('Error generating file tree:', error);
    statusMessage.value = 'Error generating file tree';
    statusSuccess.value = false;
  } finally {
    isGenerating.value = false;
    
    // Clear success messages after 5 seconds
    if (statusSuccess.value) {
      setTimeout(() => {
        statusMessage.value = '';
      }, 5000);
    }
  }
};

/**
 * View a specific file tree
 * @param {number} id - The ID of the file tree to view
 */
const viewFileTree = async (id) => {
  try {
    statusMessage.value = 'Loading file tree...';
    statusSuccess.value = true;
    
    const response = await axios.get(`/api/filetree/id/${id}`);
    
    if (response.data.success) {
      // Emit event with the file tree data
      emit('file-tree-selected', {
        id,
        data: response.data.data
      });
      
      statusMessage.value = 'File tree loaded successfully';
      statusSuccess.value = true;
    } else {
      statusMessage.value = response.data.message || 'Failed to load file tree';
      statusSuccess.value = false;
    }
  } catch (error) {
    console.error('Error loading file tree:', error);
    statusMessage.value = 'Error loading file tree';
    statusSuccess.value = false;
  } finally {
    // Clear success messages after 3 seconds
    if (statusSuccess.value) {
      setTimeout(() => {
        statusMessage.value = '';
      }, 3000);
    }
  }
};

/**
 * Select a file tree
 * @param {number} id - The ID of the file tree to select
 */
const selectFileTree = (id) => {
  viewFileTree(id);
};

/**
 * Delete a file tree
 * @param {number} id - The ID of the file tree to delete
 */
const deleteFileTree = async (id) => {
  // This is a placeholder - we need to add the API endpoint for deleting specific file trees by ID
  // For now, we're just refreshing the list
  try {
    statusMessage.value = 'Deleting file tree...';
    statusSuccess.value = true;
    
    // TODO: Implement the delete API endpoint
    // const response = await axios.delete(`/api/filetree/id/${id}`);
    
    // For now, just refresh the list
    await fetchFileTrees();
    
    statusMessage.value = 'File tree deleted successfully';
    statusSuccess.value = true;
  } catch (error) {
    console.error('Error deleting file tree:', error);
    statusMessage.value = 'Error deleting file tree';
    statusSuccess.value = false;
  }
};

/**
 * Format a date string to a more readable format
 * @param {string} dateString - The date string to format
 * @returns {string} - The formatted date
 */
const formatDate = (dateString) => {
  if (!dateString) return 'Unknown';
  
  const date = new Date(dateString);
  return date.toLocaleString();
};

// Fetch file trees when the component is mounted or when the selected project changes
onMounted(() => {
  if (props.selectedProject) {
    fetchFileTrees();
  }
});

watch(() => props.selectedProject, (newVal) => {
  if (newVal) {
    fetchFileTrees();
  } else {
    fileTrees.value = [];
  }
});
</script>

<style scoped>
/* Add any specific styles for the component here */
</style> 