<script setup lang="ts">
import BaseToolbar from '@/components/atoms/BaseToolbar.vue';
import BaseButton from '@/components/atoms/BaseButton.vue';
import { useDiagramLayoutStore } from '@/stores/diagramLayoutStore';
import { useVueFlow } from '@vue-flow/core';
import { ref, onMounted, computed } from 'vue';

// Page identifier - must match the one in DatabaseSchema.vue
const PAGE_ID = 'DatabaseSchema';

// Get layout store
const layoutStore = useDiagramLayoutStore();

// Get Vue Flow instance
const { fitView, getNodes, getEdges, setNodes } = useVueFlow();
	
// Layout dropdown state
const showLayoutDropdown = ref(false);
const layoutInputName = ref('New Layout');
const showCreateLayoutInput = ref(false);

// Fetch available layouts on mount
onMounted(async () => {
  await layoutStore.fetchAvailableLayouts(PAGE_ID);
});

// Active layout display name
const activeLayoutDisplay = computed(() => {
  const type = layoutStore.activeLayout.type === 'default_table_node_layout' 
    ? '(Default)' 
    : '(Custom)';
  
  return `${layoutStore.activeLayout.name} ${type}`;
});

// Filtered layouts - only include table node layouts, not page layouts
const availableLayouts = computed(() => {
  // Filter layouts to only include those with layout_type default_table_node_layout or table_node_layout
  return layoutStore.availableLayouts.filter(layout => 
    layout.layout_type === 'default_table_node_layout' || 
    layout.layout_type === 'table_node_layout'
  );
});

// Toggle layout dropdown
const toggleLayoutDropdown = () => {
  showLayoutDropdown.value = !showLayoutDropdown.value;
  
  // If opening the dropdown, refresh the layouts list
  if (showLayoutDropdown.value) {
    layoutStore.fetchAvailableLayouts(PAGE_ID);
  }
};

// Toggle create layout input
const toggleCreateLayoutInput = () => {
  showCreateLayoutInput.value = !showCreateLayoutInput.value;
  
  if (showCreateLayoutInput.value) {
    // Set focus on the input when it appears
    setTimeout(() => {
      const input = document.getElementById('new-layout-name');
      if (input) {
        input.focus();
      }
    }, 100);
  }
};

// Load a specific layout
const loadLayout = async (layoutName: string, layoutType: string) => {
  // Close the dropdown
  showLayoutDropdown.value = false;
  
  try {
    console.log(`Loading layout from toolbar: ${layoutName} (${layoutType})`);
    
    const layout = await layoutStore.loadLayout(PAGE_ID, layoutName);
    
    if (layout && layout.nodes) {
      // Apply the layout to get updated nodes
      const { nodes, edges } = layoutStore.applyLayout(PAGE_ID, getNodes.value, getEdges.value);
      
      // We need to modify Vue Flow nodes directly to update the UI
      // This is a crucial step that was missing
      setNodes(nodes);
      
      // We need to refit the view to show all nodes
      setTimeout(() => {
        fitView({ padding: 0.2 });
      }, 100);
      
      console.log(`Successfully loaded and applied layout: ${layoutName}`);
    }
  } catch (error) {
    console.error('Error loading layout:', error);
  }
};

// Create a new layout
const createNewLayout = async () => {
  if (!layoutInputName.value.trim()) {
    return;
  }
  
  try {
    await layoutStore.createNewLayout(
      PAGE_ID, 
      layoutInputName.value,
      'table_node_layout', // Specify the layout type
      getNodes.value,
      getEdges.value
    );
    
    // Reset and close the input
    layoutInputName.value = 'New Layout';
    showCreateLayoutInput.value = false;
    showLayoutDropdown.value = false;
  } catch (error) {
    console.error('Error creating new layout:', error);
  }
};

// Delete a layout
const deleteLayout = async (layoutId: number) => {
  if (confirm('Are you sure you want to delete this layout?')) {
    try {
      await layoutStore.deleteLayout(layoutId, PAGE_ID);
      
      // If we deleted the active layout, switch to default
      if (availableLayouts.value.findIndex(l => l.id === layoutId) === -1) {
        loadLayout('Default', 'default_table_node_layout');
      }
    } catch (error) {
      console.error('Error deleting layout:', error);
    }
  }
};

// Fit view to see all nodes
const handleFitView = () => {
  fitView({ padding: 0.2 });
};

// Save current layout
const saveLayout = async () => {
  await layoutStore.saveLayout(PAGE_ID, getNodes.value, getEdges.value);
};
</script>

