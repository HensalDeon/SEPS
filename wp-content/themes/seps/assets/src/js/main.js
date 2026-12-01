/**
 * SEPS theme scripts. Loaded with `defer`, so the DOM is ready on execution.
 *
 * Every module is progressive enhancement: the page is fully usable without JS.
 */

import initNavigation from './modules/navigation';
import initCarousels from './modules/carousel';
import initFormExtras from './modules/form-extras';
import initAnnouncement from './modules/announcement';
import initFilterTabs from './modules/filter-tabs';
import initLightbox, { initLoadMore } from './modules/lightbox';
import initShare from './modules/share';

initNavigation();
initCarousels();
initFormExtras();
initAnnouncement();
initFilterTabs();
initLightbox();
initLoadMore();
initShare();
