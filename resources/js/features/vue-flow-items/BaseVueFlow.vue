<script setup lang="ts">
import { VueFlow } from '@vue-flow/core';
import type { Node, Edge, VueFlowStore } from '@vue-flow/core';
import { useVueFlow } from '@vue-flow/core';
import { onMounted, toRef, watch } from 'vue';

/**
 * Props for the BaseVueFlow component
 */
interface Props {
  nodes: Node[];
  edges: Edge[];
  touchOptions?: any;
}

const props = withDefaults(defineProps<Props>(), {
  touchOptions: () => ({
    disabled: true, // Disable the built-in touch handling
    delay: 0,
    delayTouchStart: 25,
    keyboardGate: () => true,
    mouseGate: () => true
  })
});

// Get Vue Flow store to access selection state
const { getNodes } = useVueFlow();

// Nodes reference to watch for selection changes
const nodesRef = toRef(props, 'nodes');

// Watch for selection changes in Vue Flow nodes
watch(getNodes, (nodes) => {
  console.log('Selection changed in Vue Flow:', 
    nodes.filter(n => n.selected).map(n => n.id)
  );
}, { deep: true });

/**
 * Emits for the BaseVueFlow component
 */
const emit = defineEmits<{
  (e: 'node-mousedown', nodeProps: any): void;
}>();

/**
 * Handle node mousedown event
 */
const handleNodeMouseDown = (event: any, node: any) => {
  console.log('BaseVueFlow node mousedown:', { event, node });
  console.log('Node selection state:', node.selected);
  
  // Create a comprehensive event object with mouse event details
  const eventData = {
    event: {
      // Extract useful properties from the mousedown event
      ctrlKey: event.ctrlKey,
      metaKey: event.metaKey,
      shiftKey: event.shiftKey,
      altKey: event.altKey,
      button: event.button,
      clientX: event.clientX,
      clientY: event.clientY,
      type: event.type
    },
    node
  };
  
  console.log('BaseVueFlow emitting node-mousedown with:', eventData);
  emit('node-mousedown', eventData);
};

// Add event handlers for touch events at the Vue Flow level
onMounted(() => {
  const container = document.querySelector('.vue-flow');
  if (container) {
    // Prevent default touch behavior to avoid clientX/clientY errors
    container.addEventListener('touchstart', (e) => {
      // Allow scrolling but prevent other touch behaviors
      if (e.touches.length === 1) {
        e.stopPropagation();
      }
    }, { passive: true });
    
    container.addEventListener('touchmove', (e) => {
      // Only prevent multi-touch gestures
      if (e.touches.length > 1) {
        e.preventDefault();
      }
    }, { passive: false });
    
    container.addEventListener('touchend', (e) => {
      e.stopPropagation();
    }, { passive: true });
  }
});
</script>

<template>
  <!-- Vue Flow diagram -->
  <VueFlow 
    class="flex-grow" 
    :nodes="nodes" 
    :edges="edges"
    :touchOptions="touchOptions"
    @nodeMouseDown="handleNodeMouseDown"
    multiSelectionKeyCode="Control"
    :defaultViewport="{ x: 0, y: 0, zoom: 1.0 }"
    :touchDevice="false"
  >
    <!-- Default slot for custom node types -->
    <slot></slot>
  </VueFlow>
</template> 