<template>
  <BaseToolbar show-divider>
    <template #left>
      <!-- Layout controls -->
      <div class="flex items-center gap-2">
        <BaseButton
          variant="outline" 
          size="sm" 
          title="Fit view to see all nodes"
          @click="handleFitView"
        >
          <span class="mr-1">🔍</span>
        </BaseButton>
        
        <!-- Layout selector -->
        <div class="relative">
          <button 
            @click="toggleLayoutDropdown"
            class="flex items-center gap-1 px-3 py-1.5 border border-gray-300 rounded-md text-sm hover:bg-gray-50 transition"
          >
            <span class="font-medium">Layout:</span>
            <span>{{ activeLayoutDisplay }}</span>
            <svg 
              xmlns="http://www.w3.org/2000/svg" 
              class="h-4 w-4 ml-1" 
              fill="none" 
              viewBox="0 0 24 24" 
              stroke="currentColor"
            >
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
          </button>
          
          <!-- Layout dropdown -->
          <div 
            v-if="showLayoutDropdown" 
            class="absolute left-0 mt-1 w-64 bg-white border border-gray-200 rounded-md shadow-lg z-50"
          >
            <div class="p-2 border-b border-gray-200 flex justify-between items-center">
              <h3 class="font-medium text-sm">Available Layouts</h3>
              <button 
                @click="toggleCreateLayoutInput"
                class="text-xs px-2 py-1 bg-blue-50 text-blue-600 rounded hover:bg-blue-100 transition"
              >
                + New
              </button>
            </div>
            
            <!-- Create new layout input -->
            <div v-if="showCreateLayoutInput" class="p-2 border-b border-gray-200">
              <div class="flex gap-1">
                <input 
                  id="new-layout-name"
                  v-model="layoutInputName" 
                  class="flex-grow px-2 py-1 text-sm border border-gray-300 rounded"
                  placeholder="Enter layout name"
                />
                <button 
                  @click="createNewLayout"
                  class="px-2 py-1 bg-primary text-white text-sm rounded hover:bg-primary/90"
                >
                  Create
                </button>
              </div>
            </div>
            
            <!-- Layout list -->
            <div class="max-h-60 overflow-y-auto">
              <div 
                v-for="layout in availableLayouts" 
                :key="layout.id"
                class="p-2 hover:bg-gray-50 flex justify-between items-center cursor-pointer"
                :class="{'bg-blue-50': layout.name === layoutStore.activeLayout.name}"
              >
                <div 
                  @click="loadLayout(layout.name, layout.layout_type)"
                  class="flex-grow flex items-center"
                >
                  <span class="text-sm">{{ layout.name }}</span>
                  <span v-if="layout.layout_type === 'default_table_node_layout'" class="ml-1 text-xs text-gray-500">(Default)</span>
                </div>
                
                <button 
                  v-if="layout.name !== 'Default' || layout.layout_type !== 'default_table_node_layout'"
                  @click="deleteLayout(layout.id)"
                  class="text-red-500 hover:text-red-700 text-xs px-2 py-1 rounded hover:bg-red-50"
                  title="Delete layout"
                >
                  Delete
                </button>
              </div>
              
              <div v-if="availableLayouts.length === 0" class="p-3 text-center text-gray-500 text-sm">
                No saved layouts found
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>
    
    <template #right>
      <!-- Auto-save toggle -->
      <div class="flex items-center gap-2">
        <label class="flex items-center cursor-pointer">
          <div class="mr-2 text-sm text-gray-600">Auto-save</div>
          <div class="relative">
            <input 
              type="checkbox" 
              class="sr-only" 
              :checked="layoutStore.autoSave" 
              @change="layoutStore.toggleAutoSave"
            />
            <div class="w-10 h-5 bg-gray-200 rounded-full shadow-inner"></div>
            <div 
              class="dot absolute w-5 h-5 bg-white rounded-full shadow -left-1 -top-0 transition"
              :class="{'transform translate-x-6 bg-primary': layoutStore.autoSave}"
            ></div>
          </div>
        </label>
			  
        <!-- Save layout button -->
        <button 
          @click="saveLayout" 
          class="flex items-center gap-1 px-3 py-1.5 bg-primary text-white rounded-md hover:bg-primary/90 transition"
          :disabled="layoutStore.saveStatus.saving"
        >
          <span v-if="layoutStore.saveStatus.saving">Saving...</span>
          <span v-else-if="layoutStore.saveStatus.success">Saved!</span>
          <span v-else>Save Layout</span>
        </button>
      </div>
    </template>
  </BaseToolbar>
</template>

<style scoped>
/* Toggle switch styling */
.dot {
  top: 0;
  left: 0;
  transition: all 0.3s ease;
}

/* Layout dropdown max height */
.max-h-60 {
  max-height: 15rem;
}

/* Clean scrollbar */
.max-h-60::-webkit-scrollbar {
  width: 4px;
}

.max-h-60::-webkit-scrollbar-track {
  background: #f1f1f1;
}

.max-h-60::-webkit-scrollbar-thumb {
  background: #888;
  border-radius: 4px;
}
</style> 