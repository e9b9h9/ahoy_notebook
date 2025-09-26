<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import WorkingProject from '@/features/working-project/WorkingProject.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import FileTree from '@/features/file-tree/FileTree.vue';
import FileTreeInformation from '@/features/file-tree-information/FileTreeInformation.vue';
import ProgressActions from '@/features/progress-logger/ProgressActions.vue';
import { ref, watch } from 'vue';
import { value } from '@/features/working-project/workingproject.select.util.js';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Progress Logger',
        href: '/progress-logger',
    },
];

// Add state variables to track project and file path
const selectedFilePath = ref('');

// Dynamic script loading for development only
if (import.meta.env.DEV) {
  const script = document.createElement('script');
  script.src = '/forceReload.js';
  document.head.appendChild(script);
}

</script>

<template>
    <Head title="Progress Logger" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="grid grid-cols-6 grid-rows-auto gap-2 p-2">
							<div class="relative col-span-2 row-span-2 aspect-video overflow-hidden rounded-xl border border-primary">
                <WorkingProject />
              </div>
							<div class="relative col-span-2 row-span-2 aspect-video overflow-hidden rounded-xl border border-primary p-2"><!-- FileTreeInformation component -->
                <FileTreeInformation 
                  :selected-file-path="selectedFilePath"
                  :project-name="value"
                /></div>
							<div class="relative col-span-2 row-span-2 aspect-video overflow-hidden rounded-xl border border-primary">
                <!-- Progress Actions Component -->
                <ProgressActions :project-name="value" />
              </div>
              <!-- New row with two columns -->
                
							<div class="relative col-span-3 row-span-2 aspect-video rounded-xl border border-secondary flex flex-col h-full">
								
							</div>
							<div class="relative col-span-3 row-span-2 aspect-video overflow-hidden rounded-xl border border-secondary"></div>
         
            </div>
        </div>
    </AppLayout>
</template> 
