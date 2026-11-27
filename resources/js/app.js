import { initMoneyInputs } from './money-inputs';
import { initAdminFormActions } from './admin-form-actions';

document.addEventListener('DOMContentLoaded', function() {
    initMoneyInputs();
    initAdminFormActions();
    if (window.AOS) window.AOS.init();
});
