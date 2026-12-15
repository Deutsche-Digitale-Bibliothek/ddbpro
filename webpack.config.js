const path = require('node:path');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');
const RemoveEmptyScriptsPlugin = require('webpack-remove-empty-scripts');
const CssMinimizerPlugin = require('css-minimizer-webpack-plugin');
const CompressionPlugin = require('compression-webpack-plugin');

const theme = path.resolve(__dirname, 'web/themes/custom/ddbp');
const src = path.join(theme, 'src');
const icons = require('./web/themes/custom/ddbp/src/icons.json');

module.exports = (_, { mode }) => {
    const production = mode === 'production';
    const css = [
        { loader: MiniCssExtractPlugin.loader, options: { publicPath: '../' } },
        'css-loader',
    ];

    return {
        context: src,
        entry: {
            app: './main.js',
            ajax: ['./js/ajax.js', './scss/ajax.scss'],
            progress: './scss/progress.scss',
            webform: './scss/webform.scss',
        },
        output: {
            path: path.join(theme, 'assets'),
            filename: 'js/[name].js',
            clean: true,
        },
        resolve: { alias: { '@': src } },
        devtool: production ? false : 'source-map',
        module: {
            rules: [
                {
                    test: /\.scss$/,
                    use: [...css, {
                        loader: 'sass-loader',
                        options: {
                            additionalData: `$ddbp-icons: ${icons.join(', ')};`,
                            sassOptions: {
                                loadPaths: [path.resolve(__dirname, 'node_modules')],
                                quietDeps: true,
                                // The component partials still use legacy Sass imports.
                                silenceDeprecations: ['import'],
                            },
                        },
                    }],
                },
                {
                    test: /fa-(solid|regular|brands)-\d+\.woff2$/,
                    loader: path.resolve(__dirname, 'scripts/font-awesome-loader.js'),
                    options: { icons },
                },
                {
                    test: /\.woff2$/,
                    type: 'asset/resource',
                    generator: { filename: 'fonts/[name].[contenthash:8][ext]' },
                },
                {
                    test: /\.(gif|svg|webp|png)$/,
                    type: 'asset/resource',
                    generator: { filename: 'img/[name].[contenthash:8][ext]' },
                },
            ],
        },
        plugins: [
            new RemoveEmptyScriptsPlugin(),
            new MiniCssExtractPlugin({ filename: 'css/[name].css' }),
            ...(production ? [new CompressionPlugin({
                test: /\.(css|js|svg)$/,
                threshold: 1024,
                compressionOptions: { level: 9 },
            })] : []),
        ],
        optimization: {
            minimizer: ['...', new CssMinimizerPlugin({
                minify: CssMinimizerPlugin.lightningCssMinify,
            })],
        },
        devServer: { static: false, hot: false },
    };
};
