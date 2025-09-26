<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Database Viewer',
        href: '/database-viewer',
    },
];



// Dynamic script loading for development only
if (import.meta.env.DEV) {
  const script = document.createElement('script');
  script.src = '/forceReload.js';
  document.head.appendChild(script);
}

</script>

<template>
    <Head title="Database Viewer" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="grid grid-cols-6 grid-rows-auto gap-2 p-2">
							<div class="relative col-span-2 row-span-2 aspect-video overflow-hidden rounded-xl border border-primary"></div>
							<div class="relative col-span-2 row-span-2 aspect-video overflow-hidden rounded-xl border border-primary"></div>
							<div class="relative col-span-2 row-span-2 aspect-video overflow-hidden rounded-xl border border-primary"></div>
						  <!-- New row  -->
						<div class="relative col-span-6 row-span-2 aspect-video overflow-hidden rounded-xl border border-secondary"></div>
					</div>
        	</div>
        
    </AppLayout>
</template> 
