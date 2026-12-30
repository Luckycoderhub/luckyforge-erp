import activity from './activity.json';
import alertCircle from './alert-circle.json';
import archive from './archive.json';
import calendar from './calendar.json';
import checkCircle from './check-circle.json';
import checkmark from './checkmark.json';
import download from './download.json';
import edit from './edit.json';
import filter from './filter.json';
import loading from './loading.json';
import logOut from './log-out.json';
import menu from './menu.json';
import packageIcon from './package.json';
import plusCircle from './plus-circle.json';
import refresh from './refresh.json';
import searchToX from './search-to-x.json';
import settings from './settings.json';
import shield from './shield.json';
import sidebar from './sidebar.json';
import trash from './trash.json';
import trendingUp from './trending-up.json';
import truck from './truck.json';
import user from './user.json';
import users from './users.json';

export const animationRegistry = {
    'activity': { data: activity, interaction: 'loop' },
    'alert-circle': { data: alertCircle, interaction: 'loop' },
    'archive': { data: archive, interaction: 'hover' },
    'calendar': { data: calendar, interaction: 'hover' },
    'check-circle': { data: checkCircle, interaction: 'click-replay' },
    'checkmark': { data: checkmark, interaction: 'loop' },
    'download': { data: download, interaction: 'click-replay' },
    'edit': { data: edit, interaction: 'hover' },
    'filter': { data: filter, interaction: 'click-replay' },
    'loading': { data: loading, interaction: 'loop' },
    'log-out': { data: logOut, interaction: 'click-replay' },
    'menu': { data: menu, interaction: 'click-toggle' },
    'package': { data: packageIcon, interaction: 'hover-replay' },
    'plus-circle': { data: plusCircle, interaction: 'click-replay' },
    'refresh': { data: refresh, interaction: 'click-replay' },
    'search-to-x': { data: searchToX, interaction: 'click-toggle' },
    'settings': { data: settings, interaction: 'hover' },
    'shield': { data: shield, interaction: 'hover-replay' },
    'sidebar': { data: sidebar, interaction: 'hover-replay' },
    'trash': { data: trash, interaction: 'hover' },
    'trending-up': { data: trendingUp, interaction: 'hover-replay' },
    'truck': { data: truck, interaction: 'hover-replay' },
    'user': { data: user, interaction: 'hover-replay' },
    'users': { data: users, interaction: 'hover-replay' },
};
