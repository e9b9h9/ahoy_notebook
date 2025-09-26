<script setup lang="ts">
import { ref } from 'vue';
import { type BreadcrumbItem } from '@/types';
import AppDualSidebarLayout from '@/layouts/app/AppDualSidebarLayout.vue';

interface Props {
  breadcrumbs: BreadcrumbItem[];
}

defineProps<Props>();
</script>

<template>
  <AppDualSidebarLayout :breadcrumbs="breadcrumbs">
    <!-- Toolbar slot -->
    <template #toolbar>
      <slot name="toolbar"></slot>
    </template>

    <!-- Main content slot -->
    <template #default>
      <slot></slot>
    </template>

    <!-- Right sidebar content -->
    <template #right-sidebar>
      <slot name="right-sidebar"></slot>
    </template>
  </AppDualSidebarLayout>
</template> 