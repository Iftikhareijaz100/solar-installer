import { defineConfig } from 'astro/config';

export default defineConfig({
  site: 'https://dhoopworks.com',
  output: 'static',
  trailingSlash: 'never',
  build: {
    format: 'file',
    inlineStylesheets: 'always',
  },
  compressHTML: true,
});
