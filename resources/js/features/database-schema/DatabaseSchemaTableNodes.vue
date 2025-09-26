<script setup lang="ts">
import { type NodeProps } from '@vue-flow/core';
import { computed, onMounted } from 'vue';

/**
 * Props for the DatabaseSchemaTableNodes component
 * Extends NodeProps from Vue Flow
 */
interface Props extends NodeProps {
  id: string;
  data: any;
  selected: boolean;
  dragging: boolean;
  resizing: boolean;
  hidden?: boolean; // Add hidden property (optional)
}

const props = defineProps<Props>();

// Compute classes for the node based on selection state
const nodeClasses = computed(() => {
  const base = "p-3 rounded-md shadow border cursor-pointer transition-colors";
  const selected = props.selected ? "bg-blue-50 border-blue-400 ring-2 ring-blue-300" : "bg-white border-gray-200 hover:border-primary";
  const visibility = props.hidden ? "opacity-50" : ""; // Add opacity for hidden nodes
  return `${base} ${selected} ${visibility}`;
});

// Determine if we should show the debug comments
const isDevMode = computed(() => {
  // Default to false (production)
  // In development environments, you can set this to true for debugging
  return false; 
});

// Check if a comment exists to display
const hasComment = computed(() => {
  return props.data?.comment && props.data.comment.trim() !== '';
});

/**
 * Emits the node-mousedown event to the parent component
 * This allows the parent to handle node selection
 */
const emit = defineEmits<{
  (e: 'node-mousedown', nodeProps: Props): void;
}>();

/**
 * Handle mousedown event on the table node
 * Emits the event to the parent component
 */
const handleMouseDown = (event: MouseEvent) => {
  event.stopPropagation(); // Prevent event bubbling
  console.log('Table node mousedown:', props);
  
  // Extract event keys
  const ctrlKey = event.ctrlKey;
  const metaKey = event.metaKey;
  const shiftKey = event.shiftKey;
  const altKey = event.altKey;
  
  console.log('MouseEvent keys:', { 
    ctrlKey, 
    metaKey,
    shiftKey,
    altKey
  });
  
  // Create a custom event object that includes both the node props and the event
  // This allows our parent components to access both the node data and the event keys
  const customEventData = {
    ...props,
    customEvent: {
      ctrlKey,
      metaKey,
      shiftKey,
      altKey
    }
  };
  
  emit('node-mousedown', customEventData);
};

// Handle touch separately to avoid coordinate errors
const handleTouchStart = (event: TouchEvent) => {
  event.stopPropagation(); // Prevent event bubbling
  
  // For touch events, we create a simpler event object without modifier keys
  const customEventData = {
    ...props,
    customEvent: {
      ctrlKey: false,
      metaKey: false,
      shiftKey: false,
      altKey: false
    }
  };
  
  emit('node-mousedown', customEventData);
};

// Disable default touch behavior to prevent issues with Vue Flow
onMounted(() => {
  const element = document.getElementById(`node-${props.id}`);
  if (element) {
    element.addEventListener('touchstart', (e) => {
      e.preventDefault();
    }, { passive: false });
  }
});
</script>

<template>
  <div 
    :id="`node-${id}`"
    :class="nodeClasses"
    @mousedown="handleMouseDown"
    @touchstart="handleTouchStart"
  >
    <!-- Table name with selection indicator -->
    <div class="flex justify-between items-center mb-2">
      <div class="font-bold text-primary">{{ data.label }}</div>
      <div class="flex items-center gap-1">
        <div v-if="hidden" class="text-gray-500 text-xs">(Hidden)</div>
        <div v-if="selected" class="bg-blue-400 rounded-full w-2 h-2"></div>
      </div>
    </div>
    
    <!-- Debug: Show comment if present (only in development) -->
    <div v-if="hasComment && isDevMode" class="mb-2 text-xs bg-yellow-50 p-1 border border-yellow-200 rounded">
      Comment: {{ data.comment }}
    </div>
    
    <!-- Table columns -->
    <div class="text-xs">
      <div v-for="column in data.columns" :key="column.name" class="mb-1">
        {{ column.name }}: <span class="text-gray-600">{{ column.type }}</span>
      </div>
    </div>
  </div>
</template> 