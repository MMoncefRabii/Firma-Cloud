/*
 * Welcome to your app's main JavaScript file!
 *
 * We recommend including the built version of this JavaScript file
 * (and its CSS file) in your base layout (base.html.twig).
 */

// any CSS you import will output into a single css file (app.css in this case)
//Import Bootstrap JavaScript
//import 'bootstrap';
import * as bootstrap from "bootstrap";
window.bootstrap = bootstrap;
// Import Bootstrap CSS
import 'bootstrap/dist/css/bootstrap.min.css';
//import './bootstrap.js';
import '@popperjs/core';
import 'fullcalendar'
import '@fullcalendar/core';
import './styles/app.css';
import './styles/global.scss';
//import 'animate.css';

console.log('This log comes from assets/app.js - welcome to AssetMapper! 🎉');


//      Calendar
//      ================

import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';
import bootstrap5Plugin from '@fullcalendar/bootstrap5';

window.FullCalendar = {
    Calendar,
    dayGridPlugin,
    timeGridPlugin,
    listPlugin,
    bootstrap5Plugin
};


//      AirDatePicker
//      ================

import AirDatepicker from 'air-datepicker';
import 'air-datepicker/air-datepicker.css';
import localeEn from 'air-datepicker/locale/en';


new AirDatepicker('#project-deadline', 
    {
        locale: localeEn,
        minDate: new Date(),
        autoClose: true,
        classes: 'animated fadeIn',
        position: 'right center'
    }
)

import Chart from 'chart.js/auto';
window.Chart = Chart;
