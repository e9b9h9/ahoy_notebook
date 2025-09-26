<script setup lang="ts">
import DatabaseSchemaLayout from '@/features/database-schema/DatabaseSchemaLayout.vue';
import DatabaseSchemaToolbar from '@/features/database-schema/DatabaseSchemaToolbar.vue';
import DatabaseSchemaInformationPanel from '@/features/database-schema/databaseSchemaInformationPanel.vue';
import DatabaseSchemaTableNodes from '@/features/database-schema/DatabaseSchemaTableNodes.vue';
import ViewportPosition from '@/features/vue-flow-items/ViewportPosition.vue';
import VueFlowDiagram from '@/features/vue-flow-items/VueFlowDiagram.vue';
import { useDatabaseSchemaInformationPanel } from '@/features/database-schema/useDatabaseSchemaInformationPanel';
import { useDiagramLayoutStore } from '@/stores/diagramLayoutStore';
import { usePageLayoutStore } from '@/stores/pageLayoutStore';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { ref, onMounted, watch, onBeforeUnmount, computed } from 'vue';
import axios from 'axios';

// Import Vue Flow types and components
import type { Node, Edge } from '@vue-flow/core';
import { useVueFlow } from '@vue-flow/core';
import SpecialNode from '@/features/vue-flow-items/SpecialNode.vue';
import SpecialEdge from '@/features/vue-flow-items/SpecialEdge.vue';

// Page identifier for saving/loading layouts
const PAGE_ID = 'DatabaseSchema';

// Initialize nodes and edges as empty arrays
const nodes = ref<Node[]>([]);
const edges = ref<Edge[]>([]);
// Add error state to display to user
const error = ref<string | null>(null);
const loading = ref<boolean>(true);

// Get Vue Flow instance to use additional methods and state
const { 
  fitView, 
  onNodeDragStop, 
  getNodes, 
  getEdges 
} = useVueFlow();

// Use the information panel composable
const { 
  tableInfo, 
  handleNodeMouseDown, 
  setEdges,
  clearSelections
} = useDatabaseSchemaInformationPanel();

// Get the layout store
const layoutStoreLayout = useDiagramLayoutStore();

// Debug watch to monitor tableInfo changes
watch(tableInfo, (newVal) => {
  console.log('DatabaseSchema - tableInfo changed:', newVal);
}, { deep: true });

// Watch for layout name changes in the diagram store
watch(() => layoutStoreLayout.activeLayout.name, (newName) => {
  console.log('Active layout name changed to:', newName);
  
  // This ensures the page layout store is updated when the diagram layout changes
  const pageLayoutStore = usePageLayoutStore();
  if (pageLayoutStore.settings.activeLayoutName !== newName) {
    pageLayoutStore.setActiveLayoutName(newName);
    // Save the updated layout settings
    pageLayoutStore.savePageLayout(PAGE_ID);
  }
});

// Track if nodes were moved to avoid unnecessary saves
let nodesMoved = false;

// Save node positions when they are dragged
onNodeDragStop(() => {
  nodesMoved = true;
  layoutStoreLayout.setHasPendingChanges();
});

// Manually save layout
const saveLayout = async () => {
  await layoutStoreLayout.saveLayout(PAGE_ID, getNodes.value, getEdges.value);
};

// Fetch database schema data function
const fetchDatabaseSchema = async () => {
  try {
    loading.value = true;
    error.value = null;
    
    // Load database schema
    const response = await axios.get('/api/schema-data');
    
    // Check if the response contains expected data
    if (response.data && Array.isArray(response.data.nodes)) {
      // Process the nodes with default positions
      let processedNodes = response.data.nodes.map((node: any, index: number) => ({
        ...node,
        position: { x: (index % 5) * 200, y: Math.floor(index / 5) * 150 }, // Default position if none is saved
        type: 'table' // Ensure type is set for the template slot
      }));
      
      nodes.value = processedNodes;
      edges.value = response.data.edges || [];
      
      // Update edges in the information panel composable
      setEdges(edges.value);
      
      // If we received empty data, show a message
      if (processedNodes.length === 0) {
        error.value = 'No tables found in the database. Please ensure your database has tables.';
      }
      
      // Fit the view after nodes are rendered
      setTimeout(() => {
        fitView({ padding: 0.2 });
      }, 100);
    } else if (response.data && response.data.error) {
      // Handle API error messages
      error.value = response.data.message || 'Error fetching schema data';
    } else {
      // Unexpected response format
      error.value = 'Received unexpected data format from API';
    }
  } catch (err) {
    console.error('Error fetching schema data:', err);
    // Set user-friendly error message
    error.value = 'Failed to load database schema. Please check your database connection.';
  } finally {
    loading.value = false;
  }
};

