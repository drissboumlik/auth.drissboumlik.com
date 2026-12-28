import 'lazysizes';
import { initDarkMode } from './functions.js';

document.addEventListener('DOMContentLoaded', function () {
    try {
        initDarkMode();
    } catch (error) {
        console.log(error);
    }
});
