<script setup lang="ts">
import { ref, computed } from 'vue';
import axios from 'axios';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';

// Props
const props = defineProps({
  maxFileSize: {
    type: Number,
    default: 5, // 5MB by default
  },
  acceptedFileTypes: {
    type: Array as () => string[],
    default: () => ['*'], // Accept all file types by default
  },
  multiple: {
    type: Boolean,
    default: false,
  },
  endpoint: {
    type: String,
    default: '/api/upload',
  },
  compact: {
    type: Boolean,
    default: false, // Not compact by default
  }
});

// Emits
const emit = defineEmits([
  'upload-success', 
  'upload-error', 
  'upload-progress',
  'file-selected',
]);

// State variables
const isDragging = ref(false);
const files = ref<File[]>([]);
const fileInputRef = ref<HTMLInputElement | null>(null);
const uploading = ref(false);
const uploadProgress = ref(0);
const error = ref<string | null>(null);
const statusMessage = ref<string | null>(null);
const statusType = ref<'success' | 'error' | 'info'>('info');

// Computed properties
const formattedMaxFileSize = computed(() => {
  return `${props.maxFileSize} MB`;
});

const acceptedFileTypesText = computed(() => {
  if (props.acceptedFileTypes.includes('*')) {
    return 'All files';
  }
  return props.acceptedFileTypes.join(', ');
});

// Computed classes for compact mode
const dropzoneClasses = computed(() => {
  return {
    'border-blue-400 bg-blue-50': isDragging,
    'border-gray-300 bg-gray-50 hover:bg-gray-100': !isDragging,
    'p-6': !props.compact,
    'p-3': props.compact
  };
});

const iconClasses = computed(() => {
  return {
    'text-4xl mb-2': !props.compact,
    'text-2xl mb-1': props.compact
  };
});

const textClasses = computed(() => {
  return {
    'mb-1': !props.compact,
    'mb-0': props.compact,
    'text-sm': props.compact
  };
});

// Methods
const openFileDialog = () => {
  if (fileInputRef.value) {
    fileInputRef.value.click();
  }
};

const handleFileInputChange = (event: Event) => {
  const input = event.target as HTMLInputElement;
  if (input.files) {
    handleFiles(input.files);
  }
};

const handleDragEnter = (event: DragEvent) => {
  event.preventDefault();
  isDragging.value = true;
};

const handleDragLeave = (event: DragEvent) => {
  event.preventDefault();
  isDragging.value = false;
};

const handleDragOver = (event: DragEvent) => {
  event.preventDefault();
};

const handleDrop = (event: DragEvent) => {
  event.preventDefault();
  isDragging.value = false;
  if (event.dataTransfer?.files) {
    handleFiles(event.dataTransfer.files);
  }
};

const handleFiles = (fileList: FileList) => {
  // Clear previous errors
  error.value = null;
  statusMessage.value = null;
  
  // Convert FileList to array
  const newFiles = Array.from(fileList);
  
  // Validate file size
  const oversizedFiles = newFiles.filter(file => file.size > props.maxFileSize * 1024 * 1024);
  if (oversizedFiles.length > 0) {
    error.value = `Some files exceed the ${formattedMaxFileSize.value} limit`;
    return;
  }
  
  // Validate file types
  if (!props.acceptedFileTypes.includes('*')) {
    const invalidTypeFiles = newFiles.filter(file => {
      const fileExtension = '.' + file.name.split('.').pop()?.toLowerCase();
      return !props.acceptedFileTypes.some(type => 
        type.toLowerCase() === fileExtension || 
        type.toLowerCase() === file.type.toLowerCase()
      );
    });
    
    if (invalidTypeFiles.length > 0) {
      error.value = `Some files have invalid types. Accepted types: ${acceptedFileTypesText.value}`;
      return;
    }
  }
  
  // Handle single vs multiple files
  if (!props.multiple && newFiles.length > 1) {
    // If multiple is false, just take the first file
    files.value = [newFiles[0]];
  } else if (!props.multiple) {
    // Replace the existing file
    files.value = [newFiles[0]];
  } else {
    // Add to existing files
    files.value = [...files.value, ...newFiles];
  }
  
  // Emit file selected event
  emit('file-selected', props.multiple ? files.value : files.value[0]);
};

const removeFile = (index: number) => {
  files.value.splice(index, 1);
  emit('file-selected', props.multiple ? files.value : files.value[0] || null);
};

const clearFiles = () => {
  files.value = [];
  if (fileInputRef.value) {
    fileInputRef.value.value = '';
  }
  uploadProgress.value = 0;
  error.value = null;
  statusMessage.value = null;
  emit('file-selected', null);
};

