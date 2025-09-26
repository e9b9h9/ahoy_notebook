<script setup lang="ts">
import CodelineEditorLayout from '@/features/codeline-editor/CodelineEditorLayout.vue';
import CodelineEditorToolbar from '@/features/codeline-editor/CodelineEditorToolbar.vue';
import CodelineEditorInformationPanel from '@/features/codeline-editor/CodelineEditorInformationPanel.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { value as selectedProject } from '@/features/working-project/workingproject.select.util.js';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Codeline Editor',
        href: '/codeline-editor',
    },
];

// Loading state
const loading = ref<boolean>(false);

// Notification state
const notification = ref<{
  show: boolean;
  message: string;
  type: 'success' | 'error' | 'info';
}>({
  show: false,
  message: '',
  type: 'info'
});

// Show a notification
const showNotification = (message: string, type: 'success' | 'error' | 'info' = 'info') => {
  notification.value = {
    show: true,
    message,
    type
  };
  
  // Auto-hide after 5 seconds
  setTimeout(() => {
    notification.value.show = false;
  }, 5000);
};

// Refresh function - placeholder for actual implementation
const refreshData = async () => {
  loading.value = true;
  try {
    // Implement your data fetching logic here
    console.log('Refreshing codeline data...');
    // Simulate an API call
    await new Promise(resolve => setTimeout(resolve, 1000));
  } catch (error) {
    console.error('Error refreshing data:', error);
  } finally {
    loading.value = false;
  }
};

// Handle file upload success from the information panel
const handleFileUploaded = (response: any) => {
  console.log('File uploaded successfully:', response);
  
  // Show success notification
  if (response.data?.uploaded_files?.length) {
    const fileCount = response.data.uploaded_files.length;
    const fileNames = response.data.uploaded_files.map((f: any) => f.original_name).join(', ');
    
    const message = fileCount === 1
      ? `File "${fileNames}" uploaded successfully`
      : `${fileCount} files uploaded successfully`;
      
    showNotification(message, 'success');
  } else {
    showNotification('Files uploaded successfully', 'success');
  }
  
  // Refresh data or update UI as needed
  refreshData();
};

// Handle project selection
const handleProjectSelected = (projectName: string) => {
  console.log('Project selected:', projectName);
  
  // Show notification
  showNotification(`Project "${projectName}" selected`, 'info');
  
  // You could load project-specific data here
};

// Dynamic script loading for development only
if (import.meta.env.DEV) {
  const script = document.createElement('script');
  script.src = '/forceReload.js';
  document.head.appendChild(script);
}
</script>

<template>
    <Head title="Codeline Editor" />
    <CodelineEditorLayout :breadcrumbs="breadcrumbs">
        <!-- Toolbar section -->
        <template #toolbar>
            <div class="flex gap-2 items-center justify-between w-full">
                <div class="flex gap-2">
                    <!-- Main toolbar -->
                    <CodelineEditorToolbar
                      :loading="loading"
                      @refresh="refreshData"
                    />
                </div>
                
                <!-- Show selected project in toolbar if available -->
                <div v-if="selectedProject" class="text-sm text-gray-600">
                  Project: <span class="font-semibold">{{ selectedProject }}</span>
                </div>
            </div>
        </template>

        <!-- Main content -->
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="flex items-center justify-center h-full">
                <div class="text-center">
                    <h1 class="text-2xl font-bold mb-2">Codeline Editor</h1>
                    <p class="text-gray-600 mb-4">Select "Upload" in the right panel to upload files</p>
                </div>
            </div>
            <!-- Notification -->
            <div 
                v-if="notification.show"
                class="fixed bottom-4 right-4 max-w-md p-4 rounded-lg shadow-lg transition-opacity duration-300"
                :class="{
                    'bg-green-100 text-green-800 border border-green-200': notification.type === 'success',
                    'bg-red-100 text-red-800 border border-red-200': notification.type === 'error',
                    'bg-blue-100 text-blue-800 border border-blue-200': notification.type === 'info'
                }"
            >
                <div class="flex items-center">
                    <div v-if="notification.type === 'success'" class="mr-2">✅</div>
                    <div v-else-if="notification.type === 'error'" class="mr-2">❌</div>
                    <div v-else class="mr-2">ℹ️</div>
                    <div>{{ notification.message }}</div>
                </div>
            </div>
        </div>
        
        <!-- Right sidebar content -->
        <template #right-sidebar>
            <CodelineEditorInformationPanel 
                @clear="() => {}" 
                @file-uploaded="handleFileUploaded"
                @project-selected="handleProjectSelected"
            />
        </template>
    </CodelineEditorLayout>
</template> 
