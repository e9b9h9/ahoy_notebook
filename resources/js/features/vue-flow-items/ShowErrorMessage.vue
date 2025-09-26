<script setup lang="ts">
interface Props {
  title?: string;
  message: string;
  suggestion?: string;
}

withDefaults(defineProps<Props>(), {
  title: 'Error',
  suggestion: 'Please try again or contact support if the problem persists.',
});
</script>

<template>
  <div class="flex items-center justify-center h-full">
    <div class="bg-red-50 border border-red-200 rounded-md p-6 max-w-lg text-center">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 text-red-400 mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
      </svg>
      <h3 class="text-lg font-medium text-red-800 mb-2">{{ title }}</h3>
      <p class="text-red-600">{{ message }}</p>
      <p class="mt-4 text-sm text-gray-600">{{ suggestion }}</p>
    </div>
  </div>
</template> 