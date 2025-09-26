import { ref } from 'vue';
import axios from 'axios';

export function useFolderPath() {
  const isLoading = ref(false);
  const error = ref<string | null>(null);
  const processingStatus = ref<string | null>(null);
  const filesProcessed = ref(0);
  
  /**
   * Gets the full path for a project folder
   * @param projectName The name of the project folder
   * @returns Promise with the folder path
   */
  const getFolderPath = async (projectName: string): Promise<string> => {
    if (!projectName) {
      error.value = 'No project selected';
      return '';
    }
    
    isLoading.value = true;
    error.value = null;
    
    try {
      // Use the correct API endpoint from ProjectFolderController
      const response = await axios.get(`/api/projects/${projectName}`);
      
      if (response.data.success && response.data.folder) {
        // Using folder_path if available, otherwise construct the default path
        return response.data.folder.folder_path || `C:\\Users\\emmah\\Herd\\${projectName}`;
      } else {
        error.value = response.data.message || 'Could not retrieve folder information';
        return '';
      }
    } catch (err) {
      console.error('Error fetching folder path:', err);
      error.value = 'Error retrieving folder path';
      return '';
    } finally {
      isLoading.value = false;
    }
  };
  
  /**
   * Clear the editing_filetrees_temp table for a specific project
   * @param projectFolderId The ID of the project folder
   */
  const clearTempFiletree = async (projectFolderId: number): Promise<void> => {
    try {
      processingStatus.value = "Clearing temporary filetree...";
      console.log("Clearing temporary filetree...");
      
      const response = await axios.post('/api/editing-filetree-temp/clear', {
        project_folder_id: projectFolderId
      });
      
      if (response.data.success) {
        console.log(`Cleared ${response.data.deleted_count} entries from temp filetree`);
      } else {
        console.warn('Failed to clear temp filetree:', response.data.message);
      }
    } catch (err) {
      console.error('Error clearing temp filetree:', err);
      // Don't set error.value here to avoid halting the process
    }
  };
  
  /**
   * Copy entries from editing_filetrees_temp to editing_filetrees table
   * @param projectFolderId The ID of the project folder
   * @returns Promise with the number of entries copied
   */
  const copyTempEntriesToEditingFiletree = async (projectFolderId: number): Promise<{copiedCount: number, deletedTempCount: number}> => {
    try {
      processingStatus.value = "Copying to editing filetree...";
      console.log("Copying to editing filetree...");
      
      const response = await axios.post('/api/editing-filetree/copy-from-temp', {
        project_folder_id: projectFolderId
      });
      
      if (response.data.success) {
        const copiedCount = response.data.copied_count || 0;
        const deletedTempCount = response.data.deleted_temp_count || 0;
        console.log(`Copied ${copiedCount} entries to editing filetree and cleaned up ${deletedTempCount} temp entries`);
        return { copiedCount, deletedTempCount };
      } else {
        throw new Error(response.data.message || 'Failed to copy entries');
      }
    } catch (err) {
      console.error('Error copying entries to editing filetree:', err);
      error.value = 'Error copying entries to editing filetree';
      return { copiedCount: 0, deletedTempCount: 0 };
    }
  };
  
  /**
   * Scan project directory and add file/folder entries to the editing_filetrees_temp table
   * @param projectName The name of the project folder
   */
  const scanProjectAndCreateTempEntries = async (projectName: string): Promise<void> => {
    if (!projectName) {
      error.value = 'No project selected';
      return;
    }
    
    isLoading.value = true;
    error.value = null;
    filesProcessed.value = 0;
    
    try {
      // Get folder path first
      processingStatus.value = "Reading project folder...";
      console.log("Reading project folder...");
      
      const folderPath = await getFolderPath(projectName);
      if (!folderPath) {
        throw new Error('Could not get folder path');
      }
      
      // Get project folder ID
      const projectResponse = await axios.get(`/api/project-folder/${projectName}`);
      if (!projectResponse.data.success || !projectResponse.data.folder || !projectResponse.data.folder.id) {
        throw new Error('Could not get project folder ID');
      }
      
      const projectFolderId = projectResponse.data.folder.id;
      
      // Clear existing temp entries for this project before starting
      await clearTempFiletree(projectFolderId);
      
      // Create new temp entries
      processingStatus.value = "Adding files/folders to temp tree...";
      console.log("Adding files/folders to temp tree...");
      
      await axios.post('/api/filetree/generate-selective', {
        project_folder: projectName
      });
      
      // Wait for a moment to ensure the entries are created
      await new Promise(resolve => setTimeout(resolve, 1000));
      
      // Get count of entries in temp table
      const countResponse = await axios.get(`/api/editing-filetree-temp/count/${projectFolderId}`);
      if (countResponse.data.success) {
        filesProcessed.value = countResponse.data.count || 0;
      }
      
      processingStatus.value = `Added ${filesProcessed.value} files/folders to temp tree`;
      console.log(`Added ${filesProcessed.value} files/folders to temp tree`);
      
      // Now copy from temp to main editing filetree table
      const { copiedCount, deletedTempCount } = await copyTempEntriesToEditingFiletree(projectFolderId);
      
      processingStatus.value = `Copied ${copiedCount} entries to editing filetree and cleaned up ${deletedTempCount} temp entries`;
      console.log(`Copied ${copiedCount} entries to editing filetree and cleaned up ${deletedTempCount} temp entries`);
      
      // After 3 seconds, clear the processing status
      setTimeout(() => {
        processingStatus.value = null;
      }, 3000);
      
    } catch (err) {
      console.error('Error scanning project and creating temp entries:', err);
      error.value = 'Error scanning project directory';
    } finally {
      isLoading.value = false;
    }
  };
  
  /**
   * Shows an alert with the project folder path 
   * @param projectName The name of the project folder
   */
  const showFolderPathAlert = async (projectName: string): Promise<void> => {
    if (!projectName) {
      alert('No project selected');
      return;
    }
    
    isLoading.value = true;
    processingStatus.value = "Reading project folder...";
    console.log("Reading project folder...");
    
    try {
      const folderPath = await getFolderPath(projectName);
      
      if (folderPath) {
        alert(`Folder Path: ${folderPath}`);
        processingStatus.value = `Found folder: ${folderPath}`;
        console.log(`Found folder: ${folderPath}`);
        
        // After 3 seconds, clear the processing status
        setTimeout(() => {
          processingStatus.value = null;
        }, 3000);
      } else {
        alert(error.value || 'Could not retrieve folder information');
      }
    } finally {
      isLoading.value = false;
    }
  };
  
  return {
    isLoading,
    error,
    processingStatus,
    filesProcessed,
    getFolderPath,
    showFolderPathAlert,
    scanProjectAndCreateTempEntries,
    clearTempFiletree
  };
} 