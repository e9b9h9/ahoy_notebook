import { ref } from 'vue';

interface ErrorMessageOptions {
  title?: string;
  message: string;
  suggestion?: string;
}

export function useShowErrorMessage() {
  const error = ref<ErrorMessageOptions>({
    title: 'Error',
    message: '',
    suggestion: 'Please try again or contact support if the problem persists.',
  });

  const setError = (options: ErrorMessageOptions) => {
    error.value = {
      title: options.title || 'Error',
      message: options.message,
      suggestion: options.suggestion || 'Please try again or contact support if the problem persists.',
    };
  };

  const clearError = () => {
    error.value = {
      title: 'Error',
      message: '',
      suggestion: 'Please try again or contact support if the problem persists.',
    };
  };

  return {
    error,
    setError,
    clearError,
  };
} 