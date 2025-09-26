<script setup lang="ts">
import { ref } from 'vue';
import { type BreadcrumbItem } from '@/types';
import AppDualSidebarLayout from '@/layouts/app/AppDualSidebarLayout.vue';
import DatabaseSchemaToolbar from '@/features/database-schema/DatabaseSchemaToolbar.vue';

interface Props {
  breadcrumbs: BreadcrumbItem[];
}

defineProps<Props>();
</script>

<template>
  <AppDualSidebarLayout>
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