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

// Check if we're in icon-only mode (no text, no success text)
const isIconOnly = computed(() => {
  // No slot content and no success text means icon-only
  return !props.successText;
});

// Classes for the button based on variant and size
const buttonClasses = computed(() => {
  const baseClasses = 'rounded flex items-center justify-center transition-all focus:outline-none';
  
  const variantClasses = {
    primary: 'bg-primary hover:bg-primary/90 text-white',
    secondary: 'bg-secondary hover:bg-secondary/90 text-white',
    outline: 'border border-gray-300 hover:bg-gray-50 text-gray-700',
    ghost: 'text-gray-500 hover:bg-gray-100 hover:text-gray-700'
  };
  
  // Determine size class based on whether it's icon-only or has text
  const sizeClasses = isIconOnly.value 
    ? {
        sm: 'w-6 h-6 min-w-[1.5rem] min-h-[1.5rem]',
        md: 'w-8 h-8 min-w-[2rem] min-h-[2rem]',
        lg: 'w-10 h-10 min-w-[2.5rem] min-h-[2.5rem]'
      }
    : {
        sm: 'h-7 px-2 text-xs',
        md: 'h-8 px-3 text-sm',
        lg: 'h-10 px-4 text-base'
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

// Determine if the icon needs margin
const iconMargin = computed(() => {
  return isIconOnly.value ? '' : 'mr-1';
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
    :title="copied ? 'All copied to clipboard' : 'Copy all to clipboard'"
  >
    <!-- Copy all icon when not copied -->
    <svg 
      v-if="!copied" 
      xmlns="http://www.w3.org/2000/svg" 
      :class="[iconSize, iconMargin]" 
      fill="none" 
      viewBox="0 0 24 24" 
      stroke="currentColor"
    >
      <path 
        stroke-linecap="round" 
        stroke-linejoin="round" 
        stroke-width="2" 
        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
      />
    </svg>
    
    <!-- Check icon when copied -->
    <svg 
      v-else 
      xmlns="http://www.w3.org/2000/svg" 
      :class="[iconSize, 'text-green-500', iconMargin]" 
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
    
    <!-- Button text (only shown if not in icon-only mode) -->
    <span v-if="!copied && !isIconOnly">
      <slot></slot>
    </span>
    <span v-else-if="copied && successText" class="text-green-500">
      {{ successText }}
    </span>
  </button>
</template> 