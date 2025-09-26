<script setup lang="ts">
import { ref, onMounted, computed, watch } from 'vue';
import { useDiagramLayoutStore, type LayoutType } from '@/stores/diagramLayoutStore';
import { useVueFlow } from '@vue-flow/core';
import BaseButton from '@/components/atoms/BaseButton.vue';
import axios from 'axios';

// Props for layouts if provided from parent
interface Props {
  availableLayouts?: any[];
}

const props = defineProps<Props>();

// Page identifier - must match the one in DatabaseSchema.vue
const PAGE_ID = 'DatabaseSchema';

// Get the diagram layout store
const layoutStore = useDiagramLayoutStore();

// Get Vue Flow instance to access nodes
const { getNodes, setNodes, fitView } = useVueFlow();

// Local state
const isLoading = ref(false);
const error = ref<string | null>(null);
const newLayoutName = ref('New Layout');
const showNewLayoutInput = ref(false);

// Table visibility state
const tableVisibility = ref<Record<string, boolean>>({});

// Add state for layout being renamed
const editingLayoutId = ref<number | null>(null);
const editedLayoutName = ref('');

// Computed property to get all unique table names from nodes
const availableTables = computed(() => {
  const tables = getNodes.value.map(node => ({
    id: node.id,
    name: node.data.label,
    visible: !node.hidden
  }));
  
  // Initialize visibility state for any new tables
  tables.forEach(table => {
    if (tableVisibility.value[table.id] === undefined) {
      tableVisibility.value[table.id] = !table.visible;
    }
  });
  
  return tables.sort((a, b) => a.name.localeCompare(b.name));
});

// Active layout name
const activeLayoutName = computed(() => {
  return layoutStore.activeLayout.name;
});

// Active layout type
const activeLayoutType = computed(() => {
  return layoutStore.activeLayout.type;
});

// Filtered layouts - only include table node layouts, not page layouts
// Use props.availableLayouts if provided, otherwise compute from store
const computedAvailableLayouts = computed(() => {
  if (props.availableLayouts) {
    return props.availableLayouts;
  }
  
  // Filter layouts to only include those with layout_type default_table_node_layout or table_node_layout
  return layoutStore.availableLayouts.filter(layout => 
    layout.layout_type === 'default_table_node_layout' || 
    layout.layout_type === 'table_node_layout'
  );
});

// Toggle visibility for a specific table
const toggleTableVisibility = (tableId: string) => {
  tableVisibility.value[tableId] = !tableVisibility.value[tableId];
  
  // Update the nodes in the Vue Flow instance
  const updatedNodes = getNodes.value.map(node => {
    if (node.id === tableId) {
      return {
        ...node,
        hidden: !tableVisibility.value[tableId]
      };
    }
    return node;
  });
  
  setNodes(updatedNodes);
  
  // Mark layout as having pending changes
  layoutStore.setHasPendingChanges();
};

// Show all tables
const showAllTables = () => {
  // Set all tables to visible
  const allTableIds = availableTables.value.map(table => table.id);
  allTableIds.forEach(id => {
    tableVisibility.value[id] = true;
  });
  
  // Update the nodes in the Vue Flow instance
  const updatedNodes = getNodes.value.map(node => ({
    ...node,
    hidden: false
  }));
  
  setNodes(updatedNodes);
  
  // Mark layout as having pending changes
  layoutStore.setHasPendingChanges();
};

// Hide all tables
const hideAllTables = () => {
  // Set all tables to hidden
  const allTableIds = availableTables.value.map(table => table.id);
  allTableIds.forEach(id => {
    tableVisibility.value[id] = false;
  });
  
  // Update the nodes in the Vue Flow instance
  const updatedNodes = getNodes.value.map(node => ({
    ...node,
    hidden: true
  }));
  
  setNodes(updatedNodes);
  
  // Mark layout as having pending changes
  layoutStore.setHasPendingChanges();
};

// Load layouts when component mounts
onMounted(async () => {
  loadLayouts();
});

