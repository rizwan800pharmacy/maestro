# Maestro mobile back office

Expo application embedding the same responsive Maestro back office used on the web. It supports the existing rental, CRM, marketing, CMS and administration screens through their web interfaces; it does not implement separate native screens or offline access.

Run `npm ci` and `npx expo start`. The app defaults to `https://maestroren.omniservex.com`, with shortcuts for the dashboard, marketing campaigns, and WhatsApp inbox. The inbox can require its own login. Set `EXPO_PUBLIC_MAESTRO_URL` or enter a different HTTPS address on the first screen to use another deployment. External links open using the device's installed apps.

The app has not been published or signed. Social provider accounts and AI services still require their respective configuration.
