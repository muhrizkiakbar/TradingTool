import './bootstrap';

import Alpine from 'alpinejs';
import expectedMoveCalculator from './expected-move';
import expectedMoveSnapshotDetail from './expected-move-snapshot';
import { tradingJournalForm, tradingJournalQuickClose } from './trading-journal';
import workspaceShell from './workspace-shell';
import marketCalendar from './market-calendar';

window.Alpine = Alpine;
Alpine.data('expectedMove', expectedMoveCalculator);
Alpine.data('expectedMoveSnapshot', expectedMoveSnapshotDetail);
Alpine.data('tradingJournalForm', tradingJournalForm);
Alpine.data('tradingJournalQuickClose', tradingJournalQuickClose);
Alpine.data('workspaceShell', workspaceShell);
Alpine.data('marketCalendar', marketCalendar);

Alpine.start();
