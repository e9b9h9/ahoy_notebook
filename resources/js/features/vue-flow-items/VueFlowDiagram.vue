<script setup lang="ts">
import BaseVueFlow from '@/features/vue-flow-items/BaseVueFlow.vue';
import ShowLoadingState from '@/features/vue-flow-items/ShowLoadingState.vue';
import ShowErrorMessage from '@/features/vue-flow-items/ShowErrorMessage.vue';
import type { Node, Edge } from '@vue-flow/core';

/**
 * Props for the VueFlowDiagram component
 */
interface Props {
  nodes: Node[];
  edges: Edge[];
  loading?: boolean;
  loadingMessage?: string;
  error?: string | null;
  errorTitle?: string;
  errorSuggestion?: string;
  touchOptions?: any;
}

const props = withDefaults(defineProps<Props>(), {
  loading: false,
  loadingMessage: 'Loading...',
  error: null,
  errorTitle: 'Error',
  errorSuggestion: 'Please try again or contact support if the problem persists.',
  touchOptions: () => ({
    disabled: true,
    delay: 0,
    delayTouchStart: 25,
    keyboardGate: () => true,
    mouseGate: () => true
  })
});

/**
 * Emits for the VueFlowDiagram component
 */
const emit = defineEmits<{
  (e: 'node-mousedown', nodeProps: any): void;
}>();
</script>

<template>
  <!-- Show loading state -->
  <ShowLoadingState 
    v-if="loading" 
    :message="loadingMessage" 
  />
  
  <!-- Show error message if there's an error -->
  <ShowErrorMessage 
    v-else-if="error" 
    :title="errorTitle"
    :message="error"
    :suggestion="errorSuggestion"
  />
  
  <!-- Base Vue Flow component -->
  <BaseVueFlow
    v-else
    :nodes="nodes"
    :edges="edges"
    :touchOptions="touchOptions"
    @node-mousedown="(eventData) => { 
      console.log('VueFlowDiagram received node-mousedown type:', typeof eventData); 
      console.log('VueFlowDiagram received node-mousedown keys:', {
        hasEvent: !!eventData.event,
        hasCustomEvent: !!eventData.customEvent,
        ctrlKey: eventData.event?.ctrlKey || eventData.customEvent?.ctrlKey || false,
        metaKey: eventData.event?.metaKey || eventData.customEvent?.metaKey || false
      });
      
      // Ensure we're passing the complete event structure
      emit('node-mousedown', eventData); 
    }"
  >
    <!-- Pass through slots to BaseVueFlow -->
    <slot></slot>
  </BaseVueFlow>
</template> 