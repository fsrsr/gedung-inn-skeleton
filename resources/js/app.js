// Entry Vite: memuat Bootstrap 5 dan jQuery, lalu menjadikannya global
// supaya skrip biasa di public/js/*.js bisa memakai $ dan bootstrap.
import jQuery from 'jquery';
import * as bootstrap from 'bootstrap';

window.$ = window.jQuery = jQuery;
window.bootstrap = bootstrap;
