<script setup lang="ts">
import { ref, computed, onUnmounted } from 'vue';

interface Props {
  text: string;
  successText?: string;
  size?: 'sm' | 'md' | 'lg';
  variant?: 'primary' | 'secondary' | 'outline' | 'ghost';
}

// Default props
const props = withDefaults(defineProps<Props>(), {
  successText: '',
  size: 'sm',
  variant: 'ghost'
});

// Track copy success state
const copied = ref(false);
const timeout = ref<number | null>(null);

// Classes for the button based on variant and size
const buttonClasses = computed(() => {
  const baseClasses = 'rounded flex items-center justify-center transition-all focus:outline-none';
  
  const variantClasses = {
    primary: 'bg-primary hover:bg-primary/90 text-white',
    secondary: 'bg-secondary hover:bg-secondary/90 text-white',
    outline: 'border border-gray-300 hover:bg-gray-50 text-gray-700',
    ghost: 'text-gray-500 hover:bg-gray-100 hover:text-gray-700'
  };
  
  const sizeClasses = {
    sm: 'w-6 h-6 min-w-[1.5rem] min-h-[1.5rem]',
    md: 'w-8 h-8 min-w-[2rem] min-h-[2rem]',
    lg: 'w-10 h-10 min-w-[2.5rem] min-h-[2.5rem]'
  };
  
  return `${baseClasses} ${variantClasses[props.variant]} ${sizeClasses[props.size]}`;
});

// Icon size that scales with button size
const iconSize = computed(() => {
  const sizes = {
    sm: 'h-3 w-3',
    md: 'h-4 w-4',
    lg: 'h-5 w-5'
  };
  
  return sizes[props.size];
});

// Handle copy functionality
const copyToClipboard = async () => {
  try {
    await navigator.clipboard.writeText(props.text);
    copied.value = true;
    
    // Clear any existing timeout
    if (timeout.value) {
      clearTimeout(timeout.value);
    }
    
    // Reset copied state after 2 seconds
    timeout.value = window.setTimeout(() => {
      copied.value = false;
    }, 2000);
  } catch (err) {
    console.error('Failed to copy text: ', err);
    // Could emit an error event here
  }
};

// Clean up on component unmount
onUnmounted(() => {
  if (timeout.value) {
    clearTimeout(timeout.value);
  }
});
</script>

<template>
  <button 
    :class="buttonClasses"
    @click="copyToClipboard"
    type="button"
    :title="copied ? 'Copied to clipboard' : 'Copy to clipboard'"
  >
    <!-- Copy icon when not copied -->
    <svg 
      v-if="!copied" 
      xmlns="http://www.w3.org/2000/svg" 
      :class="iconSize" 
      fill="none" 
      viewBox="0 0 24 24" 
      stroke="currentColor"
    >
      <path 
        stroke-linecap="round" 
        stroke-linejoin="round" 
        stroke-width="2" 
        d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3" 
      />
    </svg>
    
    <!-- Check icon when copied -->
    <svg 
      v-else 
      xmlns="http://www.w3.org/2000/svg" 
      :class="[iconSize, 'text-green-500']" 
      fill="none" 
      viewBox="0 0 24 24" 
      stroke="currentColor"
    >
      <path 
        stroke-linecap="round" 
        stroke-linejoin="round" 
        stroke-width="2" 
        d="M5 13l4 4L19 7" 
      />
    </svg>
    
    <!-- Optional slot for button content -->
    <slot></slot>
    
    <!-- Optional success text that only shows when copied -->
    <span v-if="copied && successText" class="ml-1 text-xs text-green-500">{{ successText }}</span>
  </button>
</template> 