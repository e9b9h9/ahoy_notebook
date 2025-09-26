<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { usePageLayoutStore } from '@/stores/pageLayoutStore';
import FileUploader from '@/features/file-upload/FileUploader.vue';
import WorkingProject from '@/features/working-project/WorkingProject.vue';
import { value as selectedProject } from '@/features/working-project/workingproject.select.util.js';
import { useLoadProjectFiles } from './composables/useLoadProjectFiles';
import { useCreateAction } from './composables/useCreateAction';
import { useAddFilesToWorkspace } from './composables/useAddFilesToWorkspace';
import FolderPath from '@/features/folder-path/FolderPath.vue';
import axios from 'axios';

// Store for managing active tab and other page layout settings
const pageLayoutStore = usePageLayoutStore();
// Load the composables
const { projectFiles, isLoadingFiles, loadProjectFiles } = useLoadProjectFiles();
const { actionText, isCreatingAction, createAction } = useCreateAction();
const { isLoading, addFilesToWorkspace: addFiles } = useAddFilesToWorkspace();

// Tab management
const tabs = [
  { id: 'details', label: 'Details' },
  { id: 'upload', label: 'Upload' },
  { id: 'settings', label: 'Settings' }
];

// Compute active tab from the page layout store
const activeTab = computed({
  get: () => pageLayoutStore.settings.activeTab || 'details',
  set: (value) => {
    pageLayoutStore.setActiveTab(value);
    // If switching to details tab, load files
    if (value === 'details' && selectedProject.value) {
      loadProjectFiles(selectedProject.value);
    }
    saveLayout();
  }
});

// Events for parent component
const emit = defineEmits(['clear', 'file-uploaded', 'project-selected', 'workspace-updated']);

// Save the layout settings
const saveLayout = () => {
  console.log('Saving current layout from information panel...');
  pageLayoutStore.savePageLayout('codeline-editor');
};

// Initialize and save layout on mount
onMounted(async () => {
  // Load page layout
  await pageLayoutStore.loadPageLayout('codeline-editor');
  
  // Save settings
  saveLayout();
  
  // Load files if project is already selected
  if (selectedProject.value && activeTab.value === 'details') {
    loadProjectFiles(selectedProject.value);
  }
});

// Watch for project changes from the WorkingProject component
watch(() => selectedProject.value, (newValue) => {
  if (newValue) {
    emit('project-selected', newValue);
    
    // Load files when project changes
    if (activeTab.value === 'details') {
      loadProjectFiles(newValue);
    }
  }
});

// Wrapper for addFilesToWorkspace to emit events
async function addFilesToWorkspace() {
  const filetree = await addFiles(selectedProject.value);
  if (filetree) {
    emit('workspace-updated', filetree);
  }
}

// Wrapper for createAction
async function handleCreateAction() {
  await createAction(selectedProject.value);
}

// Clear selected items
function clearSelection() {
  emit('clear');
}

// File upload event handlers
const handleUploadSuccess = (response: any) => {
  console.log('Upload success:', response);
  emit('file-uploaded', response);
};

const handleUploadError = (error: any) => {
  console.error('Upload error:', error);
};

const handleFileSelected = (files: File | File[] | null) => {
  console.log('Files selected:', files);
};

// Show Folder Path Button functionality is now provided by the FolderPath component
</script>

