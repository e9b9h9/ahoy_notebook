<template>
  <div class="file-reference-editor p-4 bg-white border rounded-md shadow-sm">
    <div v-if="loading" class="flex justify-center items-center h-32">
      <font-awesome-icon icon="spinner" class="text-primary text-2xl animate-spin mb-2" />
      <div class="text-sm text-gray-600">Loading reference data...</div>
    </div>
    
    <div v-else-if="error" class="bg-red-100 text-red-700 p-3 rounded">
      <p>{{ error }}</p>
    </div>
    
    <div v-else-if="!fileReference" class="bg-yellow-50 p-3 rounded">
      <p>No reference found for this path. Create one?</p>
      <button 
        @click="createFileReference" 
        class="mt-2 bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-sm"
      >
        Create Reference
      </button>
    </div>
    
    <div v-else>
      <div class="flex justify-between items-center mb-4">
        <h3 class="text-lg font-semibold">File Reference Editor</h3>
        <div class="flex items-center space-x-2">
          <button 
            @click="saveChanges" 
            class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-sm flex items-center"
            :disabled="saving"
          >
            <font-awesome-icon v-if="saving" icon="spinner" class="animate-spin mr-2" />
            <span>{{ saving ? 'Saving...' : 'Save' }}</span>
          </button>
          <button 
            @click="closeEditor" 
            class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-1 rounded text-sm"
          >
            Close
          </button>
        </div>
      </div>
      
      <div class="mb-4">
        <div class="flex items-center">
          <font-awesome-icon 
            :icon="selectedNode?.type === 'directory' ? 'folder' : 'file'" 
            :class="selectedNode?.type === 'directory' ? 'text-yellow-500' : 'text-gray-500'"
            class="mr-2"
          />
          <span class="font-medium">{{ fileReference.name }}</span>
        </div>
        <div class="text-xs text-gray-500 mt-1">
          Path: {{ fileReference.path }}
        </div>
      </div>
      
      <div class="mb-4">
        <label class="block text-sm font-medium mb-1">Description</label>
        <textarea 
          v-model="editedDescription" 
          class="w-full border rounded-md p-2 h-32 text-sm"
          placeholder="Add a description for this file or folder..."
        ></textarea>
      </div>
      
      <div class="flex items-center">
        <label class="flex items-center cursor-pointer">
          <div class="relative">
            <input 
              type="checkbox" 
              v-model="editedIsEditing" 
              class="sr-only"
            />
            <div class="block bg-gray-300 w-10 h-6 rounded-full"></div>
            <div 
              class="dot absolute left-1 top-1 bg-white w-4 h-4 rounded-full transition"
              :class="{'transform translate-x-4': editedIsEditing}"
            ></div>
          </div>
          <div class="ml-3 text-sm font-medium">
            {{ editedIsEditing ? 'Currently Editing' : 'Not Being Edited' }}
          </div>
        </label>
      </div>
      
      <!-- Apply to all contents checkbox (only for directories) -->
      <div v-if="selectedNode?.type === 'directory'" class="mt-4">
        <label class="flex items-center cursor-pointer">
          <input 
            type="checkbox" 
            v-model="applyToContents" 
            class="mr-2 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
          />
          <span class="text-sm font-medium">Apply to all files and folders inside</span>
        </label>
      </div>
      
      <div v-if="statusMessage" :class="['mt-4 p-2 rounded text-sm', statusSuccess ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700']">
        {{ statusMessage }}
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, defineProps, defineEmits } from 'vue';
import axios from 'axios';

// Props
const props = defineProps({
  selectedNode: {
    type: Object,
    default: null
  },
  visible: {
    type: Boolean,
    default: false
  }
});

// Emits
const emit = defineEmits(['close', 'saved']);

// State variables
const loading = ref(false);
const saving = ref(false);
const error = ref(null);
const fileReference = ref(null);
const editedDescription = ref('');
const editedIsEditing = ref(false);
const statusMessage = ref('');
const statusSuccess = ref(true);
const applyToContents = ref(false); // New state for recursive option

/**
 * Fetch the file reference data from the API
 */
const fetchFileReference = async (path) => {
  if (!path) return;
  
  console.log('Fetching file reference for path:', path);
  
  try {
    loading.value = true;
    error.value = null;
    statusMessage.value = '';
    
    const response = await axios.get('/api/file-references/by-path', {
      params: { path }
    });
    
    console.log('File reference API response:', response.data);
    
    if (response.data.success) {
      fileReference.value = response.data.data;
      editedDescription.value = fileReference.value.description || '';
      editedIsEditing.value = fileReference.value.editing || false;
      console.log('File reference loaded successfully:', fileReference.value);
    } else {
      fileReference.value = null;
      error.value = response.data.message || 'Failed to load file reference';
      console.warn('Failed to load file reference:', response.data.message);
    }
  } catch (err) {
    console.error('Error fetching file reference:', err);
    fileReference.value = null;
    
    if (err.response && err.response.status === 404) {
      // This is expected if no reference exists yet
      error.value = null;
      console.log('No reference exists for this path yet');
    } else {
      error.value = 'Error loading file reference. Try again later.';
    }
  } finally {
    loading.value = false;
  }
};

// Watch for selected node changes
watch(() => props.selectedNode, (newNode) => {
  console.log('Selected node changed:', newNode);
  if (newNode && props.visible) {
    fetchFileReference(newNode.path);
  }
}, { immediate: true });

