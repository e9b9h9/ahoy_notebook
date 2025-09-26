<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import type { BreadcrumbItemType } from '@/types';
import { ref } from 'vue';
import Toast from 'primevue/toast';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
    rightSidebarContent?: any;
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

// Track right sidebar visibility
const isRightSidebarOpen = ref(true);

// Toggle right sidebar visibility
const toggleRightSidebar = () => {
    isRightSidebarOpen.value = !isRightSidebarOpen.value;
};
</script>

<template>
    <AppShell variant="sidebar">
        <!-- Toast Component for Notifications -->
        <Toast />
        
        <!-- Left Sidebar -->
        <AppSidebar />
        
        <!-- Main Content -->
        <div class="flex w-full h-full">
            <div class="flex-grow relative">
                <AppContent variant="sidebar">
                    <AppSidebarHeader :breadcrumbs="breadcrumbs">
                        <!-- Add a toggle button for the right sidebar -->
                        <button 
                            @click="toggleRightSidebar" 
                            class="ml-auto p-2 rounded-md hover:bg-gray-100 dark:hover:bg-gray-800"
                            title="Toggle Information Panel"
                        >
                            <svg 
                                xmlns="http://www.w3.org/2000/svg" 
                                class="h-5 w-5" 
                                fill="none" 
                                viewBox="0 0 24 24" 
                                stroke="currentColor"
                            >
                                <path 
                                    stroke-linecap="round" 
                                    stroke-linejoin="round" 
                                    stroke-width="2" 
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" 
                                />
                            </svg>
                        </button>
                    </AppSidebarHeader>
                    
                    <!-- Toolbar area under breadcrumbs -->
                    <div class="px-4 py-2 border-b border-sidebar-border/30 flex items-center gap-2 bg-sidebar-item/10">
                        <slot name="toolbar"></slot>
                    </div>
                    
                    <!-- Main slot content -->
                    <slot />
                </AppContent>
            </div>
            
            <!-- Right Sidebar -->
            <div> 
							<slot name="right-sidebar"></slot>
            </div>
        </div>
    </AppShell>
</template> 