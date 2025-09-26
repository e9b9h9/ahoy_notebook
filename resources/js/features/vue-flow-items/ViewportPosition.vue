<script setup lang="ts">
import { ViewportTransform } from '@vue-flow/core';
import { useVueFlow } from '@vue-flow/core';
import { ref, onMounted, onUnmounted } from 'vue';

interface Props {
  viewport?: ViewportTransform;
}

const props = withDefaults(defineProps<Props>(), {
  viewport: () => ({ x: 0, y: 0, zoom: 1 })
});

// Get Vue Flow instance to use additional methods
const { onViewportChange } = useVueFlow();

// Local viewport state
const localViewport = ref<ViewportTransform>(props.viewport);

// Track viewport changes (position and zoom)
const handleViewportChange = (params: any) => {
  localViewport.value = { 
    x: params.x,
    y: params.y,
    zoom: params.zoom 
  };
};

// Set up event listeners
onMounted(() => {
  onViewportChange(handleViewportChange);
});

// Clean up event listeners
onUnmounted(() => {
  // Vue Flow handles cleanup internally
});
</script>

<template>
  <p class="text-xs text-gray-500">
    Position: x: {{ Math.round(localViewport.x) }}, y: {{ Math.round(localViewport.y) }} | 
    Zoom: {{ (localViewport.zoom * 100).toFixed(0) }}%
  </p>
</template> 