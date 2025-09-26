import axios from 'axios';
import { ref } from 'vue';

// State variables
const loading = ref(false);
const error = ref(null);

/**
 * Generate a file tree for a project folder
 * @param {string} projectFolder - The name of the project folder
 * @returns {Promise<object>} - The response data
 */
const generateFileTree = async (projectFolder) => {
  if (!projectFolder) {
    throw new Error('Project folder name is required');
  }
  
  try {
    loading.value = true;
    error.value = null;
    
    const response = await axios.post('/api/filetree/generate', {
      project_folder: projectFolder
    });
    
    return response.data;
  } catch (err) {
    console.error('Error generating file tree:', err);
    error.value = err.message || 'Failed to generate file tree';
    throw err;
  } finally {
    loading.value = false;
  }
};

/**
 * Get a file tree for a project folder, optionally generating it if it doesn't exist
 * @param {string} projectFolder - The name of the project folder
 * @param {boolean} generateIfMissing - Whether to generate the tree if it doesn't exist
 * @returns {Promise<object>} - The response data
 */
const getFileTree = async (projectFolder, generateIfMissing = false) => {
  if (!projectFolder) {
    throw new Error('Project folder name is required');
  }
  
  try {
    loading.value = true;
    error.value = null;
    
    const response = await axios.get('/api/filetree/get', {
      params: {
        project_folder: projectFolder,
        generate_if_missing: generateIfMissing ? true : false
      }
    });
    
    return response.data;
  } catch (err) {
    console.error('Error getting file tree:', err);
    error.value = err.message || 'Failed to get file tree';
    throw err;
  } finally {
    loading.value = false;
  }
};

/**
 * Delete a file tree for a project folder
 * @param {string} projectFolder - The name of the project folder
 * @returns {Promise<object>} - The response data
 */
const deleteFileTree = async (projectFolder) => {
  if (!projectFolder) {
    throw new Error('Project folder name is required');
  }
  
  try {
    loading.value = true;
    error.value = null;
    
    const response = await axios.delete('/api/filetree/delete', {
      params: {
        project_folder: projectFolder
      }
    });
    
    return response.data;
  } catch (err) {
    console.error('Error deleting file tree:', err);
    error.value = err.message || 'Failed to delete file tree';
    throw err;
  } finally {
    loading.value = false;
  }
};

/**
 * Get all file trees for a project folder
 * @param {string} projectFolder - The name of the project folder
 * @returns {Promise<object>} - The response data
 */
const getAllFileTreesForProject = async (projectFolder) => {
  if (!projectFolder) {
    throw new Error('Project folder name is required');
  }
  
  try {
    loading.value = true;
    error.value = null;
    
    const response = await axios.get('/api/filetree/project/all', {
      params: {
        project_folder: projectFolder
      }
    });
    
    return response.data;
  } catch (err) {
    console.error('Error getting all file trees:', err);
    error.value = err.message || 'Failed to get all file trees';
    throw err;
  } finally {
    loading.value = false;
  }
};

/**
 * Get a specific file tree by ID
 * @param {number} id - The ID of the file tree
 * @returns {Promise<object>} - The response data
 */
const getFileTreeById = async (id) => {
  if (!id) {
    throw new Error('File tree ID is required');
  }
  
  try {
    loading.value = true;
    error.value = null;
    
    const response = await axios.get(`/api/filetree/id/${id}`);
    
    return response.data;
  } catch (err) {
    console.error('Error getting file tree by ID:', err);
    error.value = err.message || 'Failed to get file tree';
    throw err;
  } finally {
    loading.value = false;
  }
};

// Helper functions
/**
 * Transform file tree data to add UI state properties
 * @param {Array} nodes - The file tree nodes
 * @returns {Array} - The transformed nodes
 */
const transformFileTreeData = (nodes) => {
  if (!Array.isArray(nodes)) return [];
  
  return nodes.map(node => {
    // Add expanded property for directories
    if (node.type === 'directory') {
      node.expanded = false;
      if (node.children) {
        node.children = transformFileTreeData(node.children);
      }
    }
    return node;
  });
};

export {
  loading,
  error,
  generateFileTree,
  getFileTree,
  deleteFileTree,
  getAllFileTreesForProject,
  getFileTreeById,
  transformFileTreeData
};
