/**
 * Arranque de la aplicación (se carga al final).
 * Scripts clásicos (no módulos): comparten el ámbito global y se cargan en orden
 * desde explorer.blade.php → app.js, andean-background.js, games.js, main.js.
 */

initAndeanBackground();
setupSqlConsole();
init();
