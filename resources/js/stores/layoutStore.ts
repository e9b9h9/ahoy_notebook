import { defineStore } from 'pinia';

// Define types for the layout store
interface TableVisibility {
  [tableId: string]: boolean;
}

export const useLayoutStore = defineStore('layout', {
  state: () => ({
    // Hidden tables by ID
    hiddenTables: {} as TableVisibility,
  }),

  actions: {
    /**
     * Toggle visibility of a table
     */
    toggleTableVisibility(tableId: string) {
      this.hiddenTables[tableId] = !this.hiddenTables[tableId];
    },

    /**
     * Check if a node is hidden
     */
    isNodeHidden(nodeId: string): boolean {
      return !!this.hiddenTables[nodeId];
    },

    /**
     * Show all tables
     */
    showAllTables() {
      this.hiddenTables = {};
    },

    /**
     * Hide all tables
     */
    hideAllTables(tableIds: string[]) {
      const newHiddenTables: TableVisibility = {};
      tableIds.forEach(id => {
        newHiddenTables[id] = true;
      });
      this.hiddenTables = newHiddenTables;
    }
  }
}); 