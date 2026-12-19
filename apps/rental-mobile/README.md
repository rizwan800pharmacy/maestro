# Maestro Rent a Car native mobile app

This is an isolated adaptation of the existing LOGISTI Expo app for the Maestro rental API. It provides native vehicle browsing, vehicle details, rental requests, and a staff sign-in with the rental overview and campaign list. The WhatsApp inbox opens in the device browser and can require a separate login. It does not yet provide native editing for all back-office features.

The app uses `https://maestroren.omniservex.com/backend/api/v1` and the WhatsApp test number configured in `app.json`. To work locally, install the dependencies, run `npm run lint` and `npm run typecheck`, then use `npx expo run:android` or `npx expo run:ios`. The generated Android release APK in the local build uses Expo's debug signing key and is intended for testing, not store distribution.
