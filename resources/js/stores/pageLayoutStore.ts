import { defineStore } from 'pinia';
import axios from 'axios';
import { useDiagramLayoutStore } from './diagramLayoutStore';

// Page layout settings interface
interface PageLayoutSettings {
  activeTab: string;
  activeLayoutName: string;
  activeLayoutId?: number | null;
}

export const usePageLayoutStore = defineStore('pageLayout', {
  state: () => ({
    // Default page settings
    settings: {
      activeTab: 'details',
      activeLayoutName: 'Default',
      activeLayoutId: null
    } as PageLayoutSettings,
    // Status messages
    status: {
      saving: false,
      loading: false,
      error: null as string | null
    }
  }),

  actions: {
    /**
     * Save the page layout settings
     */
    async savePageLayout(pageId: string): Promise<void> {
      this.status.saving = true;
      this.status.error = null;
      
      try {
        // Get current layout ID from diagram store if available
        const diagramStore = useDiagramLayoutStore();
        if (diagramStore.activeLayout && diagramStore.activeLayout.id) {
          this.settings.activeLayoutId = diagramStore.activeLayout.id;
        }
        
        // Save to server
        const response = await axios.post('/api/save-diagram-layout', {
          page_id: pageId,
          layout_type: 'page_settings',
          name: 'PageSettings',
          layout_data: { settings: this.settings }
        });
        
        if (response.data.status === 'success') {
          console.log('Saved page settings:', this.settings);
          
          // Save to localStorage as backup
          localStorage.setItem(`page_layout_${pageId}`, JSON.stringify(this.settings));
        } else {
          throw new Error('Failed to save page layout settings');
        }
      } catch (error) {
        console.error('Error saving page layout:', error);
        this.status.error = error instanceof Error ? error.message : 'Error saving page layout';
      } finally {
        this.status.saving = false;
      }
    },
    
    /**
     * Load the page layout settings
     */
    async loadPageLayout(pageId: string): Promise<PageLayoutSettings | null> {
      this.status.loading = true;
      this.status.error = null;
      
      try {
        // Try to load from server
        const response = await axios.get('/api/get-diagram-layout', {
          params: {
            page_id: pageId,
            name: 'PageSettings'
          }
        });
        
        if (response.data.status === 'success' && response.data.data.layout) {
          const layoutData = response.data.data.layout;
          
          let loadedSettings = null;
          
          // Update the store state - handle both direct settings and settings inside layout_data
          if (layoutData.settings) {
            loadedSettings = layoutData.settings;
          } else if (layoutData.layout_data && layoutData.layout_data.settings) {
            loadedSettings = layoutData.layout_data.settings;
          }
          
          if (loadedSettings) {
            // Apply loaded settings to our store state
            this.settings = {
              ...this.settings,
              ...loadedSettings
            };
            
            // Make sure we have a valid activeLayoutName - for backward compatibility
            if (!this.settings.activeLayoutName) {
              this.settings.activeLayoutName = 'Default';
            }
            
            // Load the specified layout - prefer ID if available
            const diagramStore = useDiagramLayoutStore();
            
            if (this.settings.activeLayoutId) {
              // If we have an ID, use it (this is more reliable)
              await diagramStore.loadLayout(pageId, this.settings.activeLayoutId);
            } 
            else if (this.settings.activeLayoutName && this.settings.activeLayoutName !== 'Default') {
              // Fallback to name-based loading for backwards compatibility
              
              // First update the diagramStore's active layout name
              diagramStore.setActiveLayout(
                this.settings.activeLayoutName, 
                this.settings.activeLayoutName === 'Default' ? 'default_table_node_layout' : 'table_node_layout'
              );
                
              // Then load the actual layout data
              await diagramStore.loadLayout(pageId, this.settings.activeLayoutName);
            }
            
            // Save to localStorage as backup
            localStorage.setItem(`page_layout_${pageId}`, JSON.stringify(this.settings));
            
            return this.settings;
          }
        }
        
        // Try to load from localStorage as fallback
        const storedSettings = localStorage.getItem(`page_layout_${pageId}`);
        if (storedSettings) {
          this.settings = JSON.parse(storedSettings);
          return this.settings;
        }
        
        return null;
      } catch (error) {
        console.error('Error loading page layout:', error);
        this.status.error = error instanceof Error ? error.message : 'Error loading page layout';
        
        // Try localStorage as fallback
        try {
          const storedSettings = localStorage.getItem(`page_layout_${pageId}`);
          if (storedSettings) {
            this.settings = JSON.parse(storedSettings);
            return this.settings;
          }
        } catch (e) {
          console.error('Error loading from localStorage:', e);
        }
        
        return null;
      } finally {
        this.status.loading = false;
      }
    },
    
    /**
     * Update active tab setting
     */
    setActiveTab(tab: string) {
      this.settings.activeTab = tab;
    },
    
    /**
     * Update active layout name
     */
    setActiveLayoutName(layoutName: string) {
      this.settings.activeLayoutName = layoutName;
    },
    
    /**
     * Update active layout ID
     */
    setActiveLayoutId(layoutId: number | null) {
      this.settings.activeLayoutId = layoutId;
    }
  }
}); 