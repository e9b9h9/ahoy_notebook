<script setup lang="ts">
import BaseToolbar from '@/components/atoms/BaseToolbar.vue';
import BaseButton from '@/components/atoms/BaseButton.vue';
import { ref } from 'vue';

// Component props
interface Props {
  loading?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  loading: false
});

// Emit events to parent
const emit = defineEmits(['refresh']);

// Handle refresh action
const handleRefresh = () => {
  emit('refresh');
};
</script>

<template>
  <BaseToolbar show-divider>
    <template #left>
      <!-- Left side toolbar buttons -->
      <div class="flex items-center gap-2">
        <BaseButton
          variant="outline" 
          size="sm" 
          title="Refresh codeline data"
          @click="handleRefresh"
          :disabled="loading"
        >
          <span v-if="loading">Loading...</span>
          <span v-else>Refresh</span>
        </BaseButton>
        
        <!-- Additional toolbar buttons can be added here -->
      </div>
    </template>
    
    <template #right>
      <!-- Right side toolbar controls -->
      <div class="flex items-center gap-2">
        <!-- Right side controls can be added here -->
      </div>
    </template>
  </BaseToolbar>
</template>

<style scoped>
/* Any custom toolbar styles */
</style> 