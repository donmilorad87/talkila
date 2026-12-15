/**
 * Pages whose script is fetched only when that page is open: <body> class => loader of a module whose default
 * export is a class with init(). Pages not listed here are still handled by routeController.js.
 */
export const PAGES = {
    profile: () => import('./ProfilePage.js'),
}
