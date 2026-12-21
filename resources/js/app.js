import { initFilters } from './ui/filters.js';
import { initAttendance } from './pages/attendance.js';
import { initPaymentForm } from './pages/payments-form.js';
import { initPaymentsIndex } from './pages/payments-index.js';
import { initStudentForm } from './pages/students-form.js';
import { initStudentList } from './pages/students-list.js';

initFilters();
initStudentForm();
initStudentList();
initAttendance();
initPaymentForm();
initPaymentsIndex();