// Watch for visibility changes
watch(() => props.visible, (isVisible) => {
  console.log('Component visibility changed:', isVisible);
  if (isVisible && props.selectedNode) {
    fetchFileReference(props.selectedNode.path);
  }
}, { immediate: true });

/**
 * Create a new file reference for the selected node
 */
const createFileReference = async () => {
  if (!props.selectedNode) return;
  
  console.log('Creating new file reference for:', props.selectedNode.path);
  
  try {
    saving.value = true;
    error.value = null;
    statusMessage.value = '';
    
    const response = await axios.post('/api/file-references', {
      path: props.selectedNode.path,
      name: props.selectedNode.name,
      description: '',
      editing: false
    });
    
    console.log('Create file reference API response:', response.data);
    
    if (response.data.success) {
      fileReference.value = response.data.data;
      editedDescription.value = '';
      editedIsEditing.value = false;
      
      statusMessage.value = 'File reference created successfully';
      statusSuccess.value = true;
      console.log('File reference created successfully:', fileReference.value);
    } else {
      statusMessage.value = response.data.message || 'Failed to create file reference';
      statusSuccess.value = false;
      console.error('Failed to create file reference:', response.data.message);
    }
  } catch (err) {
    console.error('Error creating file reference:', err);
    statusMessage.value = 'Error creating file reference. Try again later.';
    statusSuccess.value = false;
  } finally {
    saving.value = false;
  }
};

/**
 * Save changes to the file reference
 */
const saveChanges = async () => {
  if (!fileReference.value) {
    console.error('No file reference to save');
    return;
  }
  
  try {
    saving.value = true;
    error.value = null;
    statusMessage.value = '';
    
    console.log('Saving changes for file reference:', fileReference.value.id);
    console.log('Is directory?', props.selectedNode?.type === 'directory');
    console.log('Apply to contents?', applyToContents.value);
    
    // If this is a directory and "applyToContents" is checked, use the recursive endpoint
    if (props.selectedNode?.type === 'directory' && applyToContents.value) {
      await saveWithRecursiveUpdate();
    } else {
      // Regular single-file update
      console.log('Performing regular update for file reference');
      const response = await axios.put(`/api/file-references/${fileReference.value.id}`, {
        description: editedDescription.value,
        editing: editedIsEditing.value
      });
      
      console.log('Update file reference API response:', response.data);
      
      if (response.data.success) {
        fileReference.value = response.data.data;
        
        statusMessage.value = 'Changes saved successfully';
        statusSuccess.value = true;
        
        // Emit saved event
        emit('saved', fileReference.value);
        console.log('Changes saved successfully');
        
        // Clear status message after 3 seconds
        setTimeout(() => {
          statusMessage.value = '';
        }, 3000);
      } else {
        statusMessage.value = response.data.message || 'Failed to save changes';
        statusSuccess.value = false;
        console.error('Failed to save changes:', response.data.message);
      }
    }
  } catch (err) {
    console.error('Error saving file reference:', err);
    statusMessage.value = 'Error saving changes. Try again later.';
    statusSuccess.value = false;
  } finally {
    saving.value = false;
  }
};

/**
 * Save changes with recursive update for folders
 */
const saveWithRecursiveUpdate = async () => {
  try {
    console.log('Performing recursive update for folder:', props.selectedNode.path);
    
    // Step 1: Update the description of the folder itself
    console.log('Updating description for the folder');
    await axios.put(`/api/file-references/${fileReference.value.id}`, {
      description: editedDescription.value
    });
    
    // Step 2: Now make the recursive update call which will update this folder and all its children
    console.log('Now updating editing status recursively');
    const response = await axios.post('/api/file-references/update-folder-editing-recursively', {
      folder_path: props.selectedNode.path,
      editing: editedIsEditing.value
    });
    
    console.log('Recursive update API response:', response.data);
    
    if (response.data.success) {
      // Update local reference with new data
      fileReference.value = {
        ...fileReference.value,
        description: editedDescription.value,
        editing: editedIsEditing.value
      };
      
      // Show success message with count of updated items
      const updatedCount = response.data.data.updated_items_count;
      statusMessage.value = `Changes saved successfully. Updated ${updatedCount + 1} items.`;
      statusSuccess.value = true;
      
      console.log(`Recursive update completed. Updated ${updatedCount + 1} items.`);
      
      // Emit saved event
      emit('saved', fileReference.value);
      
      // Clear status message after 3 seconds
      setTimeout(() => {
        statusMessage.value = '';
      }, 3000);
    } else {
      statusMessage.value = response.data.message || 'Failed to save changes recursively';
      statusSuccess.value = false;
      console.error('Failed to update recursively:', response.data.message);
    }
  } catch (err) {
    console.error('Error saving file reference recursively:', err);
    let errorMessage = 'Error applying changes to all contents. Try again later.';
    
    // Try to extract more specific error information
    if (err.response && err.response.data && err.response.data.message) {
      errorMessage = err.response.data.message;
    }
    
    statusMessage.value = errorMessage;
    statusSuccess.value = false;
  }
};

/**
 * Close the editor
 */
const closeEditor = () => {
  console.log('Closing editor');
  emit('close');
};
</script>

<style scoped>
.dot {
  transition: transform 0.3s ease-in-out;
}
</style> 