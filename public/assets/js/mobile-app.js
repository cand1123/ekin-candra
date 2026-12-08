/* Safari iOS mengabaikan user-scalable=no, jadi gestur cubit dibatalkan di sini. */
['gesturestart', 'gesturechange'].forEach(function (name) {
    document.addEventListener(name, function (e) { e.preventDefault(); }, { passive: false });
});