// Watch for active layout changes
watch(() => layoutStore.activeLayout, () => {
  // Update local table visibility state from nodes
  getNodes.value.forEach(node => {
    tableVisibility.value[node.id] = !node.hidden;
  });
}, { deep: true });

// Load available layouts
const loadLayouts = async () => {
  isLoading.value = true;
  error.value = null;
  
  try {
    await layoutStore.fetchAvailableLayouts(PAGE_ID);
  } catch (err) {
    console.error('Error loading layouts:', err);
    error.value = 'Failed to load layouts';
  } finally {
    isLoading.value = false;
  }
};

// Toggle new layout input
const toggleNewLayoutInput = () => {
  showNewLayoutInput.value = !showNewLayoutInput.value;
  
  if (showNewLayoutInput.value) {
    // Focus the input field
    setTimeout(() => {
      const input = document.getElementById('new-layout-input');
      if (input) input.focus();
    }, 100);
  }
};

// Selected layout type when creating a new layout
const newLayoutType = ref<LayoutType>('table_node_layout');

// Create a new layout
const createNewLayout = async () => {
  if (!newLayoutName.value.trim()) {
    return;
  }
  
  error.value = null;
  isLoading.value = true;
  
  try {
    await layoutStore.createNewLayout(
      PAGE_ID, 
      newLayoutName.value,
      newLayoutType.value,
      getNodes.value,
      []
    );
    
    // Reset form
    newLayoutName.value = 'New Layout';
    showNewLayoutInput.value = false;
    
    // Refresh layouts list
    await loadLayouts();
  } catch (err) {
    console.error('Error creating layout:', err);
    error.value = 'Failed to create new layout';
  } finally {
    isLoading.value = false;
  }
};

// Load a layout
const loadLayout = async (layoutName: string, layoutType: LayoutType) => {
  error.value = null;
  isLoading.value = true;
  
  try {
    console.log(`Loading layout: ${layoutName} (${layoutType})`);
    
    const layout = await layoutStore.loadLayout(PAGE_ID, layoutName);
    
    if (layout && layout.nodes) {
      // Apply the layout to get updated nodes with positions and visibility
      const result = layoutStore.applyLayout(PAGE_ID, getNodes.value, []);
      
      // Important: Update the Vue Flow nodes with the processed nodes
      setNodes(result.nodes);
      
      // Update the local visibility state based on loaded layout
      getNodes.value.forEach(node => {
        tableVisibility.value[node.id] = !node.hidden;
      });
      
      // Fit view to show all visible nodes
      setTimeout(() => {
        fitView({ padding: 0.2 });
      }, 100);
    }
  } catch (err) {
    console.error('Error loading layout:', err);
    error.value = 'Failed to load layout';
  } finally {
    isLoading.value = false;
  }
};

// Delete a layout
const deleteLayout = async (layoutId: number) => {
  if (!confirm('Are you sure you want to delete this layout?')) {
    return;
  }
  
  error.value = null;
  isLoading.value = true;
  
  try {
    const result = await layoutStore.deleteLayout(layoutId, PAGE_ID);
    
    if (result) {
      // If the deleted layout was active, switch to default
      const deletedLayout = computedAvailableLayouts.value.find(l => l.id === layoutId);
      if (deletedLayout && deletedLayout.name === layoutStore.activeLayout.name) {
        await loadLayout('Default', 'default_table_node_layout');
      }
    }
  } catch (err) {
    console.error('Error deleting layout:', err);
    error.value = 'Failed to delete layout';
  } finally {
    isLoading.value = false;
  }
};

// Save the current layout
const saveCurrentLayout = async () => {
  error.value = null;
  isLoading.value = true;
  
  try {
    // Get the current layout type to maintain it
    const currentType = layoutStore.activeLayout.type;
    
    // Create a new layout or update existing with the same type
    await layoutStore.createNewLayout(
      PAGE_ID,
      layoutStore.activeLayout.name,
      currentType,
      getNodes.value,
      []
    );
    
    // Show success notification
    console.log('Layout saved successfully');
  } catch (err) {
    console.error('Error saving layout:', err);
    error.value = 'Failed to save layout';
  } finally {
    isLoading.value = false;
  }
};

