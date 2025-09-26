<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { value } from '@/features/working-project/workingproject.select.util.js';
import WorkingProject from '@/features/working-project/WorkingProject.vue';
import FileTreeGenerationCard from '@/features/file-tree/FileTreeGenerationCard.vue';
import FileTree from '@/features/file-tree/FileTree.vue';
import { ref } from 'vue';

// Define type for the FileTree component instance
interface FileTreeInstance {
  loadFileTree: (forceGenerate?: boolean) => Promise<void>;
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'File Tree Explorer',
        href: '/filetree-explorer',
    },
];

const statusMessage = ref('');
const statusSuccess = ref(true);
const fileTree = ref([]);
const fileTreeRef = ref<FileTreeInstance | null>(null);
const selectedFileTreeId = ref<number | null>(null);
const fileReference = ref<any>(null);

// Event handler when a file tree is generated
const handleFileTreeGenerated = (data: any) => {
  // Only update if the file tree component is available
  if (fileTreeRef.value) {
    fileTreeRef.value.loadFileTree(false);
  }
};

// Event handler when a file tree is selected from the list
const handleFileTreeSelected = (data: any) => {
  selectedFileTreeId.value = data.id;
  fileTree.value = data.data;
  
  // Clear any previous file reference
  fileReference.value = null;
};

// Event handler when a node is clicked in the file tree
const handleNodeClicked = (node: any) => {
  console.log('Node clicked:', node);
};

// Event handler when a file reference is updated
const handleReferenceUpdated = (reference: any) => {
  fileReference.value = reference;
  
  // Show a status message
  statusMessage.value = `Updated reference for: ${reference.name}`;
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
    <Head title="File Tree Explorer" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="grid grid-cols-6 grid-rows-auto gap-2 p-2">
                <!-- Working Project Selector -->
                <div class="relative col-span-2 row-span-2 aspect-video overflow-hidden rounded-xl border border-primary">
                    <WorkingProject />
                </div>
                
                <!-- File Tree Generation Card -->
                <div class="relative col-span-2 row-span-2 aspect-video overflow-hidden rounded-xl border border-primary">
                    <FileTreeGenerationCard 
                        :selected-project="value"
                        @file-tree-generated="handleFileTreeGenerated"
                        @file-tree-selected="handleFileTreeSelected"
                    />
                </div>
                
                <!-- Status & Info Card -->
                <div class="relative col-span-2 row-span-2 aspect-video overflow-hidden rounded-xl border border-primary">
                    <div class="p-4 h-full flex flex-col">
                        <h3 class="text-lg font-semibold mb-3">Project Information</h3>
                        
                        <!-- Project Info -->
                        <div v-if="value" class="text-sm">
                            <p><span class="font-medium">Current Project:</span> {{ value }}</p>
                            <p v-if="selectedFileTreeId" class="mt-2">
                                <span class="font-medium">Selected File Tree ID:</span> {{ selectedFileTreeId }}
                            </p>
                        </div>
                        <div v-else class="text-gray-500">
                            <p>Please select a project first</p>
                        </div>
                        
                        <!-- File Reference Info (if any) -->
                        <div v-if="fileReference" class="mt-4 p-3 bg-gray-100 rounded text-sm">
                            <h4 class="font-medium mb-1">Selected File Reference:</h4>
                            <p><span class="font-medium">Name:</span> {{ fileReference.name }}</p>
                            <p><span class="font-medium">Path:</span> {{ fileReference.path }}</p>
                            <p><span class="font-medium">Status:</span> 
                                <span :class="fileReference.editing ? 'text-orange-600' : 'text-green-600'">
                                    {{ fileReference.editing ? 'Currently Editing' : 'Not Being Edited' }}
                                </span>
                            </p>
                            <p v-if="fileReference.description" class="mt-2">
                                <span class="font-medium">Description:</span><br>
                                {{ fileReference.description }}
                            </p>
                        </div>
                        
                        <!-- Status message -->
                        <div v-if="statusMessage" :class="['mt-auto p-2 rounded text-sm', statusSuccess ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700']">
                            {{ statusMessage }}
                        </div>
                    </div>
                </div>
                
                <!-- File Tree Viewer -->
                <div class="relative col-span-6 row-span-3 overflow-hidden rounded-xl border border-secondary">
                    <FileTree 
                        :projectName="value"
                        :explicitFileTree="fileTree"
                        ref="fileTreeRef"
                        @node-clicked="handleNodeClicked"
                        @reference-updated="handleReferenceUpdated"
                    />
                </div>
            </div>
        </div>
    </AppLayout>
</template> 
