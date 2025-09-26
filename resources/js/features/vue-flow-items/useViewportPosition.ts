import { ref, onMounted, onUnmounted } from 'vue';

export interface ViewportPosition {
  x: number;
  y: number;
}

export function useViewportPosition() {
  const position = ref<ViewportPosition>({ x: 0, y: 0 });

  const updatePosition = (event: MouseEvent) => {
    position.value = {
      x: event.clientX,
      y: event.clientY,
    };
  };

  onMounted(() => {
    window.addEventListener('mousemove', updatePosition);
  });

  onUnmounted(() => {
    window.removeEventListener('mousemove', updatePosition);
  });

  return {
    position,
  };
} 