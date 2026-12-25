

import materialQuiz from './material-quiz';
import Alpine from 'alpinejs';
import calendar from './calendar';
import attendanceSelect from './attendance-select';
import meetingCalendar from './meeting-calendar';
import studentNotifications from './student-notifications';
import { pwaInstall, initPwaAndLogoutCleanup } from './pwa';
import assignmentPreview from './assignment-preview';
import materialWordEditor from './material-editor';
import './dashboard';
import './material-attachments';
import './material-time';
import './material-filter';
import './student-search';
import './student-bulk';
import './page-motion';

const readingCard = document.querySelector('[data-unread-pdfs]');
if (readingCard) {
    const unread = new Set(JSON.parse(readingCard.dataset.unreadPdfs));
    document.addEventListener('material-pdf-finished', event => {
        unread.delete(event.detail);
        if (!unread.size) {
            const button = readingCard.querySelector('[data-complete-material]');
            if (button) button.disabled = false;
            const hint = readingCard.querySelector('[data-reading-hint]');
            if (hint) hint.hidden = true;
        }
    });
}

window.Alpine = Alpine;

Alpine.data('calendar', calendar);
Alpine.data('attendanceSelect', attendanceSelect);
Alpine.data('meetingCalendar', meetingCalendar);
Alpine.data('studentNotifications', studentNotifications);
Alpine.data('pwaInstall', pwaInstall);
Alpine.data('assignmentPreview', assignmentPreview);
Alpine.data('materialQuiz', materialQuiz);
Alpine.data('materialWordEditor', materialWordEditor);
Alpine.start();
initPwaAndLogoutCleanup();

document.querySelectorAll('[data-pdf]').forEach(root => {
    let reader;
    root.querySelector('[data-close]').onclick = () => root.close();
    root.parentElement.querySelector('[data-open-reader]').onclick = async () => {
        root.showModal();
        if (reader) return;
        reader = true;
        try {
            const { readPdf } = await import('./material-reader');
            await readPdf(root);
        } catch {
            reader = false;
            root.querySelector('[data-notice]').textContent = 'PDF gagal dimuat. Coba lagi atau unduh file.';
        }
    };
});
