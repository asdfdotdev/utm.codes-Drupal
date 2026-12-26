import { defineConfig } from 'vite';
import { globSync } from 'glob';
import path from 'path';
import fs from 'fs';
import autoprefixer from 'autoprefixer';
import postcssGlobalData from '@csstools/postcss-global-data';
import postcssImport from 'postcss-import';
import postcssImportExtGlob from 'postcss-import-ext-glob';
import postcssPresetEnv from 'postcss-preset-env';

export default defineConfig(() => {
  const isDev = process.argv.includes('--watch') || process.argv.includes('-w');

  if (!isDev) {
    const foldersToClean = ['./css', './js'];
    foldersToClean.forEach(folder => {
      if (fs.existsSync(folder)) fs.rmSync(folder, { recursive: true, force: true });
    });
  }

  return {
    css: {
      postcss: {
        plugins: [
          postcssImportExtGlob,
          postcssImport,
          postcssGlobalData({
            files: [
              './assets/pcss/global/breakpoints.pcss',
              './assets/pcss/global/colors.pcss',
            ]
          }),
          postcssPresetEnv({
            stage: 2,
            features: {
              'custom-media-queries': true,
              'custom-properties': true,
              'nesting-rules': true,
            },
          }),
          autoprefixer()
        ]
      }
    },
    plugins: [
      {
        name: 'drupal-no-js-bundle',
        generateBundle(options, bundle) {
          for (const fileName in bundle) {
            const file = bundle[fileName];
            if (file.type === 'chunk' && file.facadeModuleId && file.facadeModuleId.endsWith('.pcss')) {
              delete bundle[fileName];
            }
          }
        }
      }
    ],
    build: {
      outDir: '/tmp',
      emptyOutDir: false,
      sourcemap: isDev,
      rollupOptions: {
        external: ['jquery', 'Drupal', 'drupalSettings', 'once'],
        input: {
          ...globSync('assets/pcss/*.pcss').reduce((entries, file) => {
            entries[`css/${path.basename(file, '.pcss')}`] = file;
            return entries;
          }, {}),
          ...globSync('assets/js/*.js').reduce((entries, file) => {
            entries[`js/${path.basename(file, '.js')}`] = file;
            return entries;
          }, {}),
        },
        output: {
          dir: '.',
          assetFileNames: '[name].[ext]',
          entryFileNames: '[name].js',
          globals: {
            jquery: 'jQuery',
            Drupal: 'Drupal',
            drupalSettings: 'drupalSettings',
            once: 'once'
          }
        },
      },
    },
  };
});
