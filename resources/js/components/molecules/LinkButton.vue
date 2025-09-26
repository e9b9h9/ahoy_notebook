<script setup lang="ts">
import { defineProps } from 'vue';
import BaseLink from '../atoms/BaseLink.vue'; // Import the base Link component

// Define additional props if needed for customization (text, icon, etc.)
const props = defineProps({
  text: {
    type: String,
    required: true
  },
  href: {
    type: String,
    required: true
  },
  class: {
    type: String,
    default: 'inline-flex items-center px-4 py-2 bg-primary hover:bg-primary/90 text-primary-foreground font-medium rounded-lg transition-colors duration-150 ease-in-out'
  }
});
</script>

<template>
  <!-- Use BaseLink and pass custom classes and other props -->
  <BaseLink :href="props.href" :class="props.class">
    <span>{{ props.text }}</span>
  </BaseLink>
</template>
