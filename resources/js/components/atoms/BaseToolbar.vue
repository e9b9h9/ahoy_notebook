<script setup lang="ts">
import { computed } from 'vue';

interface Props {
  showDivider?: boolean;
  align?: 'left' | 'right' | 'between';
}

const props = withDefaults(defineProps<Props>(), {
  showDivider: false,
  align: 'between',
});

const toolbarClasses = computed(() => {
  const baseClasses = 'flex gap-2 items-center w-full';
  const alignClasses = {
    left: 'justify-start',
    right: 'justify-end',
    between: 'justify-between',
  };
  
  return `${baseClasses} ${alignClasses[props.align]}`;
});
</script>

<template>
  <div :class="toolbarClasses">
    <div class="flex gap-2">
      <slot name="left" />
    </div>
    
    <div v-if="showDivider" class="h-full border-r border-gray-300"></div>
    
    <div class="flex gap-2">
      <slot name="right" />
    </div>
  </div>
</template> 