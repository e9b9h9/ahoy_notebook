import { ref } from 'vue';
import axios from 'axios';

// Define required properties
const value = ref('');
const items = ref([]);
const allFolders = ref([]);
//const tableExists = ref(false); // Track if the table exists
// const tableCheckLoading = ref(false); // Track loading state for table check

// Fetch folders from the API
const loadFolders = async () => {
  try {
    // Log before API call
    console.log('Fetching folders from API...');
    
    // Call the API - this will run the sync command and then fetch from the database
    const response = await axios.get('/api/working-projects');
    
    // Log the response for debugging
    console.log('API response:', response.data);
    
    // Ensure we're always working with an array
    if (Array.isArray(response.data)) {
      allFolders.value = response.data;
    } else if (typeof response.data === 'string') {
      try {
        const parsed = JSON.parse(response.data.trim());
        allFolders.value = Array.isArray(parsed) ? parsed : [];
      } catch (parseError) {
        console.error('Error parsing JSON response:', parseError);
        allFolders.value = [];
      }
    } else {
      // If it's an object or something else, set to empty array
      console.warn('Unexpected response format, expected array:', response.data);
      allFolders.value = [];
    }
    
    console.log('Loaded folders:', allFolders.value);
    return allFolders.value;
  } catch (error) {
    console.error('Error loading folders:', error);
    allFolders.value = [];
    return [];
  }
};

// Search function for the autocomplete
const search = async (event) => {
  // First refresh the folder list to ensure we have the latest data
  await loadFolders();
  
  // Ensure allFolders.value is an array before filtering
  if (!Array.isArray(allFolders.value)) {
    console.warn('allFolders.value is not an array:', allFolders.value);
    allFolders.value = [];
    items.value = [];
    return;
  }
  
  // Then filter folders based on user input
  const query = event.query.toLowerCase();
  items.value = allFolders.value.filter(folder => 
    typeof folder === 'string' && folder.toLowerCase().includes(query)
  );
};

// Function to handle dropdown click - refresh folders
const handleDropdownClick = async () => {
  try {
    // Force refresh the folder list
    await loadFolders();
    
    // Ensure allFolders.value is an array before using it
    if (!Array.isArray(allFolders.value)) {
      console.warn('allFolders.value is not an array in handleDropdownClick:', allFolders.value);
      allFolders.value = [];
    }
    
    // Return all folders for the dropdown
    items.value = [...allFolders.value];
    
    // Add a small delay to avoid race condition
    return new Promise((resolve) => {
      setTimeout(() => {
        resolve(items.value);
      }, 100);
    });
  } catch (error) {
    console.error('Error in handleDropdownClick:', error);
    items.value = [];
    return [];
  }
};

/* old script for making the create table functions
// Check if a table exists for the selected project
const checkTableExists = async (projectName) => {
  if (!projectName) {
    tableExists.value = false;
    return false;
  }
  
  tableCheckLoading.value = true;
  let created = false;
  
  try {
    // Use the project-specific endpoint instead of the generic table check
    const response = await axios.get(`/api/check-project-table/${projectName}`);
    tableExists.value = response.data.exists || false;
    created = response.data.created || false;
  } catch (error) {
    console.error('Error checking table existence:', error);
    tableExists.value = false;
  } finally {
    tableCheckLoading.value = false;
  }
  
  return created;
};

*/

export { loadFolders, search, handleDropdownClick, value, items };
// Export the necessary functions and variables for use in components
// export { value, items, allFolders, tableExists, tableCheckLoading, loadFolders, search, checkTableExists };