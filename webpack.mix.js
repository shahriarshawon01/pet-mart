const mix = require('laravel-mix');

mix.js('resources/js/app.js', 'public/js').vue();
mix.sass('resources/css/app.scss', 'public/css');

// Adds ?id=<hash> to the file URLs (via mix() in the blade view), so browsers load the new admin
// build after every update instead of a cached old one.
mix.version();
