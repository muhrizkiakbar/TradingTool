import './bootstrap';

import Alpine from 'alpinejs';
import expectedMoveCalculator from './expected-move';
import workspaceShell from './workspace-shell';

window.Alpine = Alpine;
Alpine.data('expectedMove', expectedMoveCalculator);
Alpine.data('workspaceShell', workspaceShell);

Alpine.start();
