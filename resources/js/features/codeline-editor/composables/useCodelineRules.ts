import { ref } from 'vue';
import axios from 'axios';

export interface CodelineRule {
  id: number;
  name: string;
  description: string;
  pattern: string;
  language_id: number;
  is_active: boolean;
}

export interface CodelineProcessingOptions {
  skipBinaryFiles?: boolean;
  skipLargeFiles?: boolean;
  maxFileSize?: number;
  applyRules?: boolean;
  detectLanguage?: boolean;
}

export function useCodelineRules() {
  const rules = ref<CodelineRule[]>([]);
  const isLoadingRules = ref(false);
  const selectedRules = ref<number[]>([]);

  // Load available rules
  const loadRules = async () => {
    try {
      isLoadingRules.value = true;
      const response = await axios.get('/api/codelines/rules');
      rules.value = response.data.rules || [];
      return rules.value;
    } catch (error: any) {
      console.error('Error loading codeline rules:', error);
      return [];
    } finally {
      isLoadingRules.value = false;
    }
  };

  // Apply rules to process files in a project
  const processFilesWithRules = async (
    projectName: string, 
    options: CodelineProcessingOptions = {}
  ) => {
    const defaultOptions: CodelineProcessingOptions = {
      skipBinaryFiles: true,
      skipLargeFiles: true,
      maxFileSize: 5000000, // 5MB default
      applyRules: true,
      detectLanguage: true
    };

    const processingOptions = { ...defaultOptions, ...options };
    
    try {
      const response = await axios.post('/api/codelines/process-files', {
        project_folder: projectName,
        rule_ids: selectedRules.value.length > 0 ? selectedRules.value : undefined,
        options: processingOptions
      });
      
      return response.data;
    } catch (error: any) {
      console.error('Error processing files with rules:', error);
      throw error;
    }
  };

  // Toggle a rule selection
  const toggleRule = (ruleId: number) => {
    const index = selectedRules.value.indexOf(ruleId);
    if (index === -1) {
      selectedRules.value.push(ruleId);
    } else {
      selectedRules.value.splice(index, 1);
    }
  };

  // Clear all selected rules
  const clearSelectedRules = () => {
    selectedRules.value = [];
  };

  // Select all rules
  const selectAllRules = () => {
    selectedRules.value = rules.value.map(rule => rule.id);
  };

  return {
    rules,
    isLoadingRules,
    selectedRules,
    loadRules,
    processFilesWithRules,
    toggleRule,
    clearSelectedRules,
    selectAllRules
  };
} 