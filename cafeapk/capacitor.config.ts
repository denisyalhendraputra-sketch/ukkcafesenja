import type { CapacitorConfig } from '@capacitor/cli';

const config: CapacitorConfig = {
  appId: 'com.cafesenja.app',
  appName: 'cafe senja',
  webDir: 'dist',

  android: {
    allowMixedContent: true,
  },
};

export default config;
