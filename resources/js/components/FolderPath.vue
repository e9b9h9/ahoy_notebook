<!-- resources/js/components/FolderPath.vue -->
<template>
  <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 mt-4">
    <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
      <h2 class="text-lg font-semibold mb-4">Folder Path</h2>
      
      <div class="mb-4">
        <select v-model="selectedProject" class="border border-gray-300 rounded p-2 w-full">
          <option value="">Select a project</option>
          <option v-for="project in projects" :key="project.id" :value="project.name">
            {{ project.name }}
          </option>
        </select>
      </div>
      
      <button 
        class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600"
        @click="getPath"
        :disabled="!selectedProject || isLoading"
      >
        {{ isLoading ? 'Processing...' : 'Show Folder Path' }}
      </button>
      
      <div v-if="processingStatus" class="mt-4 p-3 bg-gray-100 rounded">
        <p class="text-sm">{{ processingStatus }}</p>
      </div>
      
      <div v-if="error" class="mt-4 p-3 bg-red-100 text-red-700 rounded">
        <p class="text-sm">{{ error }}</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { useFolderPath } from '../features/folder-path/useFolderPath';

// Project data
interface Project {
  id: number;
  name: string;
  folder_path: string;
}

const projects = ref<Project[]>([]);
const selectedProject = ref<string>('');
const error = ref<string | null>(null);

// Import composable
const { 
  isLoading, 
  processingStatus, 
  showFolderPathAlert 
} = useFolderPath();

// Get projects on component mount
onMounted(async () => {
  try {
    // Use the proper endpoint from ProjectFolderController
    const response = await axios.get('/api/projects');
    
    if (response.data.success) {
      projects.value = response.data.folders;
      error.value = null;
    } else {
      error.value = response.data.message || 'Failed to load projects';
    }
  } catch (err) {
    console.error('Error fetching projects:', err);
    error.value = 'Failed to load projects. Please try again.';
  }
});

// Function to show path
const getPath = async () => {
  if (selectedProject.value) {
    error.value = null;
    try {
      await showFolderPathAlert(selectedProject.value);
    } catch (err) {
      console.error('Error showing folder path:', err);
      error.value = 'Failed to show folder path. Please try again.';
    }
  }
};
</script> 