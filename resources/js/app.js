import './bootstrap';
import './echo';
import Alpine from 'alpinejs';
import competitionTypeCombobox from './components/competition-type-combobox';
import customSelect from './components/custom-select';
import interestPicker from './components/interest-picker';

Alpine.data('competitionTypeCombobox', competitionTypeCombobox);
Alpine.data('customSelect', customSelect);
Alpine.data('interestPicker', interestPicker);
window.Alpine = Alpine;
Alpine.start();
