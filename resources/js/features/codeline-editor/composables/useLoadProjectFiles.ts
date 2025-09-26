import { ref } from 'vue';
import axios from 'axios';
import { useToast } from 'primevue/usetoast';

export interface ProjectFile {
  id: number;
  name: string;
  path: string;
  project_folder_id: number;
  created_at?: string;
  updated_at?: string;
}

export function useLoadProjectFiles() {
  const projectFiles = ref<ProjectFile[]>([]);
  const isLoadingFiles = ref(false);
  const toast = useToast();
  
  const loadProjectFiles = async (projectName: string | null) => {
    if (!projectName) return;
    
    try {
      isLoadingFiles.value = true;
      
      // Fetch files for the selected project
      const response = await axios.get('/api/files', {
        params: { project_folder: projectName }
      });
      
      if (response.data.success) {
        projectFiles.value = response.data.files;
      } else {
        toast.add({
          severity: 'error',
          summary: 'Error',
          detail: response.data.message || 'Failed to load project files',
          life: 3000
        });
      }
    } catch (error: any) {
      console.error('Error loading project files:', error);
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to load project files',
        life: 3000
      });
    } finally {
      isLoadingFiles.value = false;
    }
  };
  
  return {
    projectFiles,
    isLoadingFiles,
    loadProjectFiles
  };
} 