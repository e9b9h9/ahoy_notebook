<script setup lang="ts">
import FolderPathComponent from '@/components/FolderPath.vue';

const props = defineProps<{
  projectName: string;
  buttonText?: string;
  buttonClass?: string;
  disabled?: boolean;
}>();
</script>

<template>
  <FolderPathComponent />
</template> 