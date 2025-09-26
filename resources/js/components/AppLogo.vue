<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { ref, onMounted, onUnmounted } from 'vue';
import axios from 'axios';

// Store the working folder name
const workingFolder = ref('Laravel Starter Kit');

// Event handler for working folder changes
const handleWorkingFolderChange = ((event: CustomEvent) => {
    if (event.detail && event.detail.folder) {
        workingFolder.value = event.detail.folder;
    }
}) as EventListener;

// Load the working folder from the settings
onMounted(async () => {
    try {
        const response = await axios.get('/api/get-working-folder');
        if (response.data.success && response.data.folder) {
            workingFolder.value = response.data.folder;
        }
    } catch (error) {
        console.error('Error loading working folder:', error);
    }
    
    // Listen for changes to the working folder
    document.addEventListener('working-folder-changed', handleWorkingFolderChange);
});

// Clean up event listener when component is unmounted
onUnmounted(() => {
    document.removeEventListener('working-folder-changed', handleWorkingFolderChange);
});
</script>

<template>
    <div class="flex aspect-square size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
        <AppLogoIcon class="size-5 fill-current text-white dark:text-black" />
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate font-semibold leading-none">{{ workingFolder }}</span>
    </div>
</template>
