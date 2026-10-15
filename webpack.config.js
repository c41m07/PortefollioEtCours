import Encore from '@symfony/webpack-encore';
if (!Encore.isRuntimeEnvironmentConfigured()) Encore.configureRuntimeEnvironment(process.env.NODE_ENV || 'dev');
Encore.setOutputPath('public/build/').setPublicPath('/build').addEntry('app', './assets/app.js').addStyleEntry('admin', './assets/styles/admin.scss')
    .splitEntryChunks().enableSingleRuntimeChunk().cleanupOutputBeforeBuild()
    .enableSourceMaps(!Encore.isProduction()).enableVersioning(Encore.isProduction())
    .enableSassLoader(options => { options.sassOptions = { silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'if-function'] }; });
export default await Encore.getWebpackConfig();
