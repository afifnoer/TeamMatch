import './bootstrap';
import './echo';
import Alpine from 'alpinejs';
import competitionTypeCombobox from './components/competition-type-combobox';

Alpine.data('competitionTypeCombobox', competitionTypeCombobox);
window.Alpine = Alpine;
Alpine.start();
