

import materialQuiz from './material-quiz';
import Alpine from 'alpinejs';
import calendar from './calendar';
import './dashboard';
import './material-attachments';
import './material-time';
import './material-filter';
import './page-motion';

window.Alpine = Alpine;

Alpine.data('calendar', calendar);
Alpine.data('materialQuiz', materialQuiz);
Alpine.start();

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
