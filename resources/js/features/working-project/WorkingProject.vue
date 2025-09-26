<template>
  <div class="p-4">
    <!-- Content for WorkingProject component -->
    <h2 class="text-xl font-bold mb-4">Working Project Component</h2>
    
    <div class="mb-1">
      <label for="project-autocomplete" class="block mb-0 font-medium">Select Project:</label>
      <AutoComplete 
        id="project-autocomplete" 
        v-model="value" 
        dropdown 
        dropdownMode="blank"
        :suggestions="items" 
        @complete="search"
        @item-select="onProjectSelect"
        @dropdown-click="onDropdownClick"
        placeholder="Type to search projects"
        class="w-full" />
    </div>
    
    <div v-if="value" class="mt-0 p-0 bg-gray-100 rounded-md p-2">
      <p class="font-medium">Selected Folder: <span class="font-bold text-primary">"{{ value }}"</span></p>
      
      <!-- Status message -->
      <div v-if="statusMessage" :class="['mt-2 p-2 rounded', statusSuccess ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700']">
        <p>{{ statusMessage }}</p>
      </div>
      
      <!-- Simplified status indicator -->
      <div v-else class="mt-2 p-2 bg-blue-100 text-blue-700 rounded">
        <p class="font-bold">Working with project: "{{ value }}"</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, watch, ref } from 'vue';
// import statement for the old working project select util
// import { value, items, tableExists, tableCheckLoading, loadFolders, search, checkTableExists } from '@/features/working-project/workingproject.select.util.js';
import { loadFolders, search, handleDropdownClick, value, items } from '@/features/working-project/workingproject.select.util.js';
import axios from 'axios';

/* old script for making the create table functions

//Track if table was created in this session
const tableCreated = ref(false);

// When a project is selected from the dropdown
const onProjectSelect = (event) => {
  // Reset table created status
  tableCreated.value = false;
  // Check if the selected project has a corresponding table
  checkTableExists(event.value).then(created => {
    tableCreated.value = created;
  });
};

// Also watch for value changes (in case it's set programmatically)
watch(value, (newValue) => {
  if (newValue) {
    // Reset table created status
    tableCreated.value = false;
    checkTableExists(newValue).then(created => {
      tableCreated.value = created;
    });
  }
});
*/

// Status message for working folder updates
const statusMessage = ref('');
const statusSuccess = ref(true);

// Define a basic onProjectSelect function
const onProjectSelect = (event) => {
  console.log('Selected project:', event.value);
  // Call API to update the working folder setting in the database
  if (event.value) {
    statusMessage.value = 'Updating working folder...';
    statusSuccess.value = true;
    
    axios.post('/api/set-working-folder', { 
      folder: event.value 
    })
    .then(response => {
      console.log('Working folder updated:', response.data);
      statusMessage.value = response.data.message;
      statusSuccess.value = response.data.success;
      
      // Dispatch an event that the working folder has changed
      document.dispatchEvent(new CustomEvent('working-folder-changed', { 
        detail: { folder: event.value } 
      }));
      
      // Clear status message after 3 seconds
      setTimeout(() => {
        statusMessage.value = '';
      }, 3000);
    })
    .catch(error => {
      console.error('Error updating working folder:', error);
      statusMessage.value = 'Failed to update working folder';
      statusSuccess.value = false;
      
      // Clear status message after 3 seconds
      setTimeout(() => {
        statusMessage.value = '';
      }, 3000);
    });
  }
};

// Handle dropdown click to refresh the folder list
const onDropdownClick = async (event) => {
  try {
    console.log('Dropdown clicked', event);
    
    // Ensure we stop propagation to avoid race conditions
    if (event && event.originalEvent) {
      event.originalEvent.preventDefault();
      event.originalEvent.stopPropagation();
    }
    
    // Set a loading status message
    statusMessage.value = 'Loading folders...';
    statusSuccess.value = true;
    
    // Forcefully run the API call which will sync folders and then fetch them from the database
    const response = await axios.get('/api/working-projects');
    console.log('API response:', response.data);
    
    // Update the items directly, ensuring it's an array
    if (Array.isArray(response.data)) {
      items.value = response.data;
      statusMessage.value = `Loaded ${items.value.length} folders`;
    } else if (typeof response.data === 'string') {
      try {
        const parsed = JSON.parse(response.data.trim());
        items.value = Array.isArray(parsed) ? parsed : [];
        statusMessage.value = `Loaded ${items.value.length} folders`;
      } catch (parseError) {
        console.error('Error parsing JSON response:', parseError);
        items.value = [];
        statusMessage.value = 'Error loading folders';
        statusSuccess.value = false;
      }
    } else {
      // If it's an object or something else, set to empty array
      console.warn('Unexpected response format, expected array:', response.data);
      items.value = [];
      statusMessage.value = 'Error: unexpected response format';
      statusSuccess.value = false;
    }
    
    // Clear status message after 3 seconds
    setTimeout(() => {
      statusMessage.value = '';
    }, 3000);
  } catch (error) {
    console.error('Error in dropdown click handler:', error);
    items.value = [];
    statusMessage.value = 'Error loading folders';
    statusSuccess.value = false;
    
    // Clear status message after 3 seconds
    setTimeout(() => {
      statusMessage.value = '';
    }, 3000);
  }
};

onMounted(async () => {
  await loadFolders();
  
  // Also load the current working folder setting from the database
  try {
    const response = await axios.get('/api/get-working-folder');
    if (response.data.success && response.data.folder) {
      value.value = response.data.folder;
    }
  } catch (error) {
    console.error('Error loading current working folder:', error);
  }
});
</script>