// Get layout type label for display
const getLayoutTypeLabel = (type: LayoutType): string => {
  switch (type) {
    case 'default_table_node_layout':
      return 'Default Table Layout';
    case 'table_node_layout':
      return 'Table Layout';
    case 'page_layout':
      return 'Page Layout';
    default:
      return 'Unknown Layout Type';
  }
};

// Get layout type from name
const getDefaultLayoutType = (name: string): LayoutType => {
  return name === 'Default' ? 'default_table_node_layout' : 'table_node_layout';
};

// Start renaming a layout
const startRenameLayout = (layout: any) => {
  editingLayoutId.value = layout.id;
  editedLayoutName.value = layout.name;
  
  // Focus the input field
  setTimeout(() => {
    const input = document.getElementById(`layout-rename-${layout.id}`);
    if (input) input.focus();
  }, 100);
};

// Cancel renaming
const cancelRenameLayout = () => {
  editingLayoutId.value = null;
  editedLayoutName.value = '';
};

// Rename layout
const renameLayout = async (layoutId: number) => {
  if (!editedLayoutName.value.trim() || editedLayoutName.value === 'Default') {
    error.value = 'Layout name cannot be empty or "Default"';
    return;
  }
  
  isLoading.value = true;
  error.value = null;
  
  try {
    // Find the layout being renamed
    const layout = computedAvailableLayouts.value.find(l => l.id === layoutId);
    if (!layout) {
      throw new Error('Layout not found');
    }
    
    // Check if a layout with the new name already exists
    const nameExists = computedAvailableLayouts.value.some(
      l => l.name === editedLayoutName.value && l.id !== layoutId
    );
    
    if (nameExists) {
      error.value = `A layout named "${editedLayoutName.value}" already exists`;
      return;
    }
    
    // Get current nodes and layout data
    const currentLayout = await layoutStore.loadLayout(PAGE_ID, layout.name);
    if (!currentLayout) {
      throw new Error('Could not load current layout data');
    }
    
    // Create a new layout with the same data but different name
    await layoutStore.createNewLayout(
      PAGE_ID,
      editedLayoutName.value,
      layout.layout_type,
      getNodes.value,
      currentLayout.edges || []
    );
    
    // Delete the old layout
    await layoutStore.deleteLayout(layoutId, PAGE_ID);
    
    // Refresh layouts list
    await loadLayouts();
    
    // Reset the editing state
    cancelRenameLayout();
    
  } catch (err) {
    console.error('Error renaming layout:', err);
    error.value = 'Failed to rename layout';
  } finally {
    isLoading.value = false;
  }
};
</script>