// Fetch data when the component mounts
onMounted(async () => {
  try {
    loading.value = true;
    
    // Load database schema
    const response = await axios.get('/api/schema-data');
    
    // Check if the response contains expected data
    if (response.data && Array.isArray(response.data.nodes)) {
      // Process the nodes with default positions
      let processedNodes = response.data.nodes.map((node: any, index: number) => ({
        ...node,
        position: { x: (index % 5) * 200, y: Math.floor(index / 5) * 150 }, // Default position if none is saved
        type: 'table' // Ensure type is set for the template slot
      }));
      
      // Initialize layouts to ensure required layouts exist
      await layoutStoreLayout.initializeLayouts(PAGE_ID, processedNodes, response.data.edges || []);
      
      // Fetch available layouts
      await layoutStoreLayout.fetchAvailableLayouts(PAGE_ID);
      
      // First load the page layout settings to get the preferred layout
      const pageLayoutStore = usePageLayoutStore();
      await pageLayoutStore.loadPageLayout(PAGE_ID);
      
      // Try to load the saved layout based on page settings
      try {
        const activeLayoutName = pageLayoutStore.settings.activeLayoutName || 'Default';
        const activeLayoutId = pageLayoutStore.settings.activeLayoutId;
        
        console.log('Attempting to load layout from page settings:', { 
          name: activeLayoutName, 
          id: activeLayoutId
        });
        
        // Check if the layout with this name exists
        const layoutExists = layoutStoreLayout.availableLayouts.some(
          layout => layout.name === activeLayoutName
        );
        
        // Prefer loading by ID if available
        let savedLayout = null;
        if (activeLayoutId) {
          savedLayout = await layoutStoreLayout.loadLayout(PAGE_ID, activeLayoutId);
        } else if (activeLayoutName && layoutExists) {
          savedLayout = await layoutStoreLayout.loadLayout(PAGE_ID, activeLayoutName);
        } else {
          // Fall back to Default if the layout doesn't exist
          savedLayout = await layoutStoreLayout.loadLayout(PAGE_ID, 'Default');
        }
        
        if (savedLayout && savedLayout.nodes) {
          console.log('Successfully loaded layout:', { 
            name: layoutStoreLayout.activeLayout.name,
            nodeCount: savedLayout.nodes.length
          });
          
          // Use the layout store's applyLayout method to get processed nodes
          const result = layoutStoreLayout.applyLayout(PAGE_ID, processedNodes, []);
          processedNodes = result.nodes;
        } else {
          console.warn('No saved layout found, using default node positions');
        }
      } catch (layoutError) {
        console.error('Error loading layout:', layoutError);
        // Continue with default positions if layout loading fails
      }
      
      nodes.value = processedNodes;
      edges.value = response.data.edges || [];
      
      // Update edges in the information panel composable
      setEdges(edges.value);
      
      // If we received empty data, show a message
      if (processedNodes.length === 0) {
        error.value = 'No tables found in the database. Please ensure your database has tables.';
      }
      
      // Start auto-save if enabled
      if (layoutStoreLayout.autoSave) {
        layoutStoreLayout.startAutoSave(PAGE_ID, () => getNodes.value, () => getEdges.value);
      }
      
      // Fit the view after nodes are rendered
      setTimeout(() => {
        fitView({ padding: 0.2 });
      }, 100);
    } else if (response.data && response.data.error) {
      // Handle API error messages
      error.value = response.data.message || 'Error fetching schema data';
    } else {
      // Unexpected response format
      error.value = 'Received unexpected data format from API';
    }
  } catch (err) {
    console.error('Error fetching schema data:', err);
    // Set user-friendly error message
    error.value = 'Failed to load database schema. Please check your database connection.';
  } finally {
    loading.value = false;
  }
});

