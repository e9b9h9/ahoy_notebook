import { ref } from 'vue';
import axios from 'axios';
import { useToast } from 'primevue/usetoast';

export function useCreateAction() {
  const actionText = ref('');
  const isCreatingAction = ref(false);
  const toast = useToast();
  
  const createAction = async (projectName: string | null) => {
    if (!actionText.value.trim()) {
      toast.add({
        severity: 'warn',
        summary: 'Warning',
        detail: 'Please enter an action description',
        life: 3000
      });
      return false;
    }

    if (!projectName) {
      toast.add({
        severity: 'warn',
        summary: 'Warning',
        detail: 'Please select a project first',
        life: 3000
      });
      return false;
    }

    try {
      isCreatingAction.value = true;
      
      // First get the project folder ID
      const projectResponse = await axios.get(`/api/projects/${projectName}`);
      if (!projectResponse.data.success || !projectResponse.data.folder) {
        throw new Error('Could not find project folder');
      }
      const projectFolderId = projectResponse.data.folder.id;
      
      // Create the action
      const response = await axios.post('/api/actions', {
        name: actionText.value,
        project_folder_id: projectFolderId
      });

      if (response.data.success) {
        toast.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Action created successfully',
          life: 3000
        });
        
        // Clear the input field
        actionText.value = '';
        return true;
      } else {
        throw new Error(response.data.message || 'Failed to create action');
      }
    } catch (error: any) {
      console.error('Error creating action:', error);
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to create action',
        life: 3000
      });
      return false;
    } finally {
      isCreatingAction.value = false;
    }
  };
  
  return {
    actionText,
    isCreatingAction,
    createAction
  };
} 