<template>
  <div class="p-4 space-y-4">
    <!-- Header section with current layout info -->
    <div class="flex justify-between items-center">
      <div>
        <h3 class="text-lg font-semibold">Database Schema Layouts</h3>
        <p class="text-sm text-gray-500">
          Active: <span class="font-medium">{{ activeLayoutName }}</span>
          <span class="ml-1 px-1.5 py-0.5 text-xs rounded bg-gray-100">
            {{ getLayoutTypeLabel(activeLayoutType) }}
          </span>
        </p>
      </div>
      
      <div class="flex gap-2">
        <BaseButton
          variant="primary"
          size="sm"
          @click="saveCurrentLayout"
          :disabled="isLoading"
        >
          Save Layout
        </BaseButton>
        
        <BaseButton
          variant="outline"
          size="sm"
          @click="toggleNewLayoutInput"
          :disabled="isLoading"
        >
          {{ showNewLayoutInput ? 'Cancel' : 'New Layout' }}
        </BaseButton>
      </div>
    </div>
    
    <!-- Error message -->
    <div v-if="error" class="p-2 bg-red-50 border border-red-300 rounded text-red-700 text-sm">
      {{ error }}
    </div>
    
    <!-- Loading state -->
    <div v-if="isLoading" class="flex items-center justify-center p-4">
      <div class="animate-spin rounded-full h-6 w-6 border-b-2 border-primary"></div>
      <span class="ml-2 text-sm text-gray-600">Loading...</span>
    </div>
    
    <!-- Available layouts section -->
    <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
      <div class="flex justify-between items-center mb-3">
        <h4 class="font-medium">Available Layouts</h4>
        <BaseButton
          variant="outline"
          size="sm"
          @click="toggleNewLayoutInput"
        >
          <span>+ New Layout</span>
        </BaseButton>
      </div>
      
      <!-- Create new layout input -->
      <div v-if="showNewLayoutInput" class="mt-3 p-3 border border-gray-200 rounded-lg">
        <h5 class="font-medium text-sm mb-2">Create New Layout</h5>
        
        <div class="mb-3">
          <label for="new-layout-input" class="text-xs text-gray-600 block mb-1">Layout Name</label>
          <input
            id="new-layout-input"
            v-model="newLayoutName"
            type="text"
            class="w-full border-gray-300 rounded text-sm focus:ring-primary focus:border-primary"
            placeholder="Enter layout name"
          />
        </div>
        
        <div class="mb-3">
          <label for="layout-type-select" class="text-xs text-gray-600 block mb-1">Layout Type</label>
          <select
            id="layout-type-select"
            v-model="newLayoutType"
            class="w-full border-gray-300 rounded text-sm focus:ring-primary focus:border-primary"
          >
            <option value="table_node_layout">Table Layout</option>
            <option value="page_layout">Page Layout</option>
          </select>
          <p class="text-xs text-gray-500 mt-1">
            {{ newLayoutType === 'table_node_layout' 
              ? 'Stores table positions and visibility' 
              : 'Stores page-level layout preferences' }}
          </p>
        </div>
        
        <div class="flex justify-end space-x-2">
          <BaseButton
            variant="outline"
            size="sm"
            @click="toggleNewLayoutInput"
          >
            Cancel
          </BaseButton>
          <BaseButton
            variant="primary"
            size="sm"
            @click="createNewLayout"
            :disabled="!newLayoutName.trim() || isLoading"
          >
            Create Layout
          </BaseButton>
        </div>
      </div>
      
      <!-- Loading state -->
      <div v-if="isLoading" class="py-6 text-center">
        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary mx-auto"></div>
        <p class="mt-2 text-sm text-gray-600">Loading layouts...</p>
      </div>
      
      <!-- Show available layouts if there are any -->
      <div v-if="computedAvailableLayouts.length > 0" class="mt-4">
        <h4 class="text-sm font-medium text-gray-600 mb-2">Available Layouts</h4>
        
        <div class="space-y-2">
          <div v-for="layout in computedAvailableLayouts" :key="layout.id" 
               class="border rounded-md p-2"
               :class="{'border-primary-300 bg-primary-50': activeLayoutName === layout.name}"
          >
            <div class="flex justify-between items-start">
              <div>
                <!-- Show rename form if this layout is being edited -->
                <div v-if="editingLayoutId === layout.id" class="flex items-center gap-2">
                  <input
                    :id="`layout-rename-${layout.id}`"
                    v-model="editedLayoutName"
                    type="text"
                    class="border-gray-300 rounded text-sm focus:ring-primary focus:border-primary"
                    @keydown.enter="renameLayout(layout.id)"
                    @keydown.esc="cancelRenameLayout"
                  />
                  <div class="flex gap-1">
                    <BaseButton 
                      variant="outline"
                      size="sm"
                      @click="renameLayout(layout.id)"
                      class="text-xs"
                      :disabled="isLoading"
                    >
                      Save
                    </BaseButton>
                    <BaseButton 
                      variant="outline"
                      size="sm"
                      @click="cancelRenameLayout"
                      class="text-xs"
                      :disabled="isLoading"
                    >
                      Cancel
                    </BaseButton>
                  </div>
                </div>
                
                <!-- Regular display when not editing -->
                <div v-else>
                  <div class="font-medium">{{ layout.name }}</div>
                  <div class="text-xs text-gray-500">
                    {{ getLayoutTypeLabel(layout.layout_type) }}
                    <span class="ml-2">Updated: {{ new Date(layout.updated_at).toLocaleString() }}</span>
                  </div>
                </div>
              </div>
              
              <div class="flex gap-1">
                <!-- Actions for layout -->
                <BaseButton 
                  variant="outline"
                  size="sm"
                  @click="loadLayout(layout.name, layout.layout_type)"
                  class="text-xs"
                  :disabled="isLoading || activeLayoutName === layout.name"
                >
                  Load
                </BaseButton>
                
                <!-- Edit button for non-default layouts -->
                <BaseButton
                  v-if="layout.layout_type !== 'default_table_node_layout' && layout.name !== 'Default'"
                  variant="outline"
                  size="sm"
                  @click="startRenameLayout(layout)"
                  class="text-xs"
                  :disabled="isLoading || editingLayoutId !== null"
                >
                  Edit
                </BaseButton>
                
                <BaseButton
                  v-if="layout.layout_type !== 'default_table_node_layout'"
                  variant="outline"
                  size="sm"
                  @click="deleteLayout(layout.id)"
                  class="text-xs text-red-600 hover:text-red-700"
                  :disabled="isLoading"
                >
                  Delete
                </BaseButton>
              </div>
            </div>
          </div>
        </div>
      </div>
      
      <!-- No layouts found -->
      <div v-else class="text-center p-4 text-gray-500">
        <p>No saved layouts found</p>
      </div>
    </div>
    
    <!-- Table visibility section -->
    <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
      <div class="flex justify-between items-center mb-3">
        <h4 class="font-medium">Table Visibility</h4>
        <div class="flex gap-2">
          <BaseButton 
            variant="outline" 
            size="sm" 
            @click="showAllTables"
            title="Show all tables"
          >
            Show All
          </BaseButton>
          
          <BaseButton 
            variant="outline" 
            size="sm" 
            @click="hideAllTables"
            title="Hide all tables"
          >
            Hide All
          </BaseButton>
        </div>
      </div>
      
      <div class="max-h-60 overflow-y-auto pr-1">
        <div v-if="availableTables.length === 0" class="text-center p-4 text-gray-500">
          <p>No tables found in the diagram</p>
        </div>
        
        <div v-else>
          <div 
            v-for="table in availableTables" 
            :key="table.id" 
            class="flex items-center justify-between py-1.5 px-2 hover:bg-gray-100 rounded-md"
          >
            <div class="text-sm truncate max-w-[200px]" :title="table.name">
              {{ table.name }}
            </div>
            
            <div>
              <label class="flex items-center cursor-pointer">
                <div class="relative">
                  <input 
                    type="checkbox" 
                    class="sr-only" 
                    :checked="tableVisibility[table.id]" 
                    @change="toggleTableVisibility(table.id)"
                  />
                  <div class="w-8 h-4 bg-gray-200 rounded-full shadow-inner"></div>
                  <div 
                    class="dot absolute w-4 h-4 bg-white rounded-full shadow -left-0.5 -top-0 transition"
                    :class="{'transform translate-x-4 bg-primary': tableVisibility[table.id]}"
                  ></div>
                </div>
              </label>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Toggle switch styling */
.dot {
  top: 0;
  left: 0;
  transition: all 0.3s ease;
}

/* Custom scrollbar */
.max-h-60::-webkit-scrollbar {
  width: 4px;
}

.max-h-60::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 10px;
}

.max-h-60::-webkit-scrollbar-thumb {
  background: #888;
  border-radius: 10px;
}

.max-h-60::-webkit-scrollbar-thumb:hover {
  background: #555;
}
</style> 