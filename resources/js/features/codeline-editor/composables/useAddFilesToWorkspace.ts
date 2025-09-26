import { ref } from 'vue';
import axios from 'axios';
import { useToast } from 'primevue/usetoast';
import { useCodelineRules, type CodelineProcessingOptions } from './useCodelineRules';

export interface AddFilesOptions {
  processingOptions?: CodelineProcessingOptions;
  useRules?: boolean;
}

export function useAddFilesToWorkspace() {
  const isLoading = ref(false);
  const toast = useToast();
  const { selectedRules, processFilesWithRules } = useCodelineRules();
  
  const addFilesToWorkspace = async (
    projectName: string | null, 
    options: AddFilesOptions = {}
  ) => {
    if (!projectName) {
      toast.add({
        severity: 'warn',
        summary: 'Warning',
        detail: 'Please select a project first',
        life: 3000
      });
      return null;
    }

    try {
      isLoading.value = true;
      
      // First generate the selective file tree
      const response = await axios.post('/api/filetree/generate-selective', {
        project_folder: projectName
      });

      if (!response.data.success) {
        throw new Error(response.data.message || 'Failed to add files to workspace');
      }
      
      // Now process the files to add their contents to the codelines table
      // Using the rules-based processor if rules are enabled
      let processResult;
      
      if (options.useRules) {
        processResult = await processFilesWithRules(
          projectName, 
          options.processingOptions
        );
      } else {
        // Use the standard processor without rules
        processResult = await axios.post('/api/codelines/process-files', {
          project_folder: projectName
        });
        processResult = processResult.data;
      }
      
      if (!processResult.success) {
        console.warn('Files added to workspace but processing file contents failed:', processResult.message);
        toast.add({
          severity: 'info',
          summary: 'Partial Success',
          detail: 'Files added to workspace but some content processing failed',
          life: 5000
        });
      } else {
        const rulesApplied = processResult.rulesApplied || 0;
        const rulesMessage = rulesApplied > 0 
          ? ` Applied ${rulesApplied} rules.` 
          : '';
          
        toast.add({
          severity: 'success',
          summary: 'Success',
          detail: `Files added to workspace. Processed ${processResult.linesAdded} lines of code.${rulesMessage}`,
          life: 3000
        });
      }
      
      return response.data.filetree;
    } catch (error: any) {
      console.error('Error adding files to workspace:', error);
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to add files to workspace',
        life: 3000
      });
      return null;
    } finally {
      isLoading.value = false;
    }
  };
  
  return {
    isLoading,
    addFilesToWorkspace,
    selectedRules
  };
} 