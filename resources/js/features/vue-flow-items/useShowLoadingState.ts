import { ref } from 'vue';

export function useShowLoadingState() {
  const isLoading = ref(false);
  const loadingMessage = ref('Loading...');

  const startLoading = (message?: string) => {
    isLoading.value = true;
    if (message) {
      loadingMessage.value = message;
    }
  };

  const stopLoading = () => {
    isLoading.value = false;
  };

  return {
    isLoading,
    loadingMessage,
    startLoading,
    stopLoading,
  };
} 