<template>
  <div class="information-panel">
    <!-- Panel Header with Close Button -->
    <div class="header">
      <div class="tabs">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          class="tab-button"
          :class="{ active: activeTab === tab.id }"
          @click="activeTab = tab.id"
        >
          {{ tab.label }}
        </button>
      </div>
      <button class="close-button" @click="clearSelection">×</button>
    </div>

    <!-- Panel Content -->
    <div class="panel-content">
      <!-- Show different content based on active tab -->
      <div v-if="activeTab === 'details'" class="tab-content">
        <div class="p-4">
          <h3 class="text-lg font-semibold mb-2">Codeline Details</h3>
          
          <!-- Display selected project -->
          <div v-if="selectedProject" class="mb-4">
            <p class="text-sm text-gray-700">
              <span class="font-semibold">Selected Project:</span> {{ selectedProject }}
            </p>
          </div>
          
          <!-- Action creation form -->
          <div class="mb-4 border rounded-md p-3 bg-gray-50">
            <h4 class="text-md font-semibold mb-2">Create Action</h4>
            <div class="flex flex-col space-y-2">
              <textarea 
                v-model="actionText" 
                class="w-full px-3 py-2 border rounded-md text-sm" 
                rows="3"
                placeholder="Describe the action you want to take..."
              ></textarea>
              <button 
                @click="handleCreateAction" 
                class="btn btn-primary w-full py-2"
                :disabled="isCreatingAction || !actionText.trim()"
              >
                <span v-if="isCreatingAction" class="loading-spinner mr-2"></span>
                <span>{{ isCreatingAction ? 'Creating...' : 'Create Action' }}</span>
              </button>
            </div>
          </div>
          
          <!-- Project Files List -->
          <div v-if="selectedProject" class="mt-4">
            <h4 class="text-md font-semibold mb-2">Project Files</h4>
            
            <!-- Loading indicator -->
            <div v-if="isLoadingFiles" class="flex items-center justify-center py-4">
              <div class="loading-spinner mr-2"></div>
              <span class="text-sm text-gray-500">Loading files...</span>
            </div>
            
            <!-- Files list -->
            <div v-else-if="projectFiles.length > 0" class="border rounded-md overflow-hidden">
              <div class="max-h-96 overflow-y-auto">
                <table class="min-w-full divide-y divide-gray-200">
                  <thead class="bg-gray-50 sticky top-0">
                    <tr>
                      <th scope="col" class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                      <th scope="col" class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Path</th>
                    </tr>
                  </thead>
                  <tbody class="bg-white divide-y divide-gray-200">
                    <tr v-for="file in projectFiles" :key="file.id" class="hover:bg-gray-50">
                      <td class="px-3 py-2 whitespace-nowrap text-sm text-gray-900">
                        {{ file.name }}
                      </td>
                      <td class="px-3 py-2 whitespace-nowrap text-sm text-gray-500">
                        {{ file.path }}
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
            
            <!-- No files message -->
            <div v-else class="text-center py-4 text-sm text-gray-500 border rounded-md">
              No files found for this project.
              <p class="mt-2">
                Try adding files using the "Add Files to Workspace" button in the Upload tab.
              </p>
            </div>
          </div>
          
          <!-- No project selected message -->
          <div v-else class="text-center py-4 text-sm text-gray-500">
            <p>Select a project to view details</p>
          </div>
        </div>
      </div>

      <!-- File Upload Tab -->
      <div v-else-if="activeTab === 'upload'" class="tab-content">
        <div class="p-4">
          <h3 class="text-lg font-semibold mb-2">Upload Files</h3>
          <p class="text-sm text-gray-500 mb-3">
            Upload files to process in the codeline editor
          </p>
          
          <!-- Working Project Component -->
          <div class="mb-5 border-b pb-5">
            <WorkingProject />
          </div>
          
          <!-- Show Folder Path Button using the new component -->
          <FolderPath
            :projectName="selectedProject"
            :disabled="!selectedProject"
          />
          
          <button 
            class="btn btn-primary mb-4 w-full" 
            @click="addFilesToWorkspace"
            :disabled="isLoading || !selectedProject"
          >
            <span v-if="isLoading" class="loading-spinner mr-2"></span>
            <span>{{ isLoading ? 'Adding Files...' : 'Add Files to Workspace' }}</span>
          </button>
          <!-- Compact File Uploader -->
          <FileUploader
            :max-file-size="10"
            :accepted-file-types="['.csv', '.txt', '.json', '.xml']"
            :multiple="true"
            :compact="true"
            endpoint="/api/codeline-upload"
            @upload-success="handleUploadSuccess"
            @upload-error="handleUploadError"
            @file-selected="handleFileSelected"
          />
        </div>
      </div>

      <div v-else-if="activeTab === 'settings'" class="tab-content">
        <div class="p-4">
          <h3 class="text-lg font-semibold mb-2">Codeline Settings</h3>
          <p class="text-sm text-gray-500">
            Configure codeline editor settings
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.information-panel {
  display: flex;
  flex-direction: column;
  height: 100%;
  background-color: white;
  box-shadow: -2px 0 5px rgba(0, 0, 0, 0.1);
}

.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.5rem 1rem;
  border-bottom: 1px solid #e0e0e0;
}

.tabs {
  display: flex;
  gap: 0.5rem;
}

.tab-button {
  background: none;
  border: none;
  padding: 0.5rem 1rem;
  cursor: pointer;
  border-radius: 4px;
  font-size: 0.85rem;
}

.tab-button.active {
  background-color: #f0f0f0;
  font-weight: bold;
}

.close-button {
  background: none;
  border: none;
  font-size: 1.5rem;
  cursor: pointer;
  padding: 0.25rem 0.5rem;
  margin-left: 0.5rem;
}

.panel-content {
  flex: 1;
  overflow: auto;
}

.tab-content {
  height: 100%;
}

/* Make the file uploader more compact for the sidebar */
:deep(.dropzone-container) {
  padding: 0.75rem !important;
}

:deep(.file-uploader button) {
  padding: 0.5rem 0.75rem !important;
  font-size: 0.85rem !important;
}

/* Style adjustments for the WorkingProject component */
:deep(.p-autocomplete) {
  width: 100%;
}

:deep(.p-autocomplete-input) {
  width: 100%;
  padding: 0.5rem;
  font-size: 0.875rem;
  border-radius: 0.375rem;
  border: 1px solid #e2e8f0;
}

:deep(h2) {
  font-size: 1.125rem !important;
  margin-bottom: 0.75rem !important;
}

:deep(.p-4) {
  padding: 0.75rem !important;
}

.loading-spinner {
  display: inline-block;
  width: 1rem;
  height: 1rem;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-radius: 50%;
  border-top-color: #fff;
  animation: spin 1s ease-in-out infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}
</style> 