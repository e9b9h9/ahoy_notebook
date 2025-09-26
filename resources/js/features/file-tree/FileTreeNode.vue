<template>
  <ul class="list-none pl-6 mt-1">
    <li v-for="(node, index) in nodes" :key="index" class="mb-2">
      <div 
        class="flex items-center hover:bg-gray-100 p-1 rounded group"
      >
        <span class="cursor-pointer mr-2" @click="handleClick(node)">
          <font-awesome-icon 
            :icon="node.type === 'directory' ? (node.expanded ? 'folder-open' : 'folder') : 'file'" 
            :class="node.type === 'directory' ? 'text-yellow-500' : getFileIconColor(node)"
          />
        </span>
        <span class="text-sm truncate cursor-pointer" :title="node.path" @click="handleClick(node)">{{ node.name }}</span>
        
        <!-- Show file size for files -->
        <span v-if="node.type === 'file'" class="ml-auto text-xs text-gray-400">
          {{ formatFileSize(node.size) }}
        </span>
        
        <!-- Copy button - shown on hover -->
        <button 
          @click.stop="copyNodeStructure(node)"
          class="ml-2 p-1 text-gray-500 hover:text-blue-600 hidden group-hover:block" 
          title="Copy file structure"
        >
          <font-awesome-icon icon="edit" class="text-xs" />
        </button>
      </div>
      
      <!-- Recursive rendering for deeper levels -->
      <file-tree-node 
        v-if="node.type === 'directory' && node.expanded && node.children" 
        :nodes="node.children" 
        :level="level + 1"
        @toggle="toggleNode"
        @node-click="handleNodeClick"
      />
    </li>
  </ul>
</template>

<script setup>
import { defineProps, defineEmits, ref } from 'vue';
// Import itself for recursive rendering
import FileTreeNode from './FileTreeNode.vue';

// Props
const props = defineProps({
  nodes: {
    type: Array,
    required: true
  },
  level: {
    type: Number,
    default: 0
  }
});

// Emits
const emit = defineEmits(['toggle', 'node-click']);

// Track copy success message
const copyStatus = ref('');

// Handle click on a node
const handleClick = (node) => {
  // Toggle expanded state for directories directly in this component
  if (node.type === 'directory') {
    node.expanded = !node.expanded;
    console.log(`FileTreeNode toggled: ${node.path}, expanded: ${node.expanded}`);
  }
  
  // Emit events to parent
  emit('toggle', node);
  emit('node-click', node);
};

// Re-emit toggle event from child components
const toggleNode = (node) => {
  console.log(`Propagating toggle for: ${node.path}`);
  emit('toggle', node);
};

// Re-emit node-click event from child components
const handleNodeClick = (node) => {
  console.log(`Propagating node-click for: ${node.path}`);
  emit('node-click', node);
};

// Generate tree structure text recursively
const generateTreeText = (node, indent = 0) => {
  // Generate indentation based on level
  const spaces = ' '.repeat(indent * 2);
  
  // Base line for this node
  let result = `${spaces}${node.name}${node.type === 'directory' ? '/' : ''}\n`;
  
  // For directories, add all children recursively
  if (node.type === 'directory' && node.children && node.children.length > 0) {
    result += node.children.map(child => generateTreeText(child, indent + 1)).join('');
  }
  
  return result;
};

// Copy node structure to clipboard
const copyNodeStructure = async (node) => {
  try {
    // Generate the tree text
    const treeText = generateTreeText(node);
    
    // Copy to clipboard
    await navigator.clipboard.writeText(treeText);
    
    // Show success message
    console.log('Tree structure copied to clipboard:', treeText);
    
    // Show brief visual feedback
    const originalIcon = node.type === 'directory' ? (node.expanded ? 'folder-open' : 'folder') : 'file';
    const originalColor = node.type === 'directory' ? 'text-yellow-500' : getFileIconColor(node);
    
    // Flash a success message
    alert(`File structure copied to clipboard!`);
  } catch (err) {
    console.error('Failed to copy tree structure:', err);
    alert('Failed to copy structure. See console for details.');
  }
};

// Helper to get icon color based on file extension
const getFileIconColor = (node) => {
  if (node.type !== 'file') return 'text-gray-500';
  
  const extension = node.extension?.toLowerCase();
  
  // Color mapping based on file type
  const colorMap = {
    // Code files
    js: 'text-yellow-600',
    ts: 'text-blue-600',
    jsx: 'text-blue-400',
    tsx: 'text-blue-500',
    vue: 'text-green-500',
    php: 'text-purple-500',
    css: 'text-blue-400',
    scss: 'text-pink-500',
    html: 'text-orange-500',
    
    // Config files
    json: 'text-gray-600',
    md: 'text-gray-700',
    yml: 'text-gray-600',
    yaml: 'text-gray-600',
    
    // Images
    jpg: 'text-orange-400',
    jpeg: 'text-orange-400',
    png: 'text-green-400',
    gif: 'text-purple-400',
    svg: 'text-orange-500',
    
    // Other
    pdf: 'text-red-500',
    doc: 'text-blue-600',
    docx: 'text-blue-600',
    xls: 'text-green-600',
    xlsx: 'text-green-600',
  };
  
  return extension && colorMap[extension] ? colorMap[extension] : 'text-gray-500';
};

// Format file size (bytes to KB, MB, etc.)
const formatFileSize = (bytes) => {
  if (bytes === undefined || bytes === null) return '';
  
  const units = ['B', 'KB', 'MB', 'GB'];
  let size = bytes;
  let unitIndex = 0;
  
  while (size >= 1024 && unitIndex < units.length - 1) {
    size /= 1024;
    unitIndex++;
  }
  
  return `${size.toFixed(size < 10 && unitIndex > 0 ? 1 : 0)} ${units[unitIndex]}`;
};
</script>

<style scoped>
/* Add any specific styles for the file tree node here */
.group:hover {
  background-color: #f3f4f6;
}

/* Ensure button appears properly on hover */
.group:hover .hidden {
  display: block;
}
</style> 