const uploadFiles = async () => {
  if (files.value.length === 0) {
    error.value = 'No files selected';
    return;
  }
  
  try {
    uploading.value = true;
    error.value = null;
    statusMessage.value = 'Uploading...';
    statusType.value = 'info';
    
    const formData = new FormData();
    files.value.forEach((file) => {
      formData.append('files[]', file);
    });
    
    // Add additional data if needed
    // formData.append('additionalData', 'someValue');
    
    const response = await axios.post(props.endpoint, formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
      onUploadProgress: (progressEvent) => {
        // Calculate and update progress
        if (progressEvent.total) {
          const progress = Math.round((progressEvent.loaded * 100) / progressEvent.total);
          uploadProgress.value = progress;
          emit('upload-progress', progress);
        }
      },
    });
    
    if (response.data.success) {
      statusMessage.value = 'Files uploaded successfully';
      statusType.value = 'success';
      emit('upload-success', response.data);
      
      // Auto-clear the files after successful upload
      clearFiles();
    } else {
      statusMessage.value = response.data.message || 'Upload failed';
      statusType.value = 'error';
      emit('upload-error', response.data);
    }
  } catch (err: any) {
    console.error('Error uploading files:', err);
    statusMessage.value = err.response?.data?.message || 'Upload failed';
    statusType.value = 'error';
    error.value = err.message;
    emit('upload-error', err);
  } finally {
    uploading.value = false;
  }
};
</script>

<template>
  <div class="file-uploader" :class="{ 'compact': compact }">
    <!-- Dropzone Area -->
    <div
      class="dropzone-container border-2 border-dashed rounded-lg flex flex-col items-center justify-center cursor-pointer"
      :class="dropzoneClasses"
      @dragenter="handleDragEnter"
      @dragleave="handleDragLeave"
      @dragover="handleDragOver"
      @drop="handleDrop"
      @click="openFileDialog"
    >
      <!-- Hidden File Input -->
      <input
        ref="fileInputRef"
        type="file"
        class="hidden"
        :multiple="multiple"
        :accept="props.acceptedFileTypes.includes('*') ? undefined : props.acceptedFileTypes.join(',')"
        @change="handleFileInputChange"
      />
      
      <!-- Upload Icon -->
      <div class="text-gray-400" :class="iconClasses">
        <font-awesome-icon icon="cloud-upload-alt" />
      </div>
      
      <!-- Upload Instructions -->
      <p class="text-center" :class="textClasses">
        <span class="font-medium">Click to upload</span> or drag and drop
      </p>
      <p class="text-xs text-gray-500 text-center">
        {{ acceptedFileTypesText }} (max {{ formattedMaxFileSize }})
      </p>
    </div>
    
    <!-- File List -->
    <div v-if="files.length > 0" class="mt-4">
      <div class="text-sm font-medium mb-2">Selected Files:</div>
      <ul class="divide-y divide-gray-200 border rounded-md">
        <li 
          v-for="(file, index) in files" 
          :key="index"
          class="flex items-center justify-between py-2 px-3 hover:bg-gray-50"
        >
          <div class="flex items-center">
            <span class="mr-2 text-gray-500">
              <font-awesome-icon icon="file" />
            </span>
            <div>
              <div class="font-medium text-sm">{{ file.name }}</div>
              <div class="text-xs text-gray-500">{{ (file.size / 1024).toFixed(1) }} KB</div>
            </div>
          </div>
          <button 
            type="button"
            class="text-red-500 hover:text-red-700"
            @click.stop="removeFile(index)"
            title="Remove file"
          >
            <font-awesome-icon icon="times-circle" />
          </button>
        </li>
      </ul>
    </div>
    
    <!-- Error Message -->
    <div v-if="error" class="mt-3 p-2 text-sm text-red-600 bg-red-50 rounded-md">
      {{ error }}
    </div>
    
    <!-- Status Message -->
    <div 
      v-if="statusMessage" 
      class="mt-3 p-2 text-sm rounded-md"
      :class="{
        'bg-green-50 text-green-600': statusType === 'success',
        'bg-red-50 text-red-600': statusType === 'error',
        'bg-blue-50 text-blue-600': statusType === 'info'
      }"
    >
      {{ statusMessage }}
    </div>
    
    <!-- Progress Bar (visible during upload) -->
    <div v-if="uploading" class="mt-3">
      <div class="relative pt-1">
        <div class="text-xs text-gray-500 mb-1">
          Uploading: {{ uploadProgress }}%
        </div>
        <div class="overflow-hidden h-2 text-xs flex rounded bg-gray-200">
          <div
            class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-blue-500"
            :style="{ width: `${uploadProgress}%` }"
          ></div>
        </div>
      </div>
    </div>
    
    <!-- Action Buttons -->
    <div class="flex gap-2 mt-4">
      <button
        type="button"
        :class="[
          'bg-blue-500 hover:bg-blue-600 text-white rounded-md flex items-center justify-center disabled:opacity-50 disabled:cursor-not-allowed',
          compact ? 'px-3 py-1.5 text-sm' : 'px-4 py-2'
        ]"
        :disabled="files.length === 0 || uploading"
        @click="uploadFiles"
      >
        <font-awesome-icon v-if="uploading" icon="spinner" class="animate-spin mr-2" />
        <span>{{ uploading ? 'Uploading...' : 'Upload' }}</span>
      </button>
      
      <button
        v-if="files.length > 0"
        type="button"
        :class="[
          'bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-md disabled:opacity-50 disabled:cursor-not-allowed',
          compact ? 'px-3 py-1.5 text-sm' : 'px-4 py-2'
        ]"
        :disabled="uploading"
        @click="clearFiles"
      >
        Clear
      </button>
    </div>
  </div>
</template>

<style scoped>
.dropzone-container {
  transition: all 0.2s ease;
}

.compact .dropzone-container {
  min-height: 100px;
}

.compact .file-uploader button {
  font-size: 0.875rem;
}
</style> 