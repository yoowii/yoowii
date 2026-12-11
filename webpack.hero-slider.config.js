const path = require('path');
module.exports = {
    mode: 'production',
    entry: './assets/hero-slider/index.js',
    output: { path: path.resolve(__dirname, 'public/yoowii/hero-slider'), filename: 'hero-slider.js' },
    performance: { hints: false },
};
