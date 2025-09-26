import { ref } from 'vue';
import axios from 'axios';
import { useToast } from 'primevue/usetoast';

export interface Language {
  id: number;
  name: string;
  created_at?: string;
  updated_at?: string;
}

export function useLanguages() {
  const languages = ref<Language[]>([]);
  const isLoading = ref(false);
  const toast = useToast();
  
  // Load all languages
  const loadLanguages = async () => {
    try {
      isLoading.value = true;
      const response = await axios.get('/api/languages');
      languages.value = response.data.languages || [];
      return languages.value;
    } catch (error: any) {
      console.error('Error loading languages:', error);
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to load languages',
        life: 3000
      });
      return [];
    } finally {
      isLoading.value = false;
    }
  };
  
  // Create a new language
  const createLanguage = async (name: string) => {
    try {
      isLoading.value = true;
      const response = await axios.post('/api/languages', { name });
      
      if (response.data.success) {
        toast.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Language created successfully',
          life: 3000
        });
        
        // Reload languages after creating a new one
        await loadLanguages();
        return true;
      } else {
        throw new Error(response.data.message || 'Failed to create language');
      }
    } catch (error: any) {
      console.error('Error creating language:', error);
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to create language',
        life: 3000
      });
      return false;
    } finally {
      isLoading.value = false;
    }
  };
  
  // Update an existing language
  const updateLanguage = async (id: number, name: string) => {
    try {
      isLoading.value = true;
      const response = await axios.put(`/api/languages/${id}`, { name });
      
      if (response.data.success) {
        toast.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Language updated successfully',
          life: 3000
        });
        
        // Reload languages after updating
        await loadLanguages();
        return true;
      } else {
        throw new Error(response.data.message || 'Failed to update language');
      }
    } catch (error: any) {
      console.error('Error updating language:', error);
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to update language',
        life: 3000
      });
      return false;
    } finally {
      isLoading.value = false;
    }
  };
  
  // Delete a language
  const deleteLanguage = async (id: number) => {
    try {
      isLoading.value = true;
      const response = await axios.delete(`/api/languages/${id}`);
      
      if (response.data.success) {
        toast.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Language deleted successfully',
          life: 3000
        });
        
        // Reload languages after deleting
        await loadLanguages();
        return true;
      } else {
        throw new Error(response.data.message || 'Failed to delete language');
      }
    } catch (error: any) {
      console.error('Error deleting language:', error);
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to delete language',
        life: 3000
      });
      return false;
    } finally {
      isLoading.value = false;
    }
  };
  
  return {
    languages,
    isLoading,
    loadLanguages,
    createLanguage,
    updateLanguage,
    deleteLanguage
  };
} 