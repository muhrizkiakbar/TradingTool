import './bootstrap';

import Alpine from 'alpinejs';
import expectedMoveCalculator from './expected-move';

window.Alpine = Alpine;
Alpine.data('expectedMove', expectedMoveCalculator);

Alpine.start();
