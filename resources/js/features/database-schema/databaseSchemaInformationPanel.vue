<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { useDatabaseSchemaInformationPanel, type TableInfo } from './useDatabaseSchemaInformationPanel';
import TableDetails from './DatabaseSchemaTableDetails.vue';
import TableMetadata from './DatabaseSchemaMetadata.vue';
import DatabaseSchemaLayouts from './DatabaseSchemaLayouts.vue';
import { usePageLayoutStore } from '../../stores/pageLayoutStore';
import { useDiagramLayoutStore } from '../../stores/diagramLayoutStore';

// Props - Updated to accept an array of TableInfo objects
const props = defineProps<{
  table: TableInfo[] | null;
}>();

// Store for managing active tab and other page layout settings
const pageLayoutStore = usePageLayoutStore();
// Store for managing layouts
const layoutStore = useDiagramLayoutStore();

// Tab management
const tabs = [
  { id: 'details', label: 'Table Details' },
  { id: 'metadata', label: 'Metadata' },
  { id: 'layouts', label: 'Layouts' }
];

// Compute active tab from the page layout store
const activeTab = computed({
  get: () => pageLayoutStore.settings.activeTab,
  set: (value) => {
    pageLayoutStore.setActiveTab(value);
    saveLayout();
  }
});

// Add computed property for available layouts filtered by layout_type
const availableLayouts = computed(() => {
  return layoutStore.availableLayouts.filter(
    (layout) => layout.layout_type === 'default_table_node_layout' || 
               layout.layout_type === 'table_node_layout'
  );
});

// Events for parent component
const emit = defineEmits(['clear', 'refresh']);

// Save the layout settings when the component mounts or the active tab changes
const saveLayout = () => {
  console.log('Saving current layout from information panel...');
  pageLayoutStore.savePageLayout('database-schema');
};

// Initialize and save layout on mount
onMounted(async () => {
  // Initialize layouts to ensure required layouts exist
  await layoutStore.initializeLayouts('DatabaseSchema');
  
  // Ensure layouts are loaded first
  await layoutStore.fetchAvailableLayouts('DatabaseSchema');
  
  // Then load page layout
  await pageLayoutStore.loadPageLayout('DatabaseSchema');
  
  // Save settings
  saveLayout();
});

// Clear selected items
function clearSelection() {
  emit('clear');
}

// Watch for table changes to adjust UI if needed
watch(
  () => props.table,
  () => {
    // Handle any needed UI adjustments when the selected table changes
  }
);

// Function to handle schema refresh request
const handleRefreshSchema = () => {
  console.log('Information panel received refresh-schema event, emitting refresh to parent');
  emit('refresh');
};
</script>

<template>
  <div class="information-panel">
    <!-- Panel Header with Close Button -->
    <div class="header">
      <div class="tabs">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          class="tab-button"
          :class="{ active: activeTab === tab.id }"
          @click="activeTab = tab.id"
        >
          {{ tab.label }}
        </button>
      </div>
      <button class="close-button" @click="clearSelection">×</button>
    </div>

    <!-- Panel Content -->
    <div class="panel-content">
      <!-- Show different content based on active tab -->
      <div v-if="activeTab === 'details'" class="tab-content">
        <TableDetails v-if="table" :tableInfo="table" @clear-selection="clearSelection" />
        <div v-else class="empty-state">Select a table to view details</div>
      </div>

      <div v-else-if="activeTab === 'metadata'" class="tab-content">
        <TableMetadata v-if="table" :tableInfo="table" @refresh-schema="handleRefreshSchema" />
        <div v-else class="empty-state">Select a table to view metadata</div>
      </div>

      <div v-else-if="activeTab === 'layouts'" class="tab-content">
        <DatabaseSchemaLayouts />
      </div>
    </div>
  </div>
</template>

<style scoped>
.information-panel {
  display: flex;
  flex-direction: column;
  height: 100%;
  background-color: white;
  box-shadow: -2px 0 5px rgba(0, 0, 0, 0.1);
}

.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.5rem 1rem;
  border-bottom: 1px solid #e0e0e0;
}

.tabs {
  display: flex;
  gap: 0.5rem;
}

.tab-button {
  background: none;
  border: none;
  padding: 0.5rem 1rem;
  cursor: pointer;
  border-radius: 4px;
}

.tab-button.active {
  background-color: #f0f0f0;
  font-weight: bold;
}

.close-button {
  background: none;
  border: none;
  font-size: 1.5rem;
  cursor: pointer;
  padding: 0.25rem 0.5rem;
  margin-left: 0.5rem;
}

.panel-content {
  flex: 1;
  overflow: auto;
  padding: 1rem;
}

.tab-content {
  height: 100%;
}

.empty-state {
  display: flex;
  align-items: center;
  justify-content: center;
  height: 100%;
  color: #666;
  font-style: italic;
}
</style> 