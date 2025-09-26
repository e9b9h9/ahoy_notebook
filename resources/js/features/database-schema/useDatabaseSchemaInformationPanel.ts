import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import type { Node, Edge, NodeMouseEvent } from '@vue-flow/core';
import { useVueFlow } from '@vue-flow/core';


/**
 * Interface for structured table information
 */
export interface TableInfo {
  id: string;
  name: string;
  columns: Array<{ name: string; type: string }>;
  position: { x: number; y: number };
  relationships: Edge[];
  comment?: string;
  // Reference to the original node for accessing additional data
  nodeRef?: Node | null;
}

/**
 * Composable for managing the information panel in the database schema view
 * Handles selected table information and related data
 */
export function useDatabaseSchemaInformationPanel() {
  // Reference to edges for relationship lookup
  const edges = ref<Edge[]>([]);
  
  // Selected tables information for right sidebar - now an array to support multi-select
  const selectedTables = ref<Node[]>([]);
  
  // Get Vue Flow instance to use additional methods and state
  const { onNodeClick, getNodes } = useVueFlow();
  
  // Watch Vue Flow's selected nodes and update our selection
  watch(getNodes, (nodes) => {
    const selectedNodes = nodes.filter(n => n.selected);
    
    // Only update if the selection has changed
    if (selectedNodes.length > 0 && 
        (selectedTables.value.length !== selectedNodes.length || 
         !selectedTables.value.every(t => selectedNodes.some(n => n.id === t.id)))) {
      console.log('Updating selectedTables from Vue Flow selection:', 
        selectedNodes.map(n => n.id)
      );
      selectedTables.value = selectedNodes;
    }
  }, { deep: true });
  
  // Format selected tables info
  const tableInfo = computed<TableInfo[] | null>(() => {
    if (selectedTables.value.length === 0) {
      console.log('No tables selected, returning null');
      return null;
    }
    
    console.log('Building tableInfo for', selectedTables.value.length, 'selected tables');
    console.log('Selected table IDs:', selectedTables.value.map(t => t.id));
    
    // Return an array of table info objects
    return selectedTables.value.map(node => {
      const data = node.data;
      
      // Find all relationships where this table is involved
      const relationships = edges.value.filter(
        edge => edge.source === node.id || edge.target === node.id
      );
      
      const tableInfoItem = {
        id: node.id,
        name: data.label,
        columns: data.columns || [],
        position: node.position,
        relationships,
        comment: data.comment,
        nodeRef: node
      };
      
      console.log(`Created TableInfo for ${node.id} (${data.label}):`, tableInfoItem);
      return tableInfoItem;
    });
  });
  
  // Handle node selection to show table details in right sidebar
  const handleNodeSelection = (node: Node) => {
    // For click events, replace the selection
    selectedTables.value = [node];
  };
  
  // Direct node selection handler for mousedown event
  const handleNodeMouseDown = (nodeProps: any) => {
    // Debug the event structure
    console.log('useDatabaseSchemaInformationPanel received nodeProps type:', typeof nodeProps);
    console.log('useDatabaseSchemaInformationPanel received nodeProps:', nodeProps);
    
    // Extract the node and event from the event structure
    // We handle multiple possible event structures:
    // 1. From VueFlowDiagram/BaseVueFlow: { event, node }
    // 2. From DatabaseSchemaTableNodes: { ...nodeProps, customEvent }
    let node: any;
    let eventInfo: any = {};
    
    if (nodeProps.node) {
      // Structure from VueFlowDiagram
      node = nodeProps.node;
      eventInfo = nodeProps.event || {};
      console.log('Extracted from VueFlowDiagram format');
    } else if (nodeProps.customEvent) {
      // Structure from DatabaseSchemaTableNodes
      node = nodeProps;
      eventInfo = nodeProps.customEvent || {};
      console.log('Extracted from DatabaseSchemaTableNodes format');
    } else {
      // Direct node object
      node = nodeProps;
      console.log('Direct node object format');
    }
    
    // Log what we extracted for debugging
    console.log('Extracted node:', node);
    console.log('Extracted event info:', eventInfo);
    console.log('Event has Ctrl/Cmd key?', eventInfo.ctrlKey || eventInfo.metaKey ? 'Yes' : 'No');
    
    // Create a node object with the required properties
    const nodeObject = {
      id: node.id,
      position: node.position,
      data: node.data,
      type: 'table', // Ensure type is set to 'table' for the template slot
      // Add other required node properties with defaults
      dragging: false,
      selected: false,
      positionAbsolute: node.position,
      z: 0,
    } as Node;
    
    // Check if Ctrl key is pressed for multi-select
    if (eventInfo.ctrlKey || eventInfo.metaKey) {
      // Check if the node is already selected
      const existingIndex = selectedTables.value.findIndex(t => t.id === node.id);
      
      if (existingIndex >= 0) {
        // If already selected, remove it (toggle off)
        console.log('🔄 Removing node from selection:', node.id);
        selectedTables.value = selectedTables.value.filter(t => t.id !== node.id);
      } else {
        // If not selected, add it to the selection
        console.log('➕ Adding node to selection:', node.id);
        selectedTables.value = [...selectedTables.value, nodeObject];
      }
    } else {
      // If Ctrl is not pressed, replace the selection
      console.log('🔄 Replacing selection with node:', node.id);
      selectedTables.value = [nodeObject];
    }
    
    console.log('Updated selected tables:', selectedTables.value.map(t => t.id));
    console.log('TableInfo will contain data for:', tableInfo.value?.map(t => t.name));
  };
  
  // Set edges for relationship lookup
  const setEdges = (newEdges: Edge[]) => {
    edges.value = newEdges;
  };
  
  // Clear all selections
  const clearSelections = () => {
    selectedTables.value = [];
  };
  
  // Set up event listeners
  onMounted(() => {
    // Handle node selection to show table details in right sidebar
    onNodeClick((params: NodeMouseEvent) => {
      handleNodeSelection(params.node);
    });
  });
  
  // Clean up event listeners
  onUnmounted(() => {
    // Vue Flow handles cleanup internally
  });
  
  return {
    selectedTables,
    tableInfo,
    handleNodeSelection,
    handleNodeMouseDown,
    setEdges,
    clearSelections
  };
}