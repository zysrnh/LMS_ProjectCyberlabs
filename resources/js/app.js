

import Alpine from 'alpinejs';
import calendar from './calendar';
import './dashboard';

window.Alpine = Alpine;

Alpine.data('calendar', calendar);
Alpine.start();
