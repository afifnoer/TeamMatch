import './bootstrap';
import './echo';
import Alpine from 'alpinejs';
import competitionTypeCombobox from './components/competition-type-combobox';
import customSelect from './components/custom-select';

Alpine.data('competitionTypeCombobox', competitionTypeCombobox);
Alpine.data('customSelect', customSelect);
window.Alpine = Alpine;
Alpine.start();
