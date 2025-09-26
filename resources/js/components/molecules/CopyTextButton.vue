<script setup lang="ts">
import BaseCopyButton from '@/components/atoms/BaseCopyButton.vue';

interface Props {
  content: string;
  buttonLabel?: string;
  tooltip?: string;
}

const props = withDefaults(defineProps<Props>(), {
  buttonLabel: '',
  tooltip: 'Copy to clipboard'
});
</script>

<template>
  <BaseCopyButton 
    :text="content" 
    :successText="buttonLabel ? 'Copied!' : ''"
    variant="outline" 
    size="sm"
    :title="tooltip"
  >
    <span v-if="buttonLabel" class="ml-1">{{ buttonLabel }}</span>
  </BaseCopyButton>
</template> 