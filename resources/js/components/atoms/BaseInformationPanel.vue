<script setup lang="ts">
interface Tab {
  id: string;
  label: string;
}

interface Props {
  title?: string;
  tabs?: Tab[];
  activeTab?: string;
  showBorder?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  title: '',
  tabs: () => [],
  activeTab: '',
  showBorder: true
});

// Emit events for tab changes
const emit = defineEmits<{
  (e: 'tab-change', tabId: string): void;
}>();

// Handle tab click
const handleTabClick = (tabId: string) => {
  emit('tab-change', tabId);
};
</script>

<template>
  <div :class="{'border-b border-sidebar-border': showBorder}">
    <!-- Title section - only shown if title is provided -->
    <h3 v-if="title" class="font-semibold text-lg px-4 pt-3 pb-1">{{ title }}</h3>
    
    <!-- Tabs section -->
    <div class="flex">
      <button
        v-for="tab in tabs"
        :key="tab.id"
        @click="handleTabClick(tab.id)"
        class="px-4 py-3 text-sm border-b-2 transition-colors"
        :class="[
          activeTab === tab.id 
            ? 'border-primary text-primary font-medium' 
            : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
        ]"
      >
        {{ tab.label }}
      </button>
    </div>
  </div>
</template>

<style scoped>
/* Add any additional styling you might need for the tabs */
</style> 