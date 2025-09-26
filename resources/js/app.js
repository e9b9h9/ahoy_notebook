import { app } from '@/app';
import AutoComplete from 'primevue/autocomplete';
import { FontAwesomeIcon } from '@/plugins/fontawesome';

// Register PrimeVue components
app.component('AutoComplete', AutoComplete);

// Register Font Awesome component
app.component('font-awesome-icon', FontAwesomeIcon);

export default app;
