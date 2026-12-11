import { defineConfig } from 'astro/config';

export default defineConfig({
  site: 'https://solar-installer-alpha.vercel.app',
  output: 'static',
  trailingSlash: 'never',
  build: {
    format: 'file',
    inlineStylesheets: 'always',
  },
  compressHTML: true,
});