// Cleanup when component is unmounted
onBeforeUnmount(() => {
  // Stop auto-save timer
  layoutStoreLayout.stopAutoSave();
  
  // If nodes were moved but not saved, save before unmounting
  if (nodesMoved && layoutStoreLayout.pendingChanges) {
    layoutStoreLayout.saveLayout(PAGE_ID, getNodes.value, getEdges.value);
  }
});

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Database Schema',
        href: '/database-schema',
    },
];

// Compute visible nodes based on layout settings
const visibleNodes = computed(() => {
  return nodes.value.map(node => ({
    ...node,
    // Check if the node has a hidden property first, otherwise use false
    hidden: node.hidden || false
  }));
});

// Dynamic script loading for development only
if (import.meta.env.DEV) {
  const script = document.createElement('script');
  script.src = '/forceReload.js';
  document.head.appendChild(script);
}

// Create a new custom layout
const createNewTableNodeLayout = async (name: string) => {
  await layoutStoreLayout.createNewTableNodeLayout(PAGE_ID, name, getNodes.value, getEdges.value);
};

// Create a new page layout
const createNewPageLayout = async (name: string) => {
  await layoutStoreLayout.createNewPageLayout(PAGE_ID, name, getNodes.value, getEdges.value);
};

</script>
<style>
/* import the necessary styles for Vue Flow to work */
@import '@vue-flow/core/dist/style.css';

/* import the default theme, this is optional but generally recommended */
@import '@vue-flow/core/dist/theme-default.css';
</style>
<template>
    <Head title="Database Schema" />
    <DatabaseSchemaLayout :breadcrumbs="breadcrumbs">
        <!-- Toolbar section -->
        <template #toolbar>
            <div class="flex gap-2 items-center justify-between w-full">
                <div class="flex gap-2">
                    <!-- Main toolbar with DatabaseSchemaToolbar component -->
                    <DatabaseSchemaToolbar
                      :loading="loading"
                      :schema-loaded="!!nodes.length"
                      @refresh="fetchDatabaseSchema"
                    />
                  
                </div>
                
                <!-- Viewport position and zoom information -->
                <ViewportPosition />
            </div>
        </template>
	
		<!-- Vue Flow Diagram component with loading and error states -->
		<VueFlowDiagram
			:nodes="visibleNodes"
			:edges="edges"
			:loading="loading"
			loadingMessage="Loading database schema..."
			:error="error"
			errorTitle="Schema Loading Error"
			errorSuggestion="Check your database connection settings or verify that the schema API is working correctly."
      :touchOptions="{ disabled: true }"
			@node-mousedown="handleNodeMouseDown"
		>
			<!-- Use the custom table node component -->
			<template #node-table="nodeProps">
				<DatabaseSchemaTableNodes 
					v-bind="nodeProps" 
				/>
			</template>
			
			<!-- Example special node and edge components -->
			<template #node-special="specialNodeProps">
				<SpecialNode v-bind="specialNodeProps" />
			</template>
			
			<template #edge-special="specialEdgeProps">
				<SpecialEdge v-bind="specialEdgeProps" />
			</template>
		</VueFlowDiagram>
        
        <!-- Right sidebar content -->
        <template #right-sidebar>
            <DatabaseSchemaInformationPanel 
              :table="tableInfo" 
              @clear="clearSelections"
              @refresh="fetchDatabaseSchema"
            />
        </template>
        
        <!-- Error message for layout operations -->
        <div 
          v-if="layoutStoreLayout.saveStatus.error" 
          class="fixed bottom-4 right-4 p-3 bg-red-100 border border-red-400 text-red-700 rounded-md shadow-md"
        >
          {{ layoutStoreLayout.saveStatus.error }}
        </div>
    </DatabaseSchemaLayout>
</template> 