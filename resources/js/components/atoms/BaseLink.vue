<script setup lang="ts">
import { defineProps } from 'vue';
import { Link } from '@inertiajs/vue3';

// Define the basic props for Link (href, class)
const props = defineProps({
  href: {
    type: String,
    required: true
  },
  class: {
    type: String,
    default: ''
  }
});
</script>

<template>
  <Link :href="props.href" :class="props.class">
    <slot />
  </Link>
</template>
