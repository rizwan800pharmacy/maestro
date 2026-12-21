# Maestro Rent a Car mobile app

Expo / React Native app for the Maestro rental platform. The home, fleet, vehicle gallery, saved vehicles, offers and support screens are native. The home screen uses the configured featured vehicle and live fleet API; the Offers tab uses the rental offers API.

Booking, customer account, advanced vehicle search and informational pages open the corresponding Maestro website screens within the app. Those screens provide the website's current booking rules and verification. Native saved vehicles are stored on the device and are not yet synchronised with the website account. Customer login sessions must still be tested across separate in-app web screens.

The app defaults to `https://maestroren.omniservex.com/backend/api/v1`. Override it with `EXPO_PUBLIC_API_URL` when targeting another environment. English and Arabic are supported. Animations respect the device's reduced-motion setting.

Run `npm ci`, then `npx expo start`. Check with `npm run typecheck`, `npm run lint` and `npx expo export --platform android`.

Customer push notifications and Geidea payments require additional integration and provider configuration. An Android bundle export is not a shareable APK; native Android and iOS builds and device tests are still required.
