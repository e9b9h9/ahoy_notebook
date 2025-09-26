<template>
  <div class="file-folder-references-crud h-full flex flex-col p-4">
    <!-- Header -->
    <div class="flex justify-between items-center mb-4">
      <h2 class="text-xl font-semibold">File Reference Details</h2>
    </div>
    
    <!-- Status message -->
    <div v-if="statusMessage" :class="['mb-4 p-3 rounded text-sm', statusSuccess ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700']">
      {{ statusMessage }}
    </div>
    
    <!-- Search field with dropdown -->
    <div class="mb-4 relative">
      <input 
        type="text" 
        v-model="searchQuery" 
        placeholder="Search file references..." 
        class="w-full px-3 py-2 border rounded-md"
        @input="searchReferences"
      />
      
      <!-- Search results dropdown -->
      <div v-if="searchResults.length > 0" class="absolute z-10 w-full mt-1 bg-white border rounded-md shadow-lg max-h-60 overflow-y-auto">
        <div 
          v-for="result in searchResults" 
          :key="result.id" 
          @click="selectSearchResult(result)"
          class="p-2 hover:bg-gray-100 cursor-pointer border-b"
        >
          <div class="flex items-center">
            <font-awesome-icon 
              :icon="result.type === 'directory' ? 'folder' : 'file'" 
              :class="result.type === 'directory' ? 'text-yellow-500' : 'text-gray-500'"
              class="mr-2"
            />
            <div>
              <div class="font-medium">{{ result.name }}</div>
              <div class="text-xs text-gray-600 truncate">{{ result.path }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Main content area (flex-grow to take available space) -->
    <div class="flex-grow overflow-y-auto">
      <!-- Loading state -->
      <div v-if="loading" class="flex justify-center items-center py-8">
        <font-awesome-icon icon="spinner" class="text-primary text-2xl animate-spin" />
      </div>
      
      <!-- Direct editing using FileReferenceEditor - this takes priority -->
      <div v-else-if="selectedNode && props.filePath">
        <FileReferenceEditor 
          :selected-node="selectedNode" 
          :visible="true"
          @close="selectedNode = null"
          @saved="onReferenceEdited"
        />
      </div>
      
      <!-- Empty state (no file selected) -->
      <div v-else-if="!currentReference && !props.filePath" class="bg-gray-100 p-8 rounded-md text-center">
        <p class="text-gray-600">Select a file or folder from the file tree</p>
      </div>
      
      <!-- Empty state (file selected but no reference) -->
      <div v-else-if="!currentReference && props.filePath" class="bg-gray-100 p-8 rounded-md text-center">
        <p class="text-gray-600 mb-2">No reference for this item yet</p>
        <div class="mt-4">
          <button 
            @click="createReferenceForPath" 
            class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md"
          >
            Create Reference
          </button>
        </div>
      </div>
      
      <!-- Reference details (shown if direct editing is not active) -->
      <div v-else-if="currentReference" class="bg-white border rounded-md p-4">
        <div class="flex items-center mb-4">
          <font-awesome-icon 
            :icon="currentReference.type === 'directory' ? 'folder' : 'file'" 
            :class="currentReference.type === 'directory' ? 'text-yellow-500' : 'text-gray-500'"
            class="mr-2 text-xl"
          />
          <h3 class="text-lg font-medium">{{ currentReference.name }}</h3>
        </div>
        
        <div class="grid grid-cols-1 gap-4 mb-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Path</label>
            <p class="text-gray-900 bg-gray-50 p-2 rounded break-all">{{ currentReference.path }}</p>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
            <div class="mt-1 relative">
              <textarea 
                v-model="editedReference.description" 
                rows="4" 
                class="w-full border rounded-md p-2 focus:ring-blue-500 focus:border-blue-500"
                placeholder="Add a description for this file/folder..."
              ></textarea>
            </div>
          </div>
          
          <div>
            <label class="flex items-center cursor-pointer">
              <div class="relative">
                <input 
                  type="checkbox" 
                  v-model="editedReference.editing" 
                  class="sr-only"
                />
                <div class="block bg-gray-300 w-10 h-6 rounded-full"></div>
                <div 
                  class="dot absolute left-1 top-1 bg-white w-4 h-4 rounded-full transition"
                  :class="{'transform translate-x-4': editedReference.editing}"
                ></div>
              </div>
              <div class="ml-3 text-sm font-medium">
                {{ editedReference.editing ? 'Currently Editing' : 'Not Being Edited' }}
              </div>
            </label>
          </div>
        </div>
        
        <div class="flex justify-end space-x-2">
          <button 
            @click="confirmDelete(currentReference)" 
            class="bg-red-100 text-red-600 hover:bg-red-200 px-4 py-2 rounded-md text-sm"
          >
            Delete Reference
          </button>
          <button 
            @click="saveReference" 
            class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md text-sm"
            :disabled="saving"
          >
            <font-awesome-icon v-if="saving" icon="spinner" class="animate-spin mr-1" />
            Save Changes
          </button>
        </div>
      </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div v-if="showDeleteModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-6">
        <h3 class="text-lg font-semibold mb-4">Confirm Delete</h3>
        <p class="mb-6">Are you sure you want to delete the reference for "{{ referenceToDelete?.name }}"?</p>
        
        <div class="flex justify-end gap-2">
          <button 
            @click="showDeleteModal = false" 
            class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-md"
          >
            Cancel
          </button>
          <button 
            @click="deleteReference" 
            class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-md flex items-center"
            :disabled="deleting"
          >
            <font-awesome-icon v-if="deleting" icon="spinner" class="animate-spin mr-2" />
            {{ deleting ? 'Deleting...' : 'Delete' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, watch, defineProps, defineEmits, computed } from 'vue';
import axios from 'axios';
import FileReferenceEditor from '@/features/file-tree/FileReferenceEditor.vue';

// Define the Reference type
interface Reference {
  id: number;
  name: string;
  path: string;
  description: string;
  editing: boolean;
  type: string;
}

// Props
const props = defineProps({
  filePath: {
    type: String,
    default: ''
  }
});

// Emits
const emit = defineEmits(['reference-updated', 'reference-deleted', 'reference-created']);

// State variables
const loading = ref(false);
const saving = ref(false);
const deleting = ref(false);
const showDeleteModal = ref(false);
const currentReference = ref<Reference | null>(null);
const selectedNode = ref<any>(null); // For the FileReferenceEditor
const editedReference = ref<Reference>({
  id: 0,
  name: '',
  path: '',
  description: '',
  editing: false,
  type: '',
});
const referenceToDelete = ref<Reference | null>(null);
const statusMessage = ref('');
const statusSuccess = ref(true);
const searchQuery = ref('');
const searchResults = ref<Reference[]>([]);

// Watch for file path changes to load the reference
watch(() => props.filePath, (newPath) => {
  if (newPath) {
    // Create a node object from the file path
    const pathParts = newPath.split('/');
    const name = pathParts[pathParts.length - 1];
    const type = newPath.includes('.') ? 'file' : 'directory'; // Simple check if it's a file or directory
    
    selectedNode.value = {
      path: newPath,
      name: name,
      type: type
    };
    
    // Also load reference for this path for the standard view
    loadReferenceByPath(newPath);
  } else {
    // Clear current reference when path is empty
    currentReference.value = null;
    selectedNode.value = null;
    editedReference.value = {
      id: 0,
      name: '',
      path: '',
      description: '',
      editing: false,
      type: '',
    };
  }
  
  // Reset search results
  searchResults.value = [];
}, { immediate: true });

// Functions
const loadReferenceByPath = async (path: string) => {
  if (!path) return;
  
  try {
    loading.value = true;
    statusMessage.value = '';
    
    const response = await axios.get(`/api/file-references/by-path`, {
      params: { path }
    });
    
    if (response.data.success && response.data.data) {
      currentReference.value = response.data.data;
      editedReference.value = { ...response.data.data };
    } else {
      currentReference.value = null;
      editedReference.value = {
        id: 0,
        name: path.split('/').pop() || '',
        path: path,
        description: '',
        editing: false,
        type: '',
      };
    }
  } catch (error) {
    console.error('Error loading reference:', error);
    statusMessage.value = 'Error loading reference';
    statusSuccess.value = false;
    currentReference.value = null;
  } finally {
    loading.value = false;
  }
};

const createReferenceForPath = async () => {
  if (!props.filePath) return;
  
  try {
    saving.value = true;
    
    const newReference = {
      path: props.filePath,
      name: props.filePath.split('/').pop() || '',
      description: '',
      editing: false,
      type: '',
    };
    
    const response = await axios.post('/api/file-references', newReference);
    
    if (response.data.success) {
      currentReference.value = response.data.data;
      editedReference.value = { ...response.data.data };
      statusMessage.value = 'Reference created successfully';
      statusSuccess.value = true;
      emit('reference-created', response.data.data);
      
      // Clear status message after 3 seconds
      setTimeout(() => {
        statusMessage.value = '';
      }, 3000);
    } else {
      statusMessage.value = response.data.message || 'Failed to create reference';
      statusSuccess.value = false;
    }
  } catch (error) {
    console.error('Error creating reference:', error);
    statusMessage.value = 'Error creating reference';
    statusSuccess.value = false;
  } finally {
    saving.value = false;
  }
};

const saveReference = async () => {
  if (!currentReference.value) return;
  
  try {
    saving.value = true;
    statusMessage.value = '';
    
    const response = await axios.put(`/api/file-references/${currentReference.value.id}`, {
      description: editedReference.value.description,
      editing: editedReference.value.editing,
    });
    
    if (response.data.success) {
      currentReference.value = response.data.data;
      statusMessage.value = 'Reference updated successfully';
      statusSuccess.value = true;
      emit('reference-updated', response.data.data);
      
      // Clear status message after 3 seconds
      setTimeout(() => {
        statusMessage.value = '';
      }, 3000);
    } else {
      statusMessage.value = response.data.message || 'Failed to update reference';
      statusSuccess.value = false;
    }
  } catch (error) {
    console.error('Error updating reference:', error);
    statusMessage.value = 'Error updating reference';
    statusSuccess.value = false;
  } finally {
    saving.value = false;
  }
};

const confirmDelete = (reference: Reference) => {
  referenceToDelete.value = reference;
  showDeleteModal.value = true;
};

const deleteReference = async () => {
  if (!referenceToDelete.value) {
    return;
  }
  
  deleting.value = true;
  try {
    await axios.delete(`/api/file-folder-references/${referenceToDelete.value.id}`);
    showDeleteModal.value = false;
    currentReference.value = null;
    referenceToDelete.value = null;
    statusMessage.value = 'Reference deleted successfully!';
    statusSuccess.value = true;
    emit('reference-deleted', referenceToDelete.value);
    
    // Clear status after 3 seconds
    setTimeout(() => {
      statusMessage.value = '';
    }, 3000);
  } catch (error) {
    console.error('Error deleting reference:', error);
    statusMessage.value = 'Error deleting reference. Please try again.';
    statusSuccess.value = false;
  } finally {
    deleting.value = false;
  }
};

/**
 * Search for file references in the database
 */
const searchReferences = async () => {
  if (!searchQuery.value || searchQuery.value.length < 2) {
    searchResults.value = [];
    return;
  }
  
  try {
    loading.value = true;
    statusMessage.value = '';
    
    const response = await axios.get('/api/file-references', {
      params: { search: searchQuery.value }
    });
    
    if (response.data.success && response.data.data) {
      searchResults.value = response.data.data;
      
      // If we found exact match for current path, update the current reference
      if (props.filePath) {
        const exactMatch = searchResults.value.find(ref => ref.path === props.filePath);
        if (exactMatch) {
          currentReference.value = exactMatch;
          editedReference.value = { ...exactMatch };
        }
      }
      
      // Show a status message with count
      statusMessage.value = `Found ${searchResults.value.length} matching references`;
      statusSuccess.value = true;
      
      // Clear status message after 3 seconds
      setTimeout(() => {
        statusMessage.value = '';
      }, 3000);
    } else {
      searchResults.value = [];
    }
  } catch (error) {
    console.error('Error searching references:', error);
    statusMessage.value = 'Error searching references';
    statusSuccess.value = false;
    searchResults.value = [];
  } finally {
    loading.value = false;
  }
};

// If search results are available, show them in a dropdown
const selectSearchResult = (reference: Reference) => {
  currentReference.value = reference;
  editedReference.value = { ...reference };
  searchResults.value = [];
  searchQuery.value = '';
};

// Handle reference update from FileReferenceEditor
const onReferenceEdited = (reference: any) => {
  // Refresh the current reference if needed
  if (currentReference.value && currentReference.value.path === reference.path) {
    loadReferenceByPath(reference.path);
  }
  
  // Emit the update
  emit('reference-updated', reference);
};
</script>

<style scoped>
/* Toggle switch styles */
.dot {
  transition: transform 0.3s ease-in-out;
}
</style> 