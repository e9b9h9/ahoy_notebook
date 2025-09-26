import { defineStore } from 'pinia';
import axios from 'axios';
import type { Node, Edge } from '@vue-flow/core';
import { usePageLayoutStore } from './pageLayoutStore';

// Define types for the diagram layout
interface DiagramLayout {
  nodes: Node[];
  edges: Edge[];
}

// Layout types
export type LayoutType = 'default_table_node_layout' | 'table_node_layout' | 'page_layout' | 'page_settings';

// Layout metadata
interface LayoutInfo {
  id: number;
  name: string;
  layout_type: LayoutType;
  created_at: string;
  updated_at: string;
}

export const useDiagramLayoutStore = defineStore('diagramLayout', {
  state: () => ({
    // Currently active layout
    activeLayout: {
      id: null as number | null,
      name: 'Default',
      type: 'default_table_node_layout' as LayoutType
    },
    // Available layouts - cached from server for quick access
    availableLayouts: [] as LayoutInfo[],
    // Pending changes that haven't been saved yet
    pendingChanges: false,
    // Status messages for save operations
    saveStatus: {
      saving: false,
      success: false,
      error: null as string | null,
    },
    // Auto-save settings
    autoSave: true,
    autoSaveInterval: 30000, // 30 seconds
    autoSaveTimer: null as number | null,
  }),

  actions: {
    /**
     * Set the active layout
     */
    setActiveLayout(name: string, type: LayoutType, id: number | null = null) {
      this.activeLayout.name = name;
      this.activeLayout.type = type;
      this.activeLayout.id = id;
      
      // Update the page layout store to keep the layout settings in sync
      try {
        const pageLayoutStore = usePageLayoutStore();
        pageLayoutStore.setActiveLayoutName(name);
        pageLayoutStore.setActiveLayoutId(id);
      } catch (error) {
        console.error('Error updating page layout store:', error);
      }
    },

    /**
     * Check if a node is hidden in the current layout
     */
    isNodeHidden(nodeId: string): boolean {
      try {
        // Check local storage for the current layout
        const pageId = 'DatabaseSchema'; // TODO: Make this dynamic
        const layoutName = this.activeLayout.name;
        const savedLayoutJson = localStorage.getItem(`diagram_layout_${pageId}_${layoutName}`);
        
        if (savedLayoutJson) {
          const savedLayout = JSON.parse(savedLayoutJson);
          if (savedLayout.nodes) {
            const node = savedLayout.nodes.find((n: any) => n.id === nodeId);
            return node ? !!node.hidden : false;
          }
        }
        return false;
      } catch (error) {
        console.error('Error checking if node is hidden:', error);
        return false;
      }
    },

    /**
     * Fetch available layouts for a page
     */
    async fetchAvailableLayouts(pageId: string) {
      try {
        const response = await axios.get('/api/get-diagram-layouts', {
          params: { page_id: pageId }
        });
        
        if (response.data.status === 'success') {
          this.availableLayouts = response.data.data.layouts;
          return this.availableLayouts;
        }
        
        return [];
      } catch (error) {
        console.error('Error fetching layouts:', error);
        return [];
      }
    },

    /**
     * Apply a loaded layout to the diagram
     */
    applyLayout(pageId: string, nodes: Node[], edges: Edge[]) {
      // First position the nodes that have saved positions
      const positionMap = new Map<string, { x: number, y: number; hidden?: boolean }>();
      
      try {
        // Try to load the layout from localStorage as a fallback
        const savedLayoutJson = localStorage.getItem(`diagram_layout_${pageId}_${this.activeLayout.name}`);
        if (savedLayoutJson) {
          const savedLayout = JSON.parse(savedLayoutJson);
          if (savedLayout.nodes) {
            savedLayout.nodes.forEach((node: any) => {
              positionMap.set(node.id, {
                x: node.position.x,
                y: node.position.y,
                hidden: node.hidden
              });
            });
          }
        }
      } catch (error) {
        console.error('Error loading layout from localStorage:', error);
      }
      
      // Apply saved positions to nodes
      const processedNodes = nodes.map(node => {
        const savedPosition = positionMap.get(node.id);
        if (savedPosition) {
          return {
            ...node,
            position: { x: savedPosition.x, y: savedPosition.y },
            // Explicitly set hidden state from the saved layout
            hidden: savedPosition.hidden === true
          };
        }
        
        // If no saved position and not default layout, hide the node by default
        if (this.activeLayout.type === 'table_node_layout' && this.activeLayout.name !== 'Default') {
          return {
            ...node,
            hidden: true
          };
        }
        
        return node;
      });
      
      return {
        nodes: processedNodes,
        edges
      };
    },
    
    /**
     * Load layout from the server or localStorage
     */
    async loadLayout(pageId: string, layoutIdOrName: string | number = 'Default'): Promise<DiagramLayout | null> {
      // Handle loading by ID or name
      const isId = typeof layoutIdOrName === 'number';
      const nameParam = isId ? 'Default' : layoutIdOrName as string; // Use Default as fallback instead of undefined
      const idParam = isId ? layoutIdOrName as number : undefined;
      
      // First check if the layout exists in availableLayouts
      if (!isId && nameParam !== 'Default') {
        const layoutExists = this.availableLayouts.some(layout => layout.name === nameParam);
        if (!layoutExists) {
          console.warn(`Layout "${nameParam}" not found in available layouts. Falling back to Default.`);
          // Automatically switch to Default layout instead of trying to load a non-existent one
          this.setActiveLayout('Default', 'default_table_node_layout');
          return this.loadLayout(pageId, 'Default');
        }
      }
      
      try {
        // Try to load from server first
        const params: Record<string, any> = { page_id: pageId };
        if (isId) {
          params.id = idParam;
        } else {
          params.name = nameParam;
        }
        
        const response = await axios.get('/api/get-diagram-layout', { params });
        
        if (response.data.status === 'success') {
          const layout = response.data.data.layout;
          const layoutId = response.data.data.id as number;
          const layoutType = response.data.data.layout_type as LayoutType;
          const responseLayoutName = response.data.data.name;
          
          // Save to localStorage as backup
          localStorage.setItem(`diagram_layout_${pageId}_${responseLayoutName}`, JSON.stringify(layout));
          
          // Update active layout with all details including ID
          this.setActiveLayout(responseLayoutName, layoutType, layoutId);
          
          // Update page layout store manually to ensure it's synced
          try {
            const pageLayoutStore = usePageLayoutStore();
            pageLayoutStore.setActiveLayoutName(responseLayoutName);
            pageLayoutStore.setActiveLayoutId(layoutId);
            
            // Also save the updated settings to persist the change
            await pageLayoutStore.savePageLayout(pageId);
          } catch (error) {
            console.error('Error updating page layout store during load:', error);
          }
          
          return layout;
        } else {
          console.warn(`Layout not found on server: ${nameParam}`);
        }
      } catch (error) {
        console.error('Error loading layout from server:', error);
        
        // If server load fails and we're loading by name, try localStorage
        if (!isId) {
          try {
            const savedLayoutJson = localStorage.getItem(`diagram_layout_${pageId}_${nameParam}`);
            if (savedLayoutJson) {
              // For localStorage, we don't have an ID, so we need to find it in availableLayouts
              const matchingLayout = this.availableLayouts.find(l => l.name === nameParam);
              const layoutId = matchingLayout?.id || null;
              const layoutType = nameParam === 'Default' ? 'default_table_node_layout' : 'table_node_layout';
              
              // Update active layout 
              this.setActiveLayout(nameParam, layoutType, layoutId);
              
              // Also update page layout store
              try {
                const pageLayoutStore = usePageLayoutStore();
                pageLayoutStore.setActiveLayoutName(nameParam);
                pageLayoutStore.setActiveLayoutId(layoutId);
              } catch (error) {
                console.error('Error updating page layout store from localStorage:', error);
              }
              
              return JSON.parse(savedLayoutJson);
            } else {
              console.warn(`Layout not found in localStorage: ${nameParam}`);
            }
          } catch (localError) {
            console.error('Error loading layout from localStorage:', localError);
          }
        }
      }
      
      // Only create a default layout if explicitly requesting "Default"
      if (nameParam === 'Default') {
        return { nodes: [], edges: [] };
      }
      
      console.warn(`Could not load layout "${nameParam}", falling back to Default`);
      this.setActiveLayout('Default', 'default_table_node_layout');
      return this.loadLayout(pageId, 'Default');
    },
    
    /**
     * Save layout to the server
     */
    async saveLayout(pageId: string, nodes: Node[], edges: Edge[], layoutName?: string): Promise<boolean> {
      this.saveStatus.saving = true;
      this.saveStatus.error = null;
      
      // Use provided layout name or active layout name
      const name = layoutName || this.activeLayout.name;
      
      try {
        // Create layout data with node positions and visibility
        const layoutData = { 
          nodes: nodes.map(node => ({
            id: node.id,
            position: node.position,
            hidden: node.hidden === true
          })), 
          edges 
        };
        
        // First save to localStorage as backup
        localStorage.setItem(`diagram_layout_${pageId}_${name}`, JSON.stringify(layoutData));
        
        // Make sure layout_type is a valid string
        const layoutType = typeof this.activeLayout.type === 'string' 
          ? this.activeLayout.type 
          : 'default_table_node_layout';
        
        // Then save to server with explicit string type for layout_type
        const response = await axios.post('/api/save-diagram-layout', {
          page_id: pageId,
          name: name,
          layout_type: layoutType,
          layout_data: layoutData
        });
        
        if (response.data.status === 'success') {
          this.saveStatus.success = true;
          this.pendingChanges = false;
          
          // Update active layout if name has changed
          if (name !== this.activeLayout.name) {
            this.setActiveLayout(response.data.data.name, response.data.data.layout_type);
            
            // Also update page layout store
            try {
              const pageLayoutStore = usePageLayoutStore();
              pageLayoutStore.setActiveLayoutName(name);
              console.log('Updated page layout store with active layout name after save:', name);
              
              // Also save the page layout settings
              await pageLayoutStore.savePageLayout(pageId);
            } catch (error) {
              console.error('Error updating page layout store after save:', error);
            }
          }
          
          // Refresh available layouts
          await this.fetchAvailableLayouts(pageId);
          
          setTimeout(() => {
            this.saveStatus.success = false;
          }, 3000);
          return true;
        } else {
          this.saveStatus.error = response.data.message || 'Unknown error';
          return false;
        }
      } catch (error) {
        console.error('Error saving layout:', error);
        this.saveStatus.error = error instanceof Error ? error.message : 'Error saving layout';
        return false;
      } finally {
        this.saveStatus.saving = false;
      }
    },
    
    /**
     * Create a new layout
     */
    async createNewLayout(pageId: string, name: string, layoutType: LayoutType, nodes: Node[], edges: Edge[]): Promise<boolean> {
      // Ensure layoutType is valid
      const validLayoutType = typeof layoutType === 'string' 
        ? layoutType as LayoutType
        : 'table_node_layout';
      
      // Set the active layout to the new one
      this.setActiveLayout(name, validLayoutType);
      
      // Save the new layout using the saveLayout method
      return this.saveLayout(pageId, nodes, edges, name);
    },
    
    /**
     * Create a new table node layout
     */
    async createNewTableNodeLayout(pageId: string, name: string, nodes: Node[], edges: Edge[]): Promise<boolean> {
      return this.createNewLayout(pageId, name, 'table_node_layout' as LayoutType, nodes, edges);
    },
    
    /**
     * Create a new page layout
     */
    async createNewPageLayout(pageId: string, name: string, nodes: Node[], edges: Edge[]): Promise<boolean> {
      return this.createNewLayout(pageId, name, 'page_layout' as LayoutType, nodes, edges);
    },
    
    /**
     * Delete a layout
     */
    async deleteLayout(layoutId: number, pageId: string): Promise<boolean> {
      try {
        const response = await axios.delete('/api/delete-diagram-layout', {
          params: { layout_id: layoutId }
        });
        
        if (response.data.status === 'success') {
          // Remove from localStorage if present
          const layoutToDelete = this.availableLayouts.find(layout => layout.id === layoutId);
          if (layoutToDelete) {
            localStorage.removeItem(`diagram_layout_${pageId}_${layoutToDelete.name}`);
          }
          
          // Refresh available layouts
          await this.fetchAvailableLayouts(pageId);
          
          // If the deleted layout was active, switch to the default layout
          if (layoutToDelete && layoutToDelete.name === this.activeLayout.name) {
            this.setActiveLayout('Default', 'default_table_node_layout');
            
            // Load the default layout
            await this.loadLayout(pageId);
          }
          
          return true;
        } else {
          this.saveStatus.error = response.data.message || 'Unknown error';
          return false;
        }
      } catch (error) {
        console.error('Error deleting layout:', error);
        this.saveStatus.error = error instanceof Error ? error.message : 'Error deleting layout';
        return false;
      }
    },
    
    /**
     * Mark the layout as having pending changes
     */
    setHasPendingChanges() {
      this.pendingChanges = true;
      console.log('Layout has pending changes that need to be saved');
    },
    
    /**
     * Start auto-save timer
     */
    startAutoSave(pageId: string, getNodes: () => Node[], getEdges: () => Edge[]) {
      if (this.autoSaveTimer !== null) {
        // Clear existing timer if there is one
        clearInterval(this.autoSaveTimer);
      }
      
      // Start a new timer
      this.autoSaveTimer = setInterval(() => {
        if (this.pendingChanges) {
          this.saveLayout(pageId, getNodes(), getEdges());
        }
      }, this.autoSaveInterval);
    },
    
    /**
     * Stop auto-save timer
     */
    stopAutoSave() {
      if (this.autoSaveTimer !== null) {
        clearInterval(this.autoSaveTimer);
        this.autoSaveTimer = null;
      }
    },
    
    /**
     * Toggle auto-save setting
     */
    toggleAutoSave() {
      this.autoSave = !this.autoSave;
    },

    /**
     * Initialize layouts for a page - ensures required layouts exist
     * This prevents 404 errors by making sure default layouts exist
     */
    async initializeLayouts(pageId: string, nodes: Node[] = [], edges: Edge[] = []): Promise<void> {
      try {
        // First fetch available layouts
        await this.fetchAvailableLayouts(pageId);
        
        // Check if Default layout exists
        const hasDefaultLayout = this.availableLayouts.some(
          layout => layout.name === 'Default' && layout.layout_type === 'default_table_node_layout'
        );
        
        // Create Default layout if it doesn't exist
        if (!hasDefaultLayout) {
          console.log('Creating Default layout since it does not exist');
          
          // Create an empty layout
          const defaultLayout = { 
            nodes: nodes.map(node => ({
              id: node.id,
              position: node.position,
              hidden: false
            })),
            edges
          };
          
          // Save to localStorage first
          localStorage.setItem(`diagram_layout_${pageId}_Default`, JSON.stringify(defaultLayout));
          
          // Then try to save to server
          try {
            const response = await axios.post('/api/save-diagram-layout', {
              page_id: pageId,
              name: 'Default',
              layout_type: 'default_table_node_layout',
              layout_data: defaultLayout
            });
            
            if (response.data.status === 'success') {
              console.log('Successfully created Default layout');
              
              // Refresh available layouts
              await this.fetchAvailableLayouts(pageId);
            }
          } catch (saveError) {
            // If server save fails, that's okay - we still have localStorage
            console.log('Could not save Default layout to server, using localStorage version');
          }
        }
        
        // Check if PageSettings layout exists
        const hasPageSettings = this.availableLayouts.some(
          layout => layout.name === 'PageSettings' && layout.layout_type === 'page_settings'
        );
        
        if (!hasPageSettings) {
          console.log('Creating PageSettings layout since it does not exist');
          
          // Create default page settings
          const pageSettings = {
            settings: {
              activeTab: 'details',
              activeLayoutName: 'Default',
              activeLayoutId: null
            }
          };
          
          // Save to localStorage first
          localStorage.setItem(`diagram_layout_${pageId}_PageSettings`, JSON.stringify(pageSettings));
          
          // Then try to save to server
          try {
            const response = await axios.post('/api/save-diagram-layout', {
              page_id: pageId,
              name: 'PageSettings',
              layout_type: 'page_settings',
              layout_data: pageSettings
            });
            
            if (response.data.status === 'success') {
              console.log('Successfully created PageSettings layout');
              
              // Refresh available layouts
              await this.fetchAvailableLayouts(pageId);
            }
          } catch (saveError) {
            // If server save fails, that's okay - we still have localStorage
            console.log('Could not save PageSettings layout to server, using localStorage version');
          }
        }
      } catch (error) {
        console.error('Error initializing layouts:', error);
      }
    },
  }
}); 