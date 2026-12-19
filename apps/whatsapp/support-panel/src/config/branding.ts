const appName = import.meta.env.VITE_APP_NAME || 'Maestro Customer Care';
const appTitle = import.meta.env.VITE_APP_TITLE || `${appName} Panel`;
const appDescription =
  import.meta.env.VITE_APP_DESCRIPTION ||
  'Maestro rental customer care and vehicle search workspace.';
const appSubtitle = import.meta.env.VITE_APP_SUBTITLE || 'Real-time Support';
const appLogoUrl = import.meta.env.VITE_APP_LOGO_URL || '/maestro-logo.png';
const loginSubtitle = import.meta.env.VITE_LOGIN_SUBTITLE || '';
const loginHelpText = import.meta.env.VITE_LOGIN_HELP_TEXT || '';
const loginButtonText = import.meta.env.VITE_LOGIN_BUTTON_TEXT || 'Sign In';
const appVersion = import.meta.env.VITE_APP_VERSION || '1.0.0';

export const branding = {
  appName,
  appTitle,
  appDescription,
  appSubtitle,
  appLogoUrl,
  loginSubtitle,
  loginHelpText,
  loginButtonText,
  appVersion,
};
