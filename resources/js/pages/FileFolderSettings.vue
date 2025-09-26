<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import WorkingProject from '@/features/working-project/WorkingProject.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import FileTree from '@/features/file-tree/FileTree.vue';
import { ref, watch, onMounted } from 'vue';
import { value } from '@/features/working-project/workingproject.select.util.js';
import axios from 'axios';
import FileFolderReferencesCRUD from '@/features/file-references/FileFolderReferencesCRUD.vue';
import FileTreeInformation from '@/features/file-tree-information/FileTreeInformation.vue';

// Define a type for the FileTree component instance
interface FileTreeInstance {
  loadFileTree: (forceGenerate?: boolean) => Promise<void>;
}

// Define an interface for file tree nodes
interface FileTreeNode {
  path: string;
  name: string;
  type: string;
  expanded?: boolean;
  children?: FileTreeNode[];
  size?: number;
  extension?: string;
}

// Define an interface for file references
interface FileReference {
  id?: number;
  path: string;
  name: string;
  description?: string;
  editing?: boolean;
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'File Folder Settings',
        href: '/file-folder-settings',
    },
];

// Add state variables for file tree generation
const isGenerating = ref(false);
const statusMessage = ref('');
const statusSuccess = ref(true);
const fileTree = ref(null);
const fileTreeRef = ref<FileTreeInstance | null>(null);
// Variable to track the selected file path
const selectedFilePath = ref('');
// Add a state variable to track project initialization
const isProjectInitialized = ref(false);

// Function to generate a file tree for the current working project
const generateFileTree = async () => {
    if (!value.value) {
        statusMessage.value = 'Please select a project first';
        statusSuccess.value = false;
        return;
    }
    
    try {
        isGenerating.value = true;
        statusMessage.value = 'Generating file tree...';
        statusSuccess.value = true;
        
        // Call the API to generate a new file tree
        const response = await axios.post('/api/filetree/generate', {
            project_folder: value.value
        });
        
        if (response.data.success) {
            statusMessage.value = 'File tree generated successfully!';
            statusSuccess.value = true;
            
            // Store the tree data for the FileTree component to use
            fileTree.value = response.data.data;
            
            // If we have a reference to the FileTree component, refresh it
            // but DO NOT tell it to generate a new tree, since we just did that
            if (fileTreeRef.value) {
                // Just refresh the UI - don't trigger another API call
                fileTreeRef.value.loadFileTree(false);
            }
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
        
        // Clear status message after 5 seconds
        setTimeout(() => {
            statusMessage.value = '';
        }, 5000);
    }
};

// Watch for changes to the selected project
watch(() => value.value, async (newVal, oldVal) => {
    if (newVal && newVal !== oldVal) {
        console.log('Working project changed:', newVal);
        isProjectInitialized.value = true;
        
        // When project changes, reset the selected file path
        selectedFilePath.value = '';
        
        // If we have a reference to the FileTree component, load its data
        if (fileTreeRef.value) {
            // Wait a moment to ensure the project is registered in the database
            setTimeout(() => {
                if (fileTreeRef.value) {
                    fileTreeRef.value.loadFileTree(false);
                }
            }, 500);
        }
    }
}, { immediate: true });

// When the component is mounted, check if we already have a project selected
onMounted(async () => {
    // If we already have a selected project from the store
    if (value.value) {
        isProjectInitialized.value = true;
        console.log('Initial project from store:', value.value);
    }
});

// Handle node click from file tree
const handleNodeClick = (node: FileTreeNode) => {
    // Set the selected file path when a node is clicked
    selectedFilePath.value = node.path;
    console.log('Selected node:', node);
};

// Handle reference updates
const handleReferenceUpdate = (reference: FileReference) => {
    statusMessage.value = `Reference for "${reference.name}" updated successfully`;
    statusSuccess.value = true;
    
    // Clear status message after 3 seconds
    setTimeout(() => {
        statusMessage.value = '';
    }, 3000);
};

// Dynamic script loading for development only
if (import.meta.env.DEV) {
  const script = document.createElement('script');
  script.src = '/forceReload.js';
  document.head.appendChild(script);
}

</script>

<template>
    <Head title="File Folder Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="grid grid-cols-6 grid-rows-auto gap-2 p-2">
							<div class="relative col-span-2 row-span-2 aspect-video overflow-hidden rounded-xl border border-primary">
                <WorkingProject />
              </div>
							<div class="relative col-span-2 row-span-2 aspect-video overflow-hidden rounded-xl border border-primary flex flex-col p-4">
                <!-- File Tree Generation Card -->
                <h3 class="text-lg font-semibold mb-4">File Tree Generator</h3>
                
                <div class="flex flex-col items-center justify-center flex-grow">
                    <!-- Button to generate file tree -->
                    <button 
                        @click="generateFileTree" 
                        class="bg-primary hover:bg-primary-dark text-white font-bold py-2 px-4 rounded-lg shadow transition-colors"
                        :disabled="isGenerating || !value"
                    >
                        <span v-if="isGenerating" class="inline-block mr-2">
                            <font-awesome-icon icon="spinner" class="fa-spin" />
                        </span>
                        Generate Full File Tree
                    </button>
                    
                    <p class="mt-4 text-sm">
                        <span v-if="value">For project: <strong>{{ value }}</strong></span>
                        <span v-else class="text-gray-500">Please select a project first</span>
                    </p>
                    
                    <!-- Status message -->
                    <div v-if="statusMessage" :class="['mt-4 p-2 rounded text-sm w-full text-center', statusSuccess ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700']">
                        {{ statusMessage }}
                    </div>
                </div>
                
                <div class="text-xs text-gray-500 mt-4">
                    <p>This will scan all files and folders in your project and create a file tree structure.</p>
                </div>
              </div>
							<div class="relative col-span-2 row-span-2 aspect-video overflow-hidden rounded-xl border border-primary p-4">
                <FileTreeInformation 
                  :selected-file-path="selectedFilePath"
                  :project-name="value"
                />
              </div>
              <!-- New row with file tree and references -->
              <div class="col-span-6 grid grid-cols-2 gap-2" style="height: 75vh;">
                <!-- File Tree Component -->
                <div class="relative rounded-xl border border-secondary overflow-hidden flex flex-col">
                  <FileTree 
                    v-if="value" 
                    :project-name="value"
                    ref="fileTreeRef"
                    @node-clicked="handleNodeClick"
                    class="h-full overflow-auto"
                  />
                  <div v-else class="flex items-center justify-center h-full bg-gray-50 text-gray-400 p-4">
                    <p>Select a project to view its file structure</p>
                  </div>
                </div>
                <!-- File References Component -->
                <div class="relative rounded-xl border border-secondary flex flex-col overflow-hidden">
                  <FileFolderReferencesCRUD 
                    :file-path="selectedFilePath"
                    @reference-updated="handleReferenceUpdate"
                    class="h-full overflow-auto"
                  />
                </div>
              </div>
            </div>
        </div>
    </AppLayout>
</